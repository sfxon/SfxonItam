<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Db\TransactionTypeMapper;
use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCA\SfxonItam\Definition\TransactionTypeDefinition;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\DeleteGuardService;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCA\SfxonItam\Service\TransactionTypeService;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IRequest;

/**
 * @psalm-suppress UnusedClass
 */
class TransactionTypeController extends AbstractItamController
{
    public function __construct(
        string $appName,
        IRequest $request,
        TransactionTypeMapper $transactionTypeMapper,
        private readonly TransactionTypeService $transactionTypeService,
        CustomFieldService $customFieldService,
        ListViewSettingsService $listViewSettingsService,
        IInitialState $initialState,
        TransactionTypeDefinition $definition,
        EntityRegistry $entityRegistry,
        DeleteGuardService $deleteGuardService,)
    {
        parent::__construct(
            $appName,
            $request,
            $definition,
            $deleteGuardService,
            $transactionTypeMapper,
            $entityRegistry,
            $initialState,
            $listViewSettingsService,
            $customFieldService,
            $transactionTypeService
        );
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionTypeDefinition::KEY, level: RequiresPermission::DELETE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'DELETE', url: '/transactionType/{id}', requirements: ['id' => '\d+'])]
    public function delete(int $id): JSONResponse
    {
        // System types are never deleted. Everything else is protected by the delete guard (used by transactions).
        $violation = $this->transactionTypeService->findSystemTypeViolation($id);

        if ($violation !== null) {
            return $this->deleteViolationResponse($violation);
        }

        return $this->doDelete($id);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionTypeDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transactionType/detail')]
    public function detail(): TemplateResponse
    {
        return $this->doDetail();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionTypeDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transactionType/')]
    public function index(): TemplateResponse
    {
        return $this->doIndex();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionTypeDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transactionType/list')]
    public function list(
        ?string $orderBy = null,
        string $direction = 'ASC',
        int $page = 1,
        int $limit = 25,
        ?array $filters = null,
    ): JSONResponse {
        return $this->doList($orderBy, $direction, $page, $limit, $filters);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionTypeDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/transactionType/save')]
    public function save(): DataResponse
    {
        return $this->doUpsert();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionTypeDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/transactionType/{id}', requirements: ['id' => '\d+'])]
    public function show(int $id): JSONResponse
    {
        return $this->doShow($id);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionTypeDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'PUT', url: '/transactionType/{id}', requirements: ['id' => '\d+'])]
    public function update(int $id): DataResponse
    {
        return $this->doUpsert($id);
    }

    /**
     * Completes a missing sortOrder, so that it is never null (also for API calls without the frontend).
     * Updates of system types are rejected by TransactionTypeService::validateData().
     */
    protected function preProcessParams(array $params, ?int $id): array
    {
        return $this->transactionTypeService->completeTypeData($params, $id);
    }
}