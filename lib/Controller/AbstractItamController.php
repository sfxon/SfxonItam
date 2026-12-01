<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\AppInfo\Application;
use OCA\SfxonItam\Db\EntityMapperAbstract;
use OCA\SfxonItam\Definition\EntityDefinition;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\DeleteGuardService;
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
        $customFields = $this->getCustomFields();
        $customColumns = $this->buildCustomColumns($customFields);
        $this->mapper->setCustomColumns($customColumns);
        $orderBy = $this->resolveOrderBy($orderBy, $customColumns);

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
            $this->entityDefinition->listIncludes
        );
        $total = $this->mapper->countAll($filters);

        $data['mainData'] = array_map(fn ($d) => $d->jsonSerialize($customFields), $data['mainData']);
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

            $data = $this->mapper->findById($id, $include);
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        $data['mainData'] = $data['mainData']->jsonSerialize($this->getCustomFields());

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
        $customFields = $this->getCustomFields();

        $data = $this->itamService->getDataFromRequest($params, $this->entityDefinition->expectedFields);
        $result = $this->itamService->validateData($data, $id);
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

    private function getCustomFields(): array
    {
        return $this->customFieldService->getCustomFieldsDefinitionByGroup($this->entityDefinition->customFieldGroup);
    }

    private function getTemplateParameters(): array
    {
        return [
            'entityDefinitions' => $this->entityRegistry->fieldDefinitions(),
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

        foreach ($this->entityDefinition->expectedFields as $field) {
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