<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\Entity;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\NotFoundResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use OCA\SfxonItam\AppInfo\Application;
use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Db\CustomFieldGroupMapper;
use OCA\SfxonItam\Db\CustomFieldMapper;
use OCA\SfxonItam\ForeignKey\ForeignKeyRegistry;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCA\SfxonItam\Service\ModuleCatalog;

/**
 * @psalm-suppress UnusedClass
 */
class CustomFieldController extends Controller {
    use ProvidesAccessState;

    private const LIST_ID = 'custom-field-list';
    private const ALLOWED_LIMITS = [10, 25, 50, 100, 500, 1000];
    private const DEFAULT_LIMIT = 25;

    private array $expectedFields = [
        'customFieldGroupId',
        'technicalName',
        'name',
        'type',
        'position',
        'options',
        'editable',
        'validation',
        'comment'
    ];

    private array $expectedUpdateFields = [
        'name',
        'position',
        'options',
        'editable',
        'validation',
        'comment'
    ];

    public function __construct(
        string $appName,
        IRequest $request,
        private CustomFieldGroupMapper $customFieldGroupMapper,
        private CustomFieldMapper $customFieldMapper,
        private readonly CustomFieldService $customFieldService,
        private readonly IInitialState $initialState,
        private readonly ListViewSettingsService $listViewSettingsService,
        private readonly LoggerInterface $logger,)
    {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: ModuleCatalog::CUSTOM_FIELD, level: RequiresPermission::DELETE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'DELETE', url: '/custom-field/{id}')]
    public function delete(int $id): JSONResponse
    {
        try {
            $this->customFieldService->deleteCustomField($id);
        } catch (DoesNotExistException) {
            return $this->jsonError('Custom field not found', Http::STATUS_NOT_FOUND);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), Http::STATUS_BAD_REQUEST);
        } catch (\Exception $e) {
            $this->logUnexpected($e);

            return $this->jsonError('Unexpected error.', Http::STATUS_INTERNAL_SERVER_ERROR);
        }

        return new JSONResponse(['status' => 'ok']);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: ModuleCatalog::CUSTOM_FIELD, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/custom-field/detail')]
    public function detail(): TemplateResponse|NotFoundResponse
    {
        $customFieldId = (int)$this->request->getParam('customFieldId');

        if ($customFieldId === 0) {
            $customFieldGroupId = (int)$this->request->getParam('customFieldGroupId');
        } else {
            try {
                $customFieldGroupId = (int)$this->customFieldMapper->findById($customFieldId)->getCustomFieldGroupId();
            } catch (DoesNotExistException) {
                return new NotFoundResponse();
            }
        }

        $customFieldGroup = $this->findGroup($customFieldGroupId);

        if ($customFieldGroup === null) {
            return new NotFoundResponse();
        }

        $foreignKeyTargets = [];

        foreach (ForeignKeyRegistry::getTargets() as $key => $target) {
            $foreignKeyTargets[] = [
                'id' => $key,
                'label' => $target['label'],
                'labelFields' => $target['labelFields'],
            ];
        }

        $this->provideAccessState($this->initialState);

        return new TemplateResponse(
            Application::APP_ID,
            'custom-field/editor',
            [
                'customFieldGroupId' => $customFieldGroupId,
                'customFieldGroup' => $customFieldGroup,
                'foreignKeyTargets' => $foreignKeyTargets,
            ]
        );
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: ModuleCatalog::CUSTOM_FIELD, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/custom-field/')]
    public function index(): TemplateResponse|NotFoundResponse
    {
        $customFieldGroupId = (int)$this->request->getParam('customFieldGroupId');
        $customFieldGroup = $this->findGroup($customFieldGroupId);

        if ($customFieldGroup === null) {
            return new NotFoundResponse();
        }

        $this->initialState->provideInitialState(
            'listViewColumnOrder-' . self::LIST_ID,
            $this->listViewSettingsService->getColumnOrder(self::LIST_ID)
        );
        $this->initialState->provideInitialState(
            'listViewUiState-' . self::LIST_ID,
            $this->listViewSettingsService->getUiState(self::LIST_ID)
        );

        $this->provideAccessState($this->initialState);

        return new TemplateResponse(
            Application::APP_ID,
            'custom-field/list',
            ['customFieldGroupId' => $customFieldGroupId, 'customFieldGroup' => $customFieldGroup],
        );
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: ModuleCatalog::CUSTOM_FIELD, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/custom-field/list')]
    public function list(
        string $orderBy = 'name',
        string $direction = 'ASC',
        int $page = 1,
        int $limit = self::DEFAULT_LIMIT,
        ?array $filters = null): JSONResponse
    {
        $customFieldGroupId = (int)$this->request->getParam('customFieldGroupId');

        if ($this->findGroup($customFieldGroupId) === null) {
            return $this->jsonError('Custom field group not found', Http::STATUS_NOT_FOUND);
        }

        if (!in_array($limit, self::ALLOWED_LIMITS, true)) {
            $limit = self::DEFAULT_LIMIT;
        }

        $offset = (max($page, 1) - 1) * $limit;
        $result = $this->customFieldMapper->searchPaged($customFieldGroupId, $orderBy, $direction, $limit, $offset, $filters);
        $total = $this->customFieldMapper->countAll($customFieldGroupId, $filters);

        return new JSONResponse([
            'result' => $result,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: ModuleCatalog::CUSTOM_FIELD, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/custom-field/save')]
    public function save(): DataResponse
    {
        return $this->persist();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: ModuleCatalog::CUSTOM_FIELD, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/custom-field/{id}')]
    public function show(int $id): JSONResponse
    {
        try {
            $customField = $this->customFieldMapper->findById($id);
        } catch (DoesNotExistException) {
            return $this->jsonError('Custom field not found', Http::STATUS_NOT_FOUND);
        }

        return new JSONResponse($customField->jsonSerialize());
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: ModuleCatalog::CUSTOM_FIELD, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'PUT', url: '/custom-field/{id}')]
    public function update(int $id): DataResponse
    {
        return $this->persist($id);
    }

    private function jsonError(string $message, int $status): JSONResponse
    {
        return new JSONResponse(['status' => 'error', 'message' => $message], $status);
    }

    private function dataError(string $message, int $status): DataResponse
    {
        return new DataResponse(['status' => 'error', 'message' => $message], $status);
    }

    private function persist(?int $id = null): DataResponse
    {
        $isUpdate = $id !== null;

        try {
            $customField = $isUpdate ? $this->customFieldMapper->findById($id) : null;

            $data = $this->customFieldService->getDataFromRequest(
                $this->request->getParams(),
                $isUpdate ? $this->expectedUpdateFields : $this->expectedFields
            );

            $result = $isUpdate
                ? $this->customFieldService->validateUpdateData($data, $id)
                : $this->customFieldService->validateData($data);

            if ($result['valid'] === false) {
                return $this->validationError($result['errors']);
            }

            if ($isUpdate) {
                $customField->setName($data['name']);
                $customField->setPosition((int)$data['position']);
                $customField->setComment($data['comment'] ?? '');
                $customField->setEditable(filter_var($data['editable'], FILTER_VALIDATE_BOOLEAN));
                $customField->setValidation(json_encode($data['validation']));

                if (array_key_exists('options', $data) && $data['options'] !== null) {
                    $customField->setOptions(
                        is_string($data['options']) ? $data['options'] : json_encode($data['options'])
                    );
                }

                $customField = $this->customFieldMapper->update($customField);
            } else {
                $customField = $this->customFieldService->createCustomField($data);
            }
        } catch (DoesNotExistException) {
            return $this->dataError('Custom field not found', Http::STATUS_NOT_FOUND);
        } catch (\InvalidArgumentException $e) {
            return $this->dataError($e->getMessage(), Http::STATUS_BAD_REQUEST);
        } catch (\Exception $e) {
            $this->logUnexpected($e);

            return $this->dataError('Unexpected error.', Http::STATUS_INTERNAL_SERVER_ERROR);
        }

        return new DataResponse([
            'status' => 'ok',
            'id' => $customField->getId(),
        ]);
    }

    /**
     * The custom field group or null if it does not exist (the callers answer with 404).
     */
    private function findGroup(int $customFieldGroupId): ?Entity
    {
        try {
            return $this->customFieldGroupMapper->findById($customFieldGroupId);
        } catch (DoesNotExistException) {
            return null;
        }
    }

    /**
     * Unexpected errors are logged with all details. The client only gets a generic message.
     */
    private function logUnexpected(\Throwable $e): void
    {
        $this->logger->error($e->getMessage(), ['app' => Application::APP_ID, 'exception' => $e]);
    }

    private function validationError(array $errors): DataResponse
    {
        return new DataResponse(['status' => 'error', 'errors' => $errors], Http::STATUS_UNPROCESSABLE_ENTITY);
    }
}
