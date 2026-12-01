<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\Db\Device;
use OCA\SfxonItam\Db\DeviceMapper;
use OCA\SfxonItam\Db\Purchase;
use OCA\SfxonItam\Db\PurchaseMapper;
use OCA\SfxonItam\Db\Transaction;
use OCA\SfxonItam\Db\TransactionDocumentMapper;
use OCA\SfxonItam\Db\TransactionMapper;
use OCA\SfxonItam\Db\TransactionTypeMapper;
use OCA\SfxonItam\Validator\PurchaseValidator;
use OCA\SfxonItam\Validator\TransactionValidator;
use OCA\SfxonItam\Validator\TValidatesFields;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\Entity;
use OCP\IDBConnection;
use OCP\IL10N;

class TransactionService extends ItamServiceAbstract
{
    use TValidatesFields;

    public function __construct(
        private readonly TransactionValidator $transactionValidator,
        private readonly PurchaseValidator $purchaseValidator,
        private readonly TransactionMapper $transactionMapper,
        private readonly TransactionTypeMapper $transactionTypeMapper,
        private readonly TransactionDocumentMapper $transactionDocumentMapper,
        private readonly PurchaseMapper $purchaseMapper,
        private readonly DeviceMapper $deviceMapper,
        private readonly IDBConnection $db,
        private readonly IL10N $l,)
    {
    }

    public function createNewEntity(): Entity
    {
        return new Transaction();
    }

    public function getDataFromRequest($requestArray, $expectedFields)
    {
        return array_intersect_key(
            $requestArray,
            array_flip($expectedFields)
        );
    }

    public function validateData(array $data, ?int $excludeId = null)
    {
        return $this->transactionValidator->validate($data, $excludeId);
    }

    public function completeTransactionData(array $params, ?int $id): array
    {
        if (!$this->isBlank($params['sortOrder'] ?? null)) {
            return $params;
        }

        $typeId = $this->toPositiveInt($params['transactionTypeId'] ?? null);

        if ($id === null) {
            $sortOrder = $this->findTypeSortOrder($typeId);

            if ($sortOrder !== null) {
                $params['sortOrder'] = $sortOrder;
            }

            return $params;
        }

        try {
            $existing = $this->transactionMapper->findById($id)['mainData'];
        } catch (DoesNotExistException) {
            // Unknown id: the controller answers with 404 anyway.
            return $params;
        }

        if ($typeId !== null && $typeId !== (int)$existing->getTransactionTypeId()) {
            $sortOrder = $this->findTypeSortOrder($typeId);

            if ($sortOrder !== null) {
                $params['sortOrder'] = $sortOrder;

                return $params;
            }
        }

        $params['sortOrder'] = (int)$existing->getSortOrder();

        return $params;
    }

    /**
     * @throws DoesNotExistException
     */
    public function deleteWithDocuments(int $id): void
    {
        $this->db->beginTransaction();

        try {
            $transaction = $this->transactionMapper->findById($id)['mainData'];

            $this->transactionDocumentMapper->deleteByTransactionId($id);
            $this->transactionMapper->delete($transaction);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();

            throw $e;
        }
    }

    /**
     * @param array $purchaseData  name, purchaseDate, lastDayOfGuarantee, merchantId
     * @param array $transactionData transactionTypeId, transactionDate, sortOrder, comment (purchaseId is set here)
     * @return array{purchase: array, transaction: array, device: array}
     * @throws ValidationException with errors keyed by field (deviceId, purchase fields, transaction fields)
     */
    public function createWithPurchase(int $deviceId, array $purchaseData, array $transactionData): array
    {
        $this->db->beginTransaction();

        try {
            $device = $this->findDeviceWithoutPurchase($deviceId);
            $transactionData = $this->completeTransactionData($transactionData, null);

            $errors = $this->validatePurchaseAndTransaction($purchaseData, $transactionData);

            if ($errors !== []) {
                throw new ValidationException($errors);
            }

            $purchase = $this->purchaseMapper->insert($this->buildPurchase($purchaseData));
            $transactionData['purchaseId'] = $purchase->getId();
            $result = $this->transactionValidator->validate($transactionData);

            if (!$result['valid']) {
                throw new ValidationException($result['errors']);
            }

            $transaction = $this->transactionMapper->insert($this->buildTransaction($transactionData));
            $device->setPurchaseId($purchase->getId());
            $device = $this->deviceMapper->update($device);

            $this->db->commit();

            return [
                'purchase' => $purchase->jsonSerialize(),
                'transaction' => $transaction->jsonSerialize(),
                'device' => $device->jsonSerialize(),
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();

            throw $e;
        }
    }

    private function findDeviceWithoutPurchase(int $deviceId): Device
    {
        try {
            $device = $this->deviceMapper->findById($deviceId)['mainData'];
        } catch (DoesNotExistException) {
            throw new ValidationException(['deviceId' => $this->l->t('The device does not exist.')]);
        }

        if ($device->getPurchaseId() !== null) {
            throw new ValidationException(['deviceId' => $this->l->t('This device already has a purchase.')]);
        }

        return $device;
    }

    /**
     * @return array<string, string>
     */
    private function validatePurchaseAndTransaction(array $purchaseData, array $transactionData): array
    {
        $purchaseResult = $this->purchaseValidator->validate($purchaseData);

        $transactionResult = $this->transactionValidator->validate(array_merge($transactionData, ['purchaseId' => null]));
        $transactionErrors = $transactionResult['errors'];
        unset($transactionErrors['purchaseId']);

        return array_merge($purchaseResult['errors'], $transactionErrors);
    }

    private function buildPurchase(array $data): Purchase
    {
        $purchase = new Purchase();
        $purchase->setName($this->toNullableString($data['name'] ?? null));
        $purchase->setPurchaseDate($this->toNullableString($data['purchaseDate'] ?? null));
        $purchase->setLastDayOfGuarantee($this->toNullableString($data['lastDayOfGuarantee'] ?? null));
        $purchase->setMerchantId($this->toPositiveInt($data['merchantId'] ?? null));

        return $purchase;
    }

    private function buildTransaction(array $data): Transaction
    {
        $transaction = new Transaction();
        $transaction->setPurchaseId($this->toPositiveInt($data['purchaseId'] ?? null));
        $transaction->setTransactionTypeId($this->toPositiveInt($data['transactionTypeId'] ?? null));
        $transaction->setTransactionDate($this->toNullableString($data['transactionDate'] ?? null));
        $transaction->setSortOrder($this->toNonNegativeInt($data['sortOrder'] ?? null));
        // Same as the generic controller path: an empty TEXT value is stored as ''.
        $transaction->setComment($this->isBlank($data['comment'] ?? null) ? '' : (string)$data['comment']);

        return $transaction;
    }

    private function findTypeSortOrder(?int $typeId): ?int
    {
        if ($typeId === null) {
            return null;
        }

        try {
            return (int)$this->transactionTypeMapper->findById($typeId)['mainData']->getSortOrder();
        } catch (DoesNotExistException) {
            return null;
        }
    }
}