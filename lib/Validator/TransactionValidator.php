<?php declare(strict_types=1);

namespace OCA\SfxonItam\Validator;

use OCA\SfxonItam\Db\PurchaseMapper;
use OCA\SfxonItam\Db\TransactionTypeMapper;
use OCP\IL10N;

class TransactionValidator {
    use TValidatesFields;

    public function __construct(
        private IL10N $l,
        private PurchaseMapper $purchaseMapper,
        private TransactionTypeMapper $transactionTypeMapper,)
    {
    }

    /**
     * @return array{valid: bool, errors: array<string, string>}
     */
    public function validate(array $data, ?int $excludeId = null): array {
        $errors = [];

        $this->checkReference(
            $errors,
            'purchaseId',
            $data['purchaseId'] ?? null,
            $this->purchaseMapper,
            $this->l->t('The selected purchase does not exist.'),
            true
        );

        $this->checkReference(
            $errors,
            'transactionTypeId',
            $data['transactionTypeId'] ?? null,
            $this->transactionTypeMapper,
            $this->l->t('The selected transaction type does not exist.'),
            true
        );

        $this->checkOptionalDate(
            $errors,
            'transactionDate',
            $data['transactionDate'] ?? null,
            $this->l->t('The transaction date must not be in the future.')
        );

        $this->checkOptionalString($errors, 'comment', $data['comment'] ?? null);
        $this->checkOptionalNonNegativeInt($errors, 'sortOrder', $data['sortOrder'] ?? null);

        return [
            'valid' => $errors === [],
            'errors' => $errors,
        ];
    }
}