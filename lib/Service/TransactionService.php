<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\Db\Transaction;
use OCA\SfxonItam\Db\TransactionDocumentMapper;
use OCA\SfxonItam\Db\TransactionMapper;
use OCA\SfxonItam\Db\TransactionTypeMapper;
use OCA\SfxonItam\Validator\TransactionValidator;
use OCA\SfxonItam\Validator\TValidatesFields;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\Entity;
use OCP\IDBConnection;

class TransactionService extends ItamServiceAbstract
{
    use TValidatesFields;

    public function __construct(
        private readonly TransactionValidator $transactionValidator,
        private readonly TransactionMapper $transactionMapper,
        private readonly TransactionTypeMapper $transactionTypeMapper,
        private readonly TransactionDocumentMapper $transactionDocumentMapper,
        private readonly IDBConnection $db,)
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