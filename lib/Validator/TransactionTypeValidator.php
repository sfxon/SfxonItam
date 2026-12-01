<?php declare(strict_types=1);

namespace OCA\SfxonItam\Validator;

use OCA\SfxonItam\Db\TransactionTypeMapper;
use OCP\IL10N;

class TransactionTypeValidator {
    use TValidatesFields;

    private const NAME_MAX_LENGTH = 300;

    public function __construct(
        private IL10N $l,
        private TransactionTypeMapper $mapper,)
    {
    }

    /**
     * @return array{valid: bool, errors: array<string, string>}
     */
    public function validate(array $data, ?int $excludeId = null): array {
        $errors = [];
        $name = $data['name'] ?? null;

        if ($this->isBlank($name)) {
            $errors['name'] = $this->l->t('The field "%s" is required.', ['name']);
        } elseif (!is_string($name)) {
            $errors['name'] = $this->l->t('The field "%s" must be a string.', ['name']);
        } elseif (mb_strlen(trim($name)) > self::NAME_MAX_LENGTH) {
            $errors['name'] = $this->l->t(
                'The field "%1$s" must not be longer than %2$d characters.',
                ['name', self::NAME_MAX_LENGTH]
            );
        } else {
            $existing = $this->mapper->findByName(trim($name));

            if ($existing !== null && $existing->getId() !== $excludeId) {
                $errors['name'] = $this->l->t('A transaction type with this name already exists.');
            }
        }

        $this->checkOptionalString($errors, 'comment', $data['comment'] ?? null);
        $this->checkOptionalNonNegativeInt($errors, 'sortOrder', $data['sortOrder'] ?? null);

        return [
            'valid' => $errors === [],
            'errors' => $errors,
        ];
    }
}