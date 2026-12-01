<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\Db\TransactionType;
use OCA\SfxonItam\Db\TransactionTypeMapper;
use OCA\SfxonItam\Validator\TransactionTypeValidator;
use OCA\SfxonItam\Validator\TValidatesFields;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\Entity;
use OCP\IL10N;

class TransactionTypeService extends ItamServiceAbstract
{
    use TValidatesFields;

    private const SORT_ORDER_STEP = 10;

    public function __construct(
        private readonly TransactionTypeValidator $transactionTypeValidator,
        private readonly TransactionTypeMapper $mapper,
        private readonly IL10N $l,)
    {
    }

    public function createNewEntity(): Entity
    {
        $type = new TransactionType();
        $type->setIsSystem(0);

        return $type;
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
        if ($excludeId !== null && $this->isSystemType($excludeId)) {
            return [
                'valid' => false,
                'errors' => ['name' => $this->systemTypeMessage()],
            ];
        }

        return $this->transactionTypeValidator->validate($data, $excludeId);
    }

    public function findSystemTypeViolation(int $id): ?string
    {
        return $this->isSystemType($id) ? $this->systemTypeMessage() : null;
    }

    public function completeTypeData(array $params, ?int $id): array
    {
        if (!$this->isBlank($params['sortOrder'] ?? null)) {
            return $params;
        }

        if ($id === null) {
            $params['sortOrder'] = $this->mapper->findMaxSortOrder() + self::SORT_ORDER_STEP;

            return $params;
        }

        try {
            $existing = $this->mapper->findById($id)['mainData'];
            $params['sortOrder'] = (int)$existing->getSortOrder();
        } catch (DoesNotExistException) {
            // Unknown id: the controller answers with 404 anyway.
        }

        return $params;
    }

    private function isSystemType(int $id): bool
    {
        try {
            return (int)$this->mapper->findById($id)['mainData']->getIsSystem() === 1;
        } catch (DoesNotExistException) {
            return false;
        }
    }

    private function systemTypeMessage(): string
    {
        return $this->l->t('System transaction types cannot be edited or deleted.');
    }
}