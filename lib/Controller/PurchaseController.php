<?php declare(strict_types=1);

namespace OCA\SfxonItam\Controller;

use OCA\SfxonItam\Db\DeviceMapper;
use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Db\PurchaseMapper;
use OCA\SfxonItam\Db\TransactionMapper;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCA\SfxonItam\Definition\DeviceDefinition;
use OCA\SfxonItam\Definition\PurchaseDefinition;
use OCA\SfxonItam\Definition\TransactionDefinition;
use OCA\SfxonItam\Definition\TransactionDocumentDefinition;
use OCA\SfxonItam\Definition\TransactionTypeDefinition;
use OCA\SfxonItam\Service\CustomFieldService;
use OCA\SfxonItam\Service\DeleteGuardService;
use OCA\SfxonItam\Service\ListViewSettingsService;
use OCA\SfxonItam\Service\PermissionService;
use OCA\SfxonItam\Service\PurchaseService;
use OCA\SfxonItam\Service\ValidationException;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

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
        private readonly PermissionService $permissionService,
        private readonly IUserSession $userSession,
        private readonly IL10N $l,
        CustomFieldService $customFieldService,
        ListViewSettingsService $listViewSettingsService,
        IInitialState $initialState,
        PurchaseDefinition $definition,
        private readonly EntityRegistry $registry,
        DeleteGuardService $deleteGuardService,)
    {
        parent::__construct(
            $appName,
            $request,
            $definition,
            $deleteGuardService,
            $purchaseMapper,
            $registry,
            $initialState,
            $listViewSettingsService,
            $customFieldService,
            $purchaseService
        );
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::DELETE)]
    #[RequiresPermission(module: TransactionDefinition::KEY, level: RequiresPermission::DELETE)]
    #[RequiresPermission(module: TransactionDocumentDefinition::KEY, level: RequiresPermission::DELETE)]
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
    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/purchase/detail')]
    public function detail(): TemplateResponse
    {
        return $this->doDetail();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/purchase/')]
    public function index(): TemplateResponse
    {
        return $this->doIndex();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::READ)]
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

    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/purchase/save')]
    public function save(): DataResponse
    {
        return $this->doUpsert();
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/purchase/{id}', requirements: ['id' => '\d+'])]
    public function show(int $id): JSONResponse
    {
        return $this->doShow($id);
    }

    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::WRITE)]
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
    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/purchase/device-counts')]
    public function deviceCounts(string $ids = ''): JSONResponse
    {
        // The counts come from the devices: without read right on devices none are delivered (the views show no count).
        if (!$this->foreignKeyAccess()->isReadable(DeviceDefinition::KEY)) {
            return new JSONResponse(['counts' => [], 'locked' => true]);
        }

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
    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::WRITE)]
    // The first transaction ("order") is created with the purchase.
    #[RequiresPermission(module: TransactionDefinition::KEY, level: RequiresPermission::WRITE)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'POST', url: '/purchase/with-order')]
    public function createWithOrder(): DataResponse
    {
        $purchase = [];

        foreach (self::PURCHASE_FIELDS as $field) {
            $purchase[$field] = $this->request->getParam($field);
        }

        $documents = $this->request->getParam('documents');

        // Documents are optional, so their right is only needed if documents are attached.
        if (is_array($documents) && $documents !== [] && !$this->may(TransactionDocumentDefinition::KEY, RequiresPermission::WRITE)) {
            return new DataResponse([
                'status' => 'error',
                'errors' => ['documents' => $this->l->t('You do not have the permission to attach documents.')],
            ], Http::STATUS_FORBIDDEN);
        }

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
    #[NoAdminRequired]
    #[RequiresPermission(module: PurchaseDefinition::KEY, level: RequiresPermission::READ)]
    #[RequiresPermission(module: TransactionDefinition::KEY, level: RequiresPermission::READ)]
    #[OpenAPI(OpenAPI::SCOPE_IGNORE)]
    #[FrontpageRoute(verb: 'GET', url: '/purchase/{id}/transactions', requirements: ['id' => '\d+'])]
    public function transactions(int $id): JSONResponse
    {
        try {
            $this->purchaseMapper->findById($id);
        } catch (DoesNotExistException) {
            return $this->notFoundResponse();
        }

        // Relations of modules the user may not read (transaction type, documents) are not even loaded.
        $includes = $this->foreignKeyAccess()->withoutLockedIncludes(self::TRANSACTION_INCLUDES);
        $result = $this->transactionMapper->findByPurchaseIdWithRelations($id, $includes);
        $relations = $result['relations'];
        $customFields = $this->accessibleCustomFields(self::TRANSACTION_CUSTOM_FIELD_GROUP);
        $lockedProperties = $this->foreignKeyAccess()->lockedProperties($this->registry->get(TransactionDefinition::KEY));

        $transactions = [];

        foreach ($result['mainData'] as $transaction) {
            $item = $transaction->jsonSerialize($customFields);

            foreach ($lockedProperties as $property) {
                if (array_key_exists($property, $item)) {
                    $item[$property] = null;
                }
            }

            $type = $relations['transactionType'][$transaction->getTransactionTypeId()] ?? null;
            $item['transactionType'] = $type === null ? null : ['id' => (int)$type['id'], 'name' => $type['name']];

            $item['documents'] = array_map(
                fn (array $row): array => $this->documentFromRow($row),
                $relations['docs'][$transaction->getId()] ?? []
            );

            $transactions[] = $item;
        }

        return new JSONResponse([
            'transactions' => $transactions,
            // The views show a lock instead of the (missing) data.
            'documentsLocked' => !$this->foreignKeyAccess()->isReadable(TransactionDocumentDefinition::KEY),
            'transactionTypeLocked' => !$this->foreignKeyAccess()->isReadable(TransactionTypeDefinition::KEY),
        ]);
    }

    private function may(string $module, string $level): bool
    {
        $user = $this->userSession->getUser();

        return $user !== null && $this->permissionService->can($user, $module, $level);
    }

    /**
     * Custom field definitions of a group without the foreign key fields whose target the user may not read.
     *
     * @return array<int, array<string, mixed>>
     */
    private function accessibleCustomFields(string $group): array
    {
        $fields = $this->customFieldService->getCustomFieldsDefinitionByGroup($group);
        $locked = $this->foreignKeyAccess()->lockedCustomFieldNames($fields);

        return $locked === []
            ? $fields
            : array_values(array_filter($fields, static fn (array $f): bool => !in_array($f['technicalName'] ?? null, $locked, true)));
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