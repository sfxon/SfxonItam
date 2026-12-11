<?php

declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\Db\NumberRange;
use OCA\SfxonItam\Db\NumberRangeMapper;
use OCP\AppFramework\Db\Entity;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IDBConnection;
use OCP\IL10N;
use RuntimeException;

/**
 * Rules:
 * - Every generated identifier is PREFIX + digits (zero padded to `digits`, overflow adds a digit).
 * - A prefix must not start or end with a digit. Together with "only digits follow the prefix",
 *   two different prefixes can never produce the same identifier, so an equality check is enough.
 * - Prefixes are unique (case-insensitive, stored upper case).
 * - Prefix, digits and start value are locked once a number has been issued.
 * - Numbers that already exist (e.g. entered manually) are skipped during allocation.
 */
class NumberRangeService extends ItamServiceAbstract
{
    public const PREFIX_PATTERN = '/^[A-Z_-](?:[A-Z0-9_-]*[A-Z_-])?$/';
    public const PREFIX_MAX_LENGTH = 50;
    public const DIGITS_MIN = 1;
    public const DIGITS_MAX = 12;

    public function __construct(
        private NumberRangeMapper $mapper,
        private IDBConnection $db,
        private IL10N $l,
    ) {
    }

    public function createNewEntity(): Entity
    {
        return new NumberRange();
    }

    public function getDataFromRequest($requestArray, $expectedFields)
    {
        return array_intersect_key(
            $requestArray,
            array_flip($expectedFields)
        );
    }

    /**
     * @return array{valid: bool, errors: array<string, string>}
     */
    public function validateData(array $data, ?int $excludeId = null)
    {
        $errors = $this->validate($data, $excludeId);

        return ['valid' => $errors === [], 'errors' => $errors];
    }

    public static function normalizePrefix(string $prefix): string
    {
        return strtoupper(trim($prefix));
    }

    /**
     * Validates the editable fields of a range.
     *
     * @return array<string, string> field => error message (empty when valid)
     */
    public function validate(array $params, ?int $ownId = null): array
    {
        $errors = [];
        $existing = null;

        if ($ownId !== null) {
            try {
                $existing = $this->mapper->find($ownId);
            } catch (DoesNotExistException) {
                $errors['id'] = $this->l->t('Number range not found.');
                return $errors;
            }
        }

        $name = trim((string)($params['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = $this->l->t('The field "name" is required.');
        } else {
            $sameName = $this->mapper->findByName($name);
            if ($sameName !== null && $sameName->getId() !== $ownId) {
                $errors['name'] = $this->l->t('A number range with this name already exists.');
            }
        }

        $prefix = self::normalizePrefix((string)($params['prefix'] ?? ''));
        $prefixError = $this->validatePrefix($prefix, $ownId);
        if ($prefixError !== null) {
            $errors['prefix'] = $prefixError;
        }

        $digits = filter_var($params['digits'] ?? null, FILTER_VALIDATE_INT);
        if ($digits === false || $digits < self::DIGITS_MIN || $digits > self::DIGITS_MAX) {
            $errors['digits'] = $this->l->t('Digits must be between %1$d and %2$d.', [self::DIGITS_MIN, self::DIGITS_MAX]);
        }

        $start = filter_var($params['startValue'] ?? null, FILTER_VALIDATE_INT);
        if ($start === false || $start < 0) {
            $errors['startValue'] = $this->l->t('The start value must be a whole number of 0 or more.');
        }

        // Locked fields once numbers have been issued.
        if ($existing !== null && $existing->hasIssuedNumbers()) {
            if ($prefix !== $existing->getPrefix()) {
                $errors['prefix'] = $this->l->t('The prefix can no longer be changed because numbers have already been issued.');
            }
            if ((int)$digits !== $existing->getDigits()) {
                $errors['digits'] = $this->l->t('The number of digits can no longer be changed because numbers have already been issued.');
            }
            if ((int)$start !== $existing->getStartValue()) {
                $errors['startValue'] = $this->l->t('The start value can no longer be changed because numbers have already been issued.');
            }
        }

        return $errors;
    }

    public function validatePrefix(string $prefix, ?int $ownId = null): ?string
    {
        $prefix = self::normalizePrefix($prefix);

        if ($prefix === '') {
            return $this->l->t('The field "prefix" is required.');
        }
        if (mb_strlen($prefix) > self::PREFIX_MAX_LENGTH) {
            return $this->l->t('The prefix may have at most %d characters.', [self::PREFIX_MAX_LENGTH]);
        }
        if (ctype_digit($prefix[0]) || ctype_digit(substr($prefix, -1))) {
            return $this->l->t('The prefix must not start or end with a digit, otherwise numbers of different ranges could overlap.');
        }
        if (!preg_match(self::PREFIX_PATTERN, $prefix)) {
            return $this->l->t('The prefix may only contain letters A–Z, digits, "-" and "_".');
        }
        if ($this->mapper->prefixExists($prefix, $ownId)) {
            return $this->l->t('This prefix is already used by another number range.');
        }

        return null;
    }

    public function setDefault(int $id): NumberRange
    {
        $this->db->beginTransaction();
        try {
            $range = $this->mapper->find($id);
            $range->setIsDefault(true);
            $range = $this->mapper->update($range);
            $this->mapper->clearDefaultExcept($id);
            $this->db->commit();
            return $range;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Rules that the generic DeleteGuard cannot express. Assigned device types are covered
     * by the DeleteGuard in NumberRangeDefinition.
     */
    public function getDeleteBlocker(int $id): ?string
    {
        $range = $this->mapper->find($id);

        if ($range->getIsDefault()) {
            return $this->l->t('The default number range cannot be deleted. Make another range the default first.');
        }
        if ($range->hasIssuedNumbers()) {
            // Deleting would free the prefix and allow duplicates with existing devices.
            return $this->l->t('Numbers have already been issued from this range, so it cannot be deleted.');
        }

        return null;
    }

    public function resolveRangeForDeviceType(?int $deviceTypeId): NumberRange
    {
        if ($deviceTypeId !== null) {
            $rangeId = $this->mapper->findNumberRangeIdForDeviceType($deviceTypeId);
            if ($rangeId !== null) {
                try {
                    return $this->mapper->find($rangeId);
                } catch (DoesNotExistException) {
                    // Fall through to the default range.
                }
            }
        }

        $default = $this->mapper->findDefault();
        if ($default === null) {
            throw new RuntimeException($this->l->t('No default number range is configured.'));
        }

        return $default;
    }

    /**
     * Next free identifier without reserving it. Only for display in the editor.
     *
     * @return array{number: string, rangeId: int, rangeName: string}
     */
    public function preview(?int $deviceTypeId): array
    {
        $range = $this->resolveRangeForDeviceType($deviceTypeId);
        $value = $range->getNextValue();

        while ($this->mapper->deviceNameExists($range->format($value))) {
            $value++;
        }

        return [
            'number' => $range->format($value),
            'rangeId' => $range->getId(),
            'rangeName' => $range->getName(),
        ];
    }

    /**
     * Draws a number and runs $persist inside the same transaction.
     * If $persist fails or $isSuccess($result) returns false, everything is rolled back,
     * including the counter, so no number is lost.
     *
     * @template T
     * @param callable(string): T $persist
     * @param callable(T): bool $isSuccess
     * @return T
     */
    public function runWithNumber(?int $deviceTypeId, callable $persist, callable $isSuccess): mixed
    {
        $this->db->beginTransaction();

        try {
            $range = $this->resolveRangeForDeviceType($deviceTypeId);

            do {
                $number = $range->format($this->mapper->reserveNextValue($range->getId()));
            } while ($this->mapper->deviceNameExists($number));

            $result = $persist($number);

            if ($isSuccess($result)) {
                $this->db->commit();
            } else {
                $this->db->rollBack();
            }

            return $result;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function isDeviceNameTaken(string $name, ?int $excludeDeviceId = null): bool
    {
        return trim($name) !== '' && $this->mapper->deviceNameExists(trim($name), $excludeDeviceId);
    }

    public function deviceNameTakenMessage(): string
    {
        return $this->l->t('This identifier is already used by another device.');
    }

    /**
     * @return array{range: NumberRange, deviceTypes: list<array{id: int, name: string, implicit: bool}>, nextNumber: string, highestExisting: ?int}
     */
    public function getUsage(int $id): array
    {
        $range = $this->mapper->find($id);

        return [
            'range' => $range,
            'deviceTypes' => $this->mapper->findDeviceTypesUsing($range),
            'nextNumber' => $range->format($range->getNextValue()),
            'highestExisting' => $this->mapper->findHighestIssuedValue($range->getPrefix()),
        ];
    }
}
