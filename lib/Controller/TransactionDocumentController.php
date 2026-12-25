<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Db\TransactionDocumentMapper;
use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCA\SfxonItam\Definition\TransactionDefinition;
use OCA\SfxonItam\Definition\TransactionDocumentDefinition;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\DeleteGuardService;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCA\SfxonItam\Service\TransactionDocumentService;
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
class TransactionDocumentController extends AbstractItamController
{
    public function __construct(
        string $appName,
        IRequest $request,
        TransactionDocumentMapper $transactionDocumentMapper,
        TransactionDocumentService $transactionDocumentService,
        CustomFieldService $customFieldService,
        ListViewSettingsService $listViewSettingsService,
        IInitialState $initialState,
        TransactionDocumentDefinition $definition,
        EntityRegistry $entityRegistry,
        DeleteGuardService $deleteGuardService,
    ) {
        parent::__construct(
            $appName,
            $request,
            $definition,
            $deleteGuardService,
            $transactionDocumentMapper,
            $entityRegistry,
            $initialState,
            $listViewSettingsService,
            $customFieldService,
            $transactionDocumentService
        );
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::DELETE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'DELETE', url: '/transactionDocument/{id}', requirements: ['id' => '\d+'])]
    public function delete(int $id): JSONResponse
    {
        // Only the database row is removed, the Nextcloud file stays untouched.
        return $this->doDelete($id);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transactionDocument/detail')]
    public function detail(): TemplateResponse
    {
        return $this->doDetail();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transactionDocument/')]
    public function index(): TemplateResponse
    {
        return $this->doIndex();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transactionDocument/list')]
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
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/transactionDocument/save')]
    public function save(): DataResponse
    {
        return $this->doUpsert();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/transactionDocument/{id}', requirements: ['id' => '\d+'])]
    public function show(int $id): JSONResponse
    {
        return $this->doShow($id);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'PUT', url: '/transactionDocument/{id}', requirements: ['id' => '\d+'])]
    public function update(int $id): DataResponse
    {
        return $this->doUpsert($id);
    }

    /**
     * All documents of one transaction (standard list response).
     */
    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::READ)]
    // Filtered by the transaction: without read right on transactions the filter would be dropped (all documents).
    #[RequiresPermission(module: TransactionDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transactionDocument/forTransaction/{transactionId}', requirements: ['transactionId' => '\d+'])]
    public function forTransaction(int $transactionId): JSONResponse
    {
        return $this->doList('documentDate', 'ASC', 1, 1000, ['transactionId' => [$transactionId]]);
    }
}