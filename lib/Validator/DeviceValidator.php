<?php declare(strict_types=1);

namespace OCA\SfxonItam\Validator;

use OCA\SfxonItam\Db\Device;
use OCA\SfxonItam\Db\DeviceMapper;
use OCA\SfxonItam\Db\DeviceStatusMapper;
use OCA\SfxonItam\Db\DeviceTypeMapper;
use OCA\SfxonItam\Db\ItamUserMapper;
use OCA\SfxonItam\Db\PositionMapper;
use OCA\SfxonItam\Db\PurchaseMapper;
use OCA\SfxonItam\Db\QuantityUnitMapper;
use OCP\IL10N;

class DeviceValidator {
    use TValidatesFields;

    public function __construct(
        private DeviceMapper $mapper,
        private DeviceStatusMapper $deviceStatusMapper,
        private DeviceTypeMapper $deviceTypeMapper,
        private ItamUserMapper $itamUserMapper,
        private PositionMapper $positionMapper,
        private PurchaseMapper $purchaseMapper,
        private QuantityUnitMapper $quantityUnitMapper,
        private IL10N $l,
    )
    {
    }

    public function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];
        $isCreate = $excludeId === null;

        // Optional foreign keys that have to point to an existing row: property => [mapper, message].
        $references = [
            'deviceStatusId' => [$this->deviceStatusMapper, $this->l->t('The selected device status does not exist.')],
            'deviceTypeId' => [$this->deviceTypeMapper, $this->l->t('The selected device type does not exist.')],
            'itamUserId' => [$this->itamUserMapper, $this->l->t('The selected user does not exist.')],
            'positionId' => [$this->positionMapper, $this->l->t('The selected position does not exist.')],
            'purchaseId' => [$this->purchaseMapper, $this->l->t('The selected purchase does not exist.')],
            'quantityUnitId' => [$this->quantityUnitMapper, $this->l->t('The selected quantity unit does not exist.')],
        ];

        // 1) Generic validations for the defined fields (the references are checked in step 3).
        foreach (Device::getFieldDefinition() as $def) {
            $prop = $def['propertyName'];

            // id is not supplied by the client.
            if ($prop === 'id' || isset($references[$prop])) {
                continue;
            }

            $dbType = $def['dbType'] ?? null;
            $value = $data[$prop] ?? null;

            // For foreign keys 0 means "nothing selected" (the controller normalizes it to null).
            $isEmpty = $dbType === 'BIGINT' ? $this->isBlankReference($value) : $this->isBlank($value);
            $required = $isCreate ? $def['requiredOnCreate'] : $def['requiredOnUpdate'];

            if ($isEmpty) {
                if ($required) {
                    $errors[$prop] = $this->l->t('This field is required.');
                }
                continue;
            }

            switch ($dbType) {
                case 'VARCHAR':
                    $maxLength = (int)$def['length'];
                    if (!is_string($value)) {
                        $errors[$prop] = $this->l->t('Must be a text.');
                    } elseif (mb_strlen(trim($value)) > $maxLength) {
                        $errors[$prop] = $this->l->t('The text must not be longer than %d characters.', [$maxLength]);
                    }
                    break;

                case 'TEXT':
                    if (!is_string($value)) {
                        $errors[$prop] = $this->l->t('Must be a text.');
                    }
                    break;

                case 'BIGINT':
                    if ($this->toPositiveInt($value) === null) {
                        $errors[$prop] = $this->l->t('The selection is invalid.');
                    }
                    break;

                case 'DECIMAL':
                    [$precision, $scale] = array_map('intval', explode(',', (string)$def['length']));
                    if (!is_numeric($value)) {
                        $errors[$prop] = $this->l->t('Must be a valid decimal number.');
                    } elseif (abs((float)$value) >= 10 ** ($precision - $scale)) {
                        $errors[$prop] = $this->l->t('The value is too large.');
                    }
                    break;
            }
        }

        // 2) name: uniqueness (any name with at least one character is allowed).
        if (!isset($errors['name'])) {
            $name = trim((string)($data['name'] ?? ''));

            if ($name !== '') {
                $existing = $this->mapper->findByName($name);

                if ($existing !== null && $existing->getId() !== $excludeId) {
                    $errors['name'] = $this->l->t('A device with this name already exists.');
                }
            }
        }

        // 3) Foreign keys: optional, but must reference an existing row.
        foreach ($references as $prop => [$mapper, $notFoundMessage]) {
            $this->checkReference($errors, $prop, $data[$prop] ?? null, $mapper, $notFoundMessage, false);
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }
}