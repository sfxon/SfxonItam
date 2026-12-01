<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\Db\Purchase;
use OCA\SfxonItam\Db\PurchaseMapper;
use OCA\SfxonItam\Db\Transaction;
use OCA\SfxonItam\Db\TransactionDocument;
use OCA\SfxonItam\Db\TransactionDocumentMapper;
use OCA\SfxonItam\Db\TransactionMapper;
use OCA\SfxonItam\Db\TransactionTypeMapper;
use OCA\SfxonItam\Validator\PurchaseValidator;
use OCA\SfxonItam\Validator\TransactionDocumentValidator;
use OCP\AppFramework\Db\Entity;
use OCP\IDBConnection;
use OCP\IL10N;

class PurchaseService extends ItamServiceAbstract
{
    /** Name of the system transaction type that is created together with every new purchase. */
    private const ORDER_TYPE_NAME = 'order';

    public function __construct(
        private readonly PurchaseValidator $purchaseValidator,
        private readonly PurchaseMapper $purchaseMapper,
        private readonly TransactionMapper $transactionMapper,
        private readonly TransactionTypeMapper $transactionTypeMapper,
        private readonly TransactionDocumentMapper $transactionDocumentMapper,
        private readonly TransactionDocumentValidator $transactionDocumentValidator,
        private readonly IDBConnection $db,
        private readonly IL10N $l,)
    {
    }

    public function createNewEntity(): Entity
    {
        return new Purchase();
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
        return $this->purchaseValidator->validate($data, $excludeId);
    }

    /**
     * Creates a purchase together with its first transaction (system type "order", dated with the purchase date)
     * and the given documents in one database transaction. The transaction has no asset mapping,
     * which means it concerns all assets of the purchase.
     *
     * @param array $purchaseData name, purchaseDate, lastDayOfGuarantee, merchantId
     * @param array $documents list of {documentId: Nextcloud file id, name}
     * @return array{id: int, purchase: array, transaction: array, documents: list<array>}
     * @throws ValidationException with errors keyed by field ("documents" for problems with the documents)
     */
    public function createWithOrder(array $purchaseData, array $documents): array
    {
        $purchaseResult = $this->purchaseValidator->validate($purchaseData);
        $errors = $purchaseResult['errors'];

        // The name column is NOT NULL without a default, so a missing name must never reach the insert.
        if ($this->nullableString($purchaseData['name'] ?? null) === null) {
            $errors['name'] = $this->l->t('The field "%s" is required.', ['name']);
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $this->db->beginTransaction();

        try {
            $orderType = $this->transactionTypeMapper->findByName(self::ORDER_TYPE_NAME);

            if ($orderType === null) {
                throw new \RuntimeException('The system transaction type "' . self::ORDER_TYPE_NAME . '" does not exist.');
            }

            $purchase = $this->purchaseMapper->insert($this->buildPurchase($purchaseData));

            $transaction = new Transaction();
            $transaction->setPurchaseId($purchase->getId());
            $transaction->setTransactionTypeId($orderType->getId());
            $transaction->setTransactionDate($purchase->getPurchaseDate());
            $transaction->setSortOrder((int)$orderType->getSortOrder());
            $transaction->setComment('');
            $transaction = $this->transactionMapper->insert($transaction);

            $createdDocuments = [];

            foreach ($documents as $document) {
                $createdDocuments[] = $this->insertDocument((int)$transaction->getId(), $document)->jsonSerialize();
            }

            $this->db->commit();

            return [
                'id' => (int)$purchase->getId(),
                'purchase' => $purchase->jsonSerialize(),
                'transaction' => $transaction->jsonSerialize(),
                'documents' => $createdDocuments,
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();

            throw $e;
        }
    }

    /**
     * Deletes a purchase together with its transactions and their documents in one database transaction.
     * Only database rows are removed, Nextcloud files are never touched.
     * The delete guards (devices still referencing the purchase) have to be checked by the caller beforehand.
     *
     * @throws \OCP\AppFramework\Db\DoesNotExistException
     */
    public function deleteCascade(int $id): void
    {
        $this->db->beginTransaction();

        try {
            $purchase = $this->purchaseMapper->findById($id)['mainData'];

            $transactionIds = $this->transactionMapper->findIdsByPurchaseId($id);
            $this->transactionDocumentMapper->deleteByTransactionIds($transactionIds);
            $this->transactionMapper->deleteByPurchaseId($id);
            $this->purchaseMapper->delete($purchase);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();

            throw $e;
        }
    }

    private function buildPurchase(array $data): Purchase
    {
        $purchase = new Purchase();
        $purchase->setName((string)$this->nullableString($data['name'] ?? null));
        $purchase->setPurchaseDate($this->nullableString($data['purchaseDate'] ?? null));
        $purchase->setLastDayOfGuarantee($this->nullableString($data['lastDayOfGuarantee'] ?? null));
        $purchase->setMerchantId($this->positiveInt($data['merchantId'] ?? null));

        return $purchase;
    }

    /**
     * @throws ValidationException
     */
    private function insertDocument(int $transactionId, mixed $document): TransactionDocument
    {
        if (!is_array($document)) {
            throw new ValidationException(['documents' => $this->l->t('The document data is invalid.')]);
        }

        $data = [
            'transactionId' => $transactionId,
            'documentId' => $this->positiveInt($document['documentId'] ?? null),
            'name' => $this->nullableString($document['name'] ?? null),
        ];

        $result = $this->transactionDocumentValidator->validate($data);

        if (!$result['valid']) {
            throw new ValidationException(['documents' => array_values($result['errors'])[0]]);
        }

        $entity = new TransactionDocument();
        $entity->setTransactionId($transactionId);
        $entity->setDocumentId($data['documentId']);
        $entity->setName($data['name']);

        return $this->transactionDocumentMapper->insert($entity);
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string)$value);

        return $value === '' ? null : $value;
    }

    private function positiveInt(mixed $value): ?int
    {
        return is_numeric($value) && (int)$value > 0 ? (int)$value : null;
    }
}