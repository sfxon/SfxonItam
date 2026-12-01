<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Db\TransactionMapper;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCA\SfxonItam\Definition\TransactionDefinition;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\DeleteGuardService;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCA\SfxonItam\Service\TransactionService;
use OCA\SfxonItam\Service\ValidationException;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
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
class TransactionController extends AbstractItamController
{
    public function __construct(
        string $appName,
        IRequest $request,
        TransactionMapper $transactionMapper,
        private readonly TransactionService $transactionService,
        CustomFieldService $customFieldService,
        ListViewSettingsService $listViewSettingsService,
        IInitialState $initialState,
        TransactionDefinition $definition,
        EntityRegistry $entityRegistry,
        DeleteGuardService $deleteGuardService,)
    {
        parent::__construct(
            $appName,
            $request,
            $definition,
            $deleteGuardService,
            $transactionMapper,
            $entityRegistry,
            $initialState,
            $listViewSettingsService,
            $customFieldService,
            $transactionService
        );
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'DELETE', url: '/transaction/{id}', requirements: ['id' => '\d+'])]
    public function delete(int $id): JSONResponse
    {
        // No delete guards: the documents of the transaction are deleted with it (database rows only).
        try {
            $this->transactionService->deleteWithDocuments($id);
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        return new JSONResponse(['status' => 'ok']);
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transaction/detail')]
    public function detail(): TemplateResponse
    {
        return $this->doDetail();
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transaction/')]
    public function index(): TemplateResponse
    {
        return $this->doIndex();
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/transaction/list')]
    public function list(
        ?string $orderBy = null,
        string $direction = 'ASC',
        int $page = 1,
        int $limit = 25,
        ?array $filters = null,
    ): JSONResponse {
        return $this->doList($orderBy, $direction, $page, $limit, $filters);
    }

    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/transaction/save')]
    public function save(): DataResponse
    {
        return $this->doUpsert();
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/transaction/{id}', requirements: ['id' => '\d+'])]
    public function show(int $id): JSONResponse
    {
        return $this->doShow($id);
    }

    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'PUT', url: '/transaction/{id}', requirements: ['id' => '\d+'])]
    public function update(int $id): DataResponse
    {
        return $this->doUpsert($id);
    }

    /**
     * Creates the first transaction of a device together with its purchase (one request, one database transaction).
     * Body: {deviceId, purchase: {name, purchaseDate, lastDayOfGuarantee, merchantId},
     *        transaction: {transactionTypeId, transactionDate, comment}}
     */
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/transaction/createForDevice')]
    public function createForDevice(): DataResponse
    {
        $deviceId = $this->request->getParam('deviceId');
        $purchase = $this->request->getParam('purchase');
        $transaction = $this->request->getParam('transaction');

        try {
            $result = $this->transactionService->createWithPurchase(
                is_numeric($deviceId) ? (int)$deviceId : 0,
                is_array($purchase) ? $purchase : [],
                is_array($transaction) ? $transaction : []
            );
        } catch (ValidationException $e) {
            return $this->validationErrorResponse($e->getErrors());
        }

        return new DataResponse(['status' => 'ok'] + $result);
    }

    /**
     * Completes a missing sortOrder, so that it is never null (also for API calls without the frontend).
     */
    protected function preProcessParams(array $params, ?int $id): array
    {
        return $this->transactionService->completeTransactionData($params, $id);
    }
}