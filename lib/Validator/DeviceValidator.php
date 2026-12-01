<?php declare(strict_types=1);

namespace OCA\SfxonItam\Validator;

use OCA\SfxonItam\Db\Device;
use OCA\SfxonItam\Db\DeviceMapper;
use OCA\SfxonItam\Db\PurchaseMapper;
use OCP\IL10N;

class DeviceValidator {
    use TValidatesFields;

    private const NAME_MIN_LENGTH = 3;

    public function __construct(
        private DeviceMapper $mapper,
        private PurchaseMapper $purchaseMapper,
        private IL10N $l,
    )
    {
    }

    public function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];
        $isCreate = $excludeId === null;

	// Generic validations for a couple of defined fields.
        foreach (Device::getFieldDefinition() as $def) {
            $prop = $def['propertyName'];

            // id is not supplied by the client.
            if ($prop === 'id') {
                continue;
            }

            $value = $data[$prop] ?? null;
            $isEmpty = $value === null || (is_string($value) && trim($value) === '');
            $required = $isCreate ? $def['requiredOnCreate'] : $def['requiredOnUpdate'];

            if ($isEmpty) {
                if ($required) {
                    $errors[$prop] = $this->l->t('The field "%s" is required.', [$prop]);
                }
                continue;
            }

            switch ($def['type']) {
                case 'VARCHAR':
                    $maxLength = (int)$def['length'];
                    if (!is_string($value)) {
                        $errors[$prop] = $this->l->t('The field "%s" must be a string.', [$prop]);
                    } elseif (mb_strlen(trim($value)) > $maxLength) {
                        $errors[$prop] = $this->l->t(
                            'The field "%1$s" must not be longer than %2$d characters.',
                            [$prop, $maxLength]
                        );
                    }
                    break;

                case 'TEXT':
                    if (!is_string($value)) {
                        $errors[$prop] = $this->l->t('The field "%s" must be a string.', [$prop]);
                    }
                    break;

                case 'BIGINT':
                    $isValidId = (is_int($value) && $value > 0)
                        || (is_string($value) && ctype_digit($value) && (int)$value > 0);
                    if (!$isValidId) {
                        $errors[$prop] = $this->l->t('The field "%s" must be a valid ID.', [$prop]);
                    }
                    break;

                case 'DECIMAL':
                    [$precision, $scale] = array_map('intval', explode(',', (string)$def['length']));
                    if (!is_numeric($value)) {
                        $errors[$prop] = $this->l->t('The field "%s" must be a number.', [$prop]);
                    } elseif (abs((float)$value) >= 10 ** ($precision - $scale)) {
                        $errors[$prop] = $this->l->t('The value of "%s" is too large.', [$prop]);
                    }
                    break;
            }
        }

        // 2) name: Min-length and uniqueness.
        if (!isset($errors['name'])) {
            $name = trim((string)($data['name'] ?? ''));
            if ($name !== '') {
                if (mb_strlen($name) < self::NAME_MIN_LENGTH) {
                    $errors['name'] = $this->l->t(
                        'The name must be at least %d characters long.',
                        [self::NAME_MIN_LENGTH]
                    );
                } else {
                    $existing = $this->mapper->findByName($name);
                    if ($existing !== null && $existing->getId() !== $excludeId) {
                        $errors['name'] = $this->l->t('A device with this name already exists.');
                    }
                }
            }
        }

        // 3) purchaseId: optional, but must reference an existing purchase.
        $this->checkReference(
            $errors,
            'purchaseId',
            $data['purchaseId'] ?? null,
            $this->purchaseMapper,
            $this->l->t('The selected purchase does not exist.'),
            false
        );

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }
}