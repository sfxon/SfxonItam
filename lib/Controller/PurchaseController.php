<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Db\DeviceMapper;
use OCA\SfxonItam\Db\PurchaseMapper;
use OCA\SfxonItam\Db\TransactionMapper;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCA\SfxonItam\Definition\PurchaseDefinition;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\DeleteGuardService;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCA\SfxonItam\Service\PurchaseService;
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
class PurchaseController extends AbstractItamController
{
    private const TRANSACTION_CUSTOM_FIELD_GROUP = 'sfxon_transaction';

    /** Purchase fields accepted by createWithOrder(). */
    private const PURCHASE_FIELDS = ['name', 'purchaseDate', 'lastDayOfGuarantee', 'merchantId'];

    private const MAX_DEVICE_COUNT_IDS = 200;

    /** Relations loaded for the transactions of a purchase (server-side config, never taken from the request). */
    private const TRANSACTION_INCLUDES = [
        'transactionType' => ['fields' => ['id', 'name']],
        'docs' => [
            'hasMany' => true,
            'table' => 'sfxon_transaction_document',
            'foreignKey' => 'transaction_id',
            'fields' => [
                'id',
                'name',
                'document_date',
                'document_id',
                'document_number_external',
                'document_number_internal',
            ],
        ],
    ];

    public function __construct(
        string $appName,
        IRequest $request,
        private readonly PurchaseMapper $purchaseMapper,
        private readonly PurchaseService $purchaseService,
        private readonly TransactionMapper $transactionMapper,
        private readonly DeviceMapper $deviceMapper,
        CustomFieldService $customFieldService,
        ListViewSettingsService $listViewSettingsService,
        IInitialState $initialState,
        PurchaseDefinition $definition,
        EntityRegistry $entityRegistry,
        DeleteGuardService $deleteGuardService,)
    {
        parent::__construct(
            $appName,
            $request,
            $definition,
            $deleteGuardService,
            $purchaseMapper,
            $entityRegistry,
            $initialState,
            $listViewSettingsService,
            $customFieldService,
            $purchaseService
        );
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'DELETE', url: '/purchase/{id}', requirements: ['id' => '\d+'])]
    public function delete(int $id): JSONResponse
    {
        // Guards (devices still using the purchase) first, then transactions and documents are removed with it.
        $violation = $this->deleteGuardService->findViolation($this->entityDefinition, $id);

        if ($violation !== null) {
            return $this->deleteViolationResponse($violation);
        }

        try {
            $this->purchaseService->deleteCascade($id);
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        return new JSONResponse(['status' => 'ok']);
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/purchase/detail')]
    public function detail(): TemplateResponse
    {
        return $this->doDetail();
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/purchase/')]
    public function index(): TemplateResponse
    {
        return $this->doIndex();
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/purchase/list')]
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
    #[FrontpageRoute(verb: 'POST', url: '/purchase/save')]
    public function save(): DataResponse
    {
        return $this->doUpsert();
    }

    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/purchase/{id}', requirements: ['id' => '\d+'])]
    public function show(int $id): JSONResponse
    {
        return $this->doShow($id);
    }

    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'PUT', url: '/purchase/{id}', requirements: ['id' => '\d+'])]
    public function update(int $id): DataResponse
    {
        return $this->doUpsert($id);
    }

    /**
     * Number of devices per purchase. Query: ids=1,2,3. Answer: {counts: {purchaseId: count}}.
     * Purchases without devices are missing in the answer.
     */
    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/purchase/device-counts')]
    public function deviceCounts(string $ids = ''): JSONResponse
    {
        $purchaseIds = array_slice(
            array_values(array_filter(array_map('intval', explode(',', $ids)), static fn (int $id): bool => $id > 0)),
            0,
            self::MAX_DEVICE_COUNT_IDS
        );

        return new JSONResponse(['counts' => $this->deviceMapper->countByPurchaseIds($purchaseIds)]);
    }

    /**
     * Creates a purchase with its first transaction ("order") and its documents (one request, one database transaction).
     * Body: {name, purchaseDate, lastDayOfGuarantee, merchantId, documents: [{documentId, name}]}
     */
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/purchase/with-order')]
    public function createWithOrder(): DataResponse
    {
        $purchase = [];

        foreach (self::PURCHASE_FIELDS as $field) {
            $purchase[$field] = $this->request->getParam($field);
        }

        $documents = $this->request->getParam('documents');

        try {
            $result = $this->purchaseService->createWithOrder($purchase, is_array($documents) ? $documents : []);
        } catch (ValidationException $e) {
            return $this->validationErrorResponse($e->getErrors());
        }

        return new DataResponse(['status' => 'ok'] + $result);
    }

    /**
     * Gets all transactions of a purchase in chronological order, each with its type and its documents.
     */
    #[NoCSRFRequired]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/purchase/{id}/transactions', requirements: ['id' => '\d+'])]
    public function transactions(int $id): JSONResponse
    {
        try {
            $this->purchaseMapper->findById($id);
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        $result = $this->transactionMapper->findByPurchaseIdWithRelations($id, self::TRANSACTION_INCLUDES);
        $relations = $result['relations'];
        $customFields = $this->customFieldService->getCustomFieldsDefinitionByGroup(self::TRANSACTION_CUSTOM_FIELD_GROUP);

        $transactions = [];

        foreach ($result['mainData'] as $transaction) {
            $item = $transaction->jsonSerialize($customFields);

            $type = $relations['transactionType'][$transaction->getTransactionTypeId()] ?? null;
            $item['transactionType'] = $type === null ? null : ['id' => (int)$type['id'], 'name' => $type['name']];

            $item['documents'] = array_map(
                fn (array $row): array => $this->documentFromRow($row),
                $relations['docs'][$transaction->getId()] ?? []
            );

            $transactions[] = $item;
        }

        return new JSONResponse(['transactions' => $transactions]);
    }

    /**
     * @param array<string, mixed> $row Raw row of sfxon_transaction_document
     * @return array<string, mixed>
     */
    private function documentFromRow(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'documentDate' => $row['document_date'],
            'documentId' => $row['document_id'] === null ? null : (int)$row['document_id'],
            'documentNumberExternal' => $row['document_number_external'],
            'documentNumberInternal' => $row['document_number_internal'],
        ];
    }
}