<?php declare(strict_types=1);

namespace OCA\SfxonItam\Validator;

use OCA\SfxonItam\Db\MerchantMapper;
use OCP\IL10N;

class PurchaseValidator {
    use TValidatesFields;

    public function __construct(
        private IL10N $l,
        private MerchantMapper $merchantMapper,)
    {
    }

    private const NAME_MAX_LENGTH = 300;

    /**
     * @return array{valid: bool, errors: array<string, string>}
     */
    public function validate(array $data, ?int $excludeId = null): array {
        $errors = [];

        if ($this->isBlank($data['name'] ?? null)) {
            $errors['name'] = $this->l->t('The field "%s" is required.', ['name']);
        } else {
            $this->checkOptionalString($errors, 'name', $data['name'], self::NAME_MAX_LENGTH);
        }

        $purchaseDate = $this->checkOptionalDate(
            $errors,
            'purchaseDate',
            $data['purchaseDate'] ?? null,
            $this->l->t('The purchase date must not be in the future.')
        );

        // The guarantee usually ends in the future, so there is no future check here.
        $lastDayOfGuarantee = $this->checkOptionalDate($errors, 'lastDayOfGuarantee', $data['lastDayOfGuarantee'] ?? null);

        if ($purchaseDate !== null && $lastDayOfGuarantee !== null && $lastDayOfGuarantee < $purchaseDate) {
            $errors['lastDayOfGuarantee'] = $this->l->t('The last day of guarantee must not be before the purchase date.');
        }

        $this->checkReference(
            $errors,
            'merchantId',
            $data['merchantId'] ?? null,
            $this->merchantMapper,
            $this->l->t('The selected merchant does not exist.'),
            false
        );

        return [
            'valid' => $errors === [],
            'errors' => $errors,
        ];
    }
}