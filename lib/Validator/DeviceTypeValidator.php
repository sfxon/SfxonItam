<?php declare(strict_types=1);

namespace OCA\SfxonItam\Validator;

use OCA\SfxonItam\Db\DeviceTypeMapper;
use OCA\SfxonItam\Db\NumberRangeMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IL10N;

class DeviceTypeValidator {
    public function __construct(
        private IL10N $l,
        private DeviceTypeMapper $mapper,
        private NumberRangeMapper $numberRangeMapper,)
    {
    }

    public function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        // a) name: at least 1 signs.
        if (empty($data['name'])) {
            $errors['name'] = $this->l->t('The field "name" is required.');
        } elseif (mb_strlen(trim($data['name'])) < 1) {
            $errors['name'] = $this->l->t('The name must be at least 1 character long.');
        } else {
            // b) name: must be unique.
            $existing = $this->mapper->findByName(trim($data['name']));

            if ($existing !== null && $existing->getId() !== $excludeId) {
                $errors['name'] = $this->l->t('A device type with this name already exists.');
            }
        }

        // c) number range: optional (empty = default range), but if given it has to exist.
        $numberRangeId = $data['numberRangeId'] ?? null;

        if ($numberRangeId !== null && $numberRangeId !== '') {
            try {
                $this->numberRangeMapper->find((int)$numberRangeId);
            } catch (DoesNotExistException) {
                $errors['numberRangeId'] = $this->l->t('The selected number range does not exist.');
            }
        }

        return [
            'valid'  => empty($errors),
            'errors' => $errors,
        ];
    }
}