<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\AppInfo\Application;
use OCA\SfxonItam\Db\EntityMapperAbstract;
use OCA\SfxonItam\Definition\EntityDefinition;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\DeleteGuardService;
use OCA\SfxonItam\Service\ForeignKeyAccess;
use OCA\SfxonItam\Service\ItamServiceAbstract;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\Entity;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IRequest;

abstract class AbstractItamController extends Controller
{
    use ProvidesAccessState;

    private const ALLOWED_LIMITS = [10, 25, 50, 100, 500, 1000];
    private const DEFAULT_LIMIT = 25;

    protected EntityDefinition $entityDefinition;
    private EntityMapperAbstract $mapper;
    protected DeleteGuardService $deleteGuardService;
    private EntityRegistry $entityRegistry;
    private IInitialState $initialState;
    private ListViewSettingsService $listViewSettingsService;
    protected CustomFieldService $customFieldService;
    private ItamServiceAbstract $itamService;
    private ?ForeignKeyAccess $foreignKeyAccess = null;

    public function __construct(
        string $appName,
        IRequest $request,
        EntityDefinition $definition,
        DeleteGuardService $deleteGuardService,
        EntityMapperAbstract $mapper,
        EntityRegistry $entityRegistry,
        IInitialState $initialState,
        ListViewSettingsService $listViewSettingsService,
        CustomFieldService $customFieldService,
        ItamServiceAbstract $itamService,
    ) {
        parent::__construct($appName, $request);
        $this->entityDefinition = $definition;
        $this->entityRegistry = $entityRegistry;
        $this->deleteGuardService = $deleteGuardService;
        $this->mapper = $mapper;
        $this->initialState = $initialState;
        $this->listViewSettingsService = $listViewSettingsService;
        $this->customFieldService = $customFieldService;
        $this->itamService = $itamService;
    }

    protected function doDelete(int $id): JSONResponse
    {
        $violation = $this->deleteGuardService->findViolation($this->entityDefinition, $id);

        if ($violation !== null) {
            return new JSONResponse([
                'status' => 'error',
                'errors' => [$violation],
            ], Http::STATUS_UNPROCESSABLE_ENTITY); // Returns error 422
        }

        try {
            $entityObject = $this->mapper->findById($id);
            $this->mapper->delete($entityObject['mainData']);
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        return new JSONResponse(['status' => 'ok']);
    }

    protected function doDetail(): TemplateResponse
    {
        $this->provideEntityMeta();
        $this->provideAccessState($this->initialState);

        return new TemplateResponse(
            Application::APP_ID,
            $this->entityDefinition->templateDir() . '/editor',
            $this->getTemplateParameters()
        );
    }

    protected function doIndex(): TemplateResponse
    {
        $listId = $this->entityDefinition->listId();

        $this->initialState->provideInitialState(
            'listViewColumnOrder-' . $listId,
            $this->listViewSettingsService->getColumnOrder($listId)
        );

        $this->initialState->provideInitialState(
            'listViewUiState-' . $listId,
            $this->listViewSettingsService->getUiState($listId)
        );

        $this->provideEntityMeta();
        $this->provideAccessState($this->initialState, [
            'key' => $this->entityDefinition->key,
            'lockedFilters' => $this->foreignKeyAccess()->lockedFilterKeys(
                $this->entityDefinition,
                $this->joinFilters(),
                $this->getCustomFields()
            ),
        ]);

        return new TemplateResponse(
            Application::APP_ID,
            $this->entityDefinition->templateDir() . '/list',
            $this->getTemplateParameters()
        );
    }

    private function provideEntityMeta(): void
    {
        $this->initialState->provideInitialState(
            'entityMeta',
            $this->entityRegistry->describeAll()
        );
    }

    protected function doList(
        ?string $orderBy = null,
        string $direction = 'ASC',
        int $page = 1,
        int $limit = self::DEFAULT_LIMIT,
        ?array $filters = null,
    ): JSONResponse {
        $customFields = $this->getAccessibleCustomFields();
        $customColumns = $this->buildCustomColumns($customFields);
        $this->mapper->setCustomColumns($customColumns);
        $orderBy = $this->resolveOrderBy($orderBy, $customColumns);

        // Foreign keys whose target the user may not read: no sorting, no filtering, no relation data.
        if ($this->foreignKeyAccess()->isPropertyLocked($orderBy)) {
            $orderBy = $this->entityDefinition->defaultOrderBy;
        }

        $filters = $this->foreignKeyAccess()->withoutLockedFilters($filters, $this->joinFilters());

        if (!in_array($limit, self::ALLOWED_LIMITS, true)) {
            $limit = self::DEFAULT_LIMIT;
        }

        $offset = ($page - 1) * $limit;
        $data = $this->mapper->findAllPaged(
            $orderBy,
            $direction,
            $limit,
            $offset,
            $filters,
            $this->foreignKeyAccess()->withoutLockedIncludes(
                $this->foreignKeyAccess()->withLabelParents($this->entityDefinition->listIncludes, $this->entityDefinition)
            )
        );
        $total = $this->mapper->countAll($filters);

        if (isset($data['relations']) && is_array($data['relations'])) {
            $data['relations'] = $this->foreignKeyAccess()->withoutLockedRelations($data['relations']);
        }

        $data['mainData'] = array_map(fn ($d) => $this->hideLockedValues($d->jsonSerialize($customFields)), $data['mainData']);
        $data['mainData'] = $this->customFieldService->addForeignKeyLabels($customFields, $data['mainData']);

        return new JSONResponse([
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    protected function doShow(int $id): JSONResponse
    {
        try {
            $include = $this->request->getParam('include');

            if (!is_array($include) || $include === []) {
                $include = $this->entityDefinition->listIncludes;
            }

            if (!isset($include['location'])) {
                $include['location'] = [];
            }

            $data = $this->mapper->findById(
                $id,
                $this->foreignKeyAccess()->withoutLockedIncludes($this->foreignKeyAccess()->withLabelParents($include, $this->entityDefinition))
            );
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        $data['mainData'] = $this->hideLockedValues($data['mainData']->jsonSerialize($this->getAccessibleCustomFields()));

        if (isset($data['relations']) && is_array($data['relations'])) {
            $data['relations'] = $this->foreignKeyAccess()->withoutLockedRelations($data['relations']);
        }

        return new JSONResponse($data);
    }

    protected function doUpsert(?int $id = null): DataResponse
    {
        $isUpdate = $id !== null;

        if ($isUpdate) {
            try {
                $entityObject = $this->mapper->findById($id)['mainData'];
            } catch (DoesNotExistException) {
                return $this->notFoundResponse();
            }
        } else {
            $entityObject = $this->itamService->createNewEntity();
        }

        $params = $this->preProcessParams($this->request->getParams(), $id);
        // Locked custom fields are not part of the definitions here: they are neither validated nor written.
        $customFields = $this->getAccessibleCustomFields();

        $data = $this->itamService->getDataFromRequest($params, $this->entityDefinition->expectedFields);

        // Foreign keys whose target the user may not read are never taken from the client: an existing value stays
        // untouched, a new record gets none. Their "required" rule is suspended for this user.
        $lockedProperties = $this->foreignKeyAccess()->lockedProperties($this->entityDefinition);
        $data = array_diff_key($data, array_flip($lockedProperties));
        $result = $this->itamService->validateData($data, $id);

        if ($lockedProperties !== []) {
            foreach ($lockedProperties as $property) {
                unset($result['errors'][$property]);
            }

            $result['valid'] = $result['errors'] === [];
        }
        $customFieldData = $this->customFieldService->getCustomFieldDataFromRequest($customFields, $params);
        $customFieldErrors = $this->customFieldService->validateCustomFieldData($customFields, $customFieldData);

        if (count($customFieldErrors) > 0) {
            $result['valid'] = false;
            $result['errors'] = array_merge($result['errors'], $customFieldErrors);
        }

        if ($result['valid'] === false) {
            return $this->validationErrorResponse($result['errors']);
        }

        $entityObject = $this->setDataFromRequest($entityObject, $data);
        $saved = $isUpdate
            ? $this->mapper->update($entityObject)
            : $this->mapper->insert($entityObject);

        $this->customFieldService->updateCustomFieldsForEntity(
            $this->entityDefinition->customFieldGroup,
            $saved->getId(),
            $customFieldData
        );

        return new DataResponse([
            'status' => 'ok',
            'id' => $saved->getId(),
        ]);
    }

    /**
     * @return array<string, array{type: string, sort: ?array}>
     */
    private function buildCustomColumns(array $customFields): array
    {
        $columns = [];

        foreach ($customFields as $customField) {
            $technicalName = $customField['technicalName'] ?? null;

            if (!is_string($technicalName) || preg_match('/^[A-Za-z0-9_]+$/', $technicalName) !== 1) {
                continue;
            }

            $type = (string)($customField['type'] ?? '');

            $columns['custom_' . $technicalName] = [
                'type' => $type,
                'sort' => $type === 'foreign_key' ? $this->resolveForeignKeySortDefinition($customField) : null,
            ];
        }

        return $columns;
    }

    private function resolveForeignKeySortDefinition(mixed $customField): ?array
    {
        $description = $this->customFieldService->describeForeignKey($customField);

        if ($description === null) {
            return null;
        }

        $columns = [];

        foreach ($description['columns'] as $column => $isText) {
            $columns[] = ['column' => $column, 'text' => $isText];
        }

        return ['table' => $description['table'], 'columns' => $columns];
    }

    private function resolveOrderBy(?string $orderBy, array $customColumns): string
    {
        $default = $this->entityDefinition->defaultOrderBy;

        if ($orderBy === null || $orderBy === '') {
            return $default;
        }

        if (!str_starts_with($orderBy, 'custom.')) {
            return $orderBy;
        }

        $column = 'custom_' . substr($orderBy, strlen('custom.'));

        return isset($customColumns[$column]) ? $column : $default;
    }

    /**
     * Same response as doDelete() sends when a delete guard blocks the deletion.
     */
    protected function deleteViolationResponse(string $violation): JSONResponse
    {
        return new JSONResponse([
            'status' => 'error',
            'errors' => [$violation],
        ], Http::STATUS_UNPROCESSABLE_ENTITY);
    }

    protected function notFoundResponse(): JSONResponse
    {
        return new JSONResponse(
            ['status' => 'error', 'message' => $this->entityDefinition->label . ' not found'],
            Http::STATUS_NOT_FOUND
        );
    }

    protected function validationErrorResponse(array $errors): DataResponse
    {
        return new DataResponse(
            ['status' => 'error', 'errors' => $errors],
            Http::STATUS_UNPROCESSABLE_ENTITY
        );
    }

    /**
     * Resolved lazily (not via constructor), so that the many controllers extending this class stay unchanged.
     */
    protected function foreignKeyAccess(): ForeignKeyAccess
    {
        return $this->foreignKeyAccess ??= \OCP\Server::get(ForeignKeyAccess::class);
    }

    /**
     * JOIN_FILTERS of the mapper (filters that work through a joined table), if it has any.
     *
     * @return array<string, array<string, mixed>>
     */
    private function joinFilters(): array
    {
        $mapper = new \ReflectionObject($this->mapper);

        return $mapper->hasConstant('JOIN_FILTERS') ? (array)$mapper->getConstant('JOIN_FILTERS') : [];
    }

    /**
     * Custom field definitions without the foreign key fields whose target the user may not read.
     */
    private function getAccessibleCustomFields(): array
    {
        $customFields = $this->getCustomFields();
        $locked = $this->foreignKeyAccess()->lockedCustomFieldNames($customFields);

        if ($locked === []) {
            return $customFields;
        }

        return array_values(array_filter(
            $customFields,
            static fn (array $field): bool => !in_array($field['technicalName'] ?? null, $locked, true)
        ));
    }

    /**
     * Removes the values of locked foreign keys from a serialized record. The frontend shows a lock for them.
     */
    private function hideLockedValues(array $record): array
    {
        foreach ($this->foreignKeyAccess()->lockedProperties($this->entityDefinition) as $property) {
            if (array_key_exists($property, $record)) {
                $record[$property] = null;
            }
        }

        return $record;
    }

    private function getCustomFields(): array
    {
        return $this->customFieldService->getCustomFieldsDefinitionByGroup($this->entityDefinition->customFieldGroup);
    }

    private function getTemplateParameters(): array
    {
        return [
            // Locked foreign keys are marked and no longer required for this user (see ForeignKeyAccess).
            'entityDefinitions' => $this->foreignKeyAccess()->applyToFieldDefinitions($this->entityRegistry->fieldDefinitions()),
            'customFields' => $this->getCustomFields(),
        ];
    }

    /**
     * Hook for subclasses: adjusts the request parameters of an upsert before they are validated and applied,
     * e.g. to complete values that may be omitted by the client. Called after the existence check of an update.
     *
     * @param array $params All request parameters
     * @param int|null $id Id of the entity on update, null on create
     */
    protected function preProcessParams(array $params, ?int $id): array
    {
        return $params;
    }

    protected function setDataFromRequest(Entity $entityObject, array $data): Entity
    {
        $fieldDefinitions = $this->getEntityFieldDefinitions();
        $lockedProperties = $this->foreignKeyAccess()->lockedProperties($this->entityDefinition);

        foreach ($this->entityDefinition->expectedFields as $field) {
            if (in_array($field, $lockedProperties, true)) {
                continue;
            }

            $fieldDefinition = $fieldDefinitions[$field]
                ?? throw new \LogicException(sprintf(
                    'Field "%s" is expected by %s but missing in %s::getFieldDefinition().',
                    $field,
                    $this->entityDefinition->label,
                    $this->entityDefinition->entityClass
                ));

            $setter = 'set' . ucfirst($fieldDefinition['propertyName'] ?? $field);
            $raw = $data[$field] ?? $this->request->getParam($field);
            $entityObject->$setter(
                $this->castRequestValue($raw, $fieldDefinition)
            );
        }

        return $entityObject;
    }

    private function getEntityFieldDefinitions(): array
    {
        /** @var class-string<Entity> $entityClass */
        $entityClass = $this->entityDefinition->entityClass;
        $indexed = [];

        foreach ($entityClass::getFieldDefinition() as $definition) {
            $indexed[$definition['propertyName'] ?? $definition['name']] = $definition;
        }

        return $indexed;
    }

    private function castRequestValue(mixed $raw, array $fieldDefinition): mixed
    {
        if (!empty($fieldDefinition['foreignEntity'])) {
            return $this->normalizeForeignKey($raw);
        }

        $isEmpty = $raw === null || $raw === '';
        $type = strtoupper((string)($fieldDefinition['type'] ?? 'VARCHAR'));

        return match (true) {
            in_array($type, ['INT', 'INTEGER', 'BIGINT', 'SMALLINT', 'TINYINT'], true)
                => is_numeric($raw) ? (int)$raw : null,

            in_array($type, ['DECIMAL', 'NUMERIC', 'FLOAT', 'DOUBLE'], true)
                => is_numeric($raw) ? (float)$raw : null,

            $type === 'TEXT'
                => $isEmpty ? '' : $raw,

            $type === 'DATE'
                => $isEmpty ? null : $raw,

            default => $raw,
        };
    }

    private function normalizeForeignKey(mixed $raw): ?int
    {
        if (!is_numeric($raw)) {
            return null;
        }

        $id = (int)$raw;

        return $id > 0 ? $id : null;
    }
}