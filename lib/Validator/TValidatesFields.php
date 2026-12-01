<?php declare(strict_types=1);

namespace OCA\SfxonItam\Validator;

use OCA\SfxonItam\Db\EntityMapperAbstract;
use OCP\AppFramework\Db\DoesNotExistException;

/**
 * Field-level checks shared by the validators and services.
 * The using class has to provide a property `private IL10N $l`.
 */
trait TValidatesFields {
    private function isBlank(mixed $value): bool {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    /**
     * 0 is treated like "nothing selected", the same way the controller normalizes foreign keys.
     */
    private function isBlankReference(mixed $value): bool {
        return $this->isBlank($value) || $value === 0 || $value === '0';
    }

    private function toPositiveInt(mixed $value): ?int {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value) && (int)$value > 0) {
            return (int)$value;
        }

        return null;
    }

    /**
     * @return int|null 0 .. 2147483647 (INTEGER column), null for everything else
     */
    private function toNonNegativeInt(mixed $value): ?int {
        if (is_int($value)) {
            $int = $value;
        } elseif (is_string($value) && ctype_digit($value)) {
            $int = (int)$value;
        } else {
            return null;
        }

        return ($int >= 0 && $int <= 2147483647) ? $int : null;
    }

    private function toNullableString(mixed $value): ?string {
        return $this->isBlank($value) ? null : trim((string)$value);
    }

    private function entityExists(EntityMapperAbstract $mapper, int $id): bool {
        try {
            $mapper->findById($id);

            return true;
        } catch (DoesNotExistException) {
            return false;
        }
    }

    /**
     * @param array<string, string> $errors
     */
    private function checkOptionalString(array &$errors, string $field, mixed $value, ?int $maxLength = null): void {
        if ($this->isBlank($value)) {
            return;
        }

        if (!is_string($value)) {
            $errors[$field] = $this->l->t('The field "%s" must be a string.', [$field]);

            return;
        }

        if ($maxLength !== null && mb_strlen(trim($value)) > $maxLength) {
            $errors[$field] = $this->l->t(
                'The field "%1$s" must not be longer than %2$d characters.',
                [$field, $maxLength]
            );
        }
    }

    /**
     * Optional date in the format YYYY-MM-DD.
     *
     * @param array<string, string> $errors
     * @param string|null $futureError Message if the date must not be in the future, null if future dates are allowed.
     * @return \DateTimeImmutable|null The parsed date, or null if blank or invalid (an error is recorded then).
     */
    private function checkOptionalDate(array &$errors, string $field, mixed $value, ?string $futureError = null): ?\DateTimeImmutable {
        if ($this->isBlank($value)) {
            return null;
        }

        // "!" sets the time to 00:00:00, otherwise the current date would count as future.
        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;

        if (!$date || $date->format('Y-m-d') !== $value) {
            $errors[$field] = $this->l->t('The date must be in the format YYYY-MM-DD.');

            return null;
        }

        if ($futureError !== null && $date > new \DateTimeImmutable('today')) {
            $errors[$field] = $futureError;

            return null;
        }

        return $date;
    }

    /**
     * @param array<string, string> $errors
     */
    private function checkOptionalNonNegativeInt(array &$errors, string $field, mixed $value): void {
        if ($this->isBlank($value)) {
            return;
        }

        if ($this->toNonNegativeInt($value) === null) {
            $errors[$field] = $this->l->t('The field "%s" must be a non-negative integer.', [$field]);
        }
    }

    /**
     * Foreign key that has to point to an existing row.
     *
     * @param array<string, string> $errors
     */
    private function checkReference(
        array &$errors,
        string $field,
        mixed $value,
        EntityMapperAbstract $mapper,
        string $notFoundMessage,
        bool $required,
    ): void {
        if ($this->isBlankReference($value)) {
            if ($required) {
                $errors[$field] = $this->l->t('The field "%s" is required.', [$field]);
            }

            return;
        }

        $id = $this->toPositiveInt($value);

        if ($id === null) {
            $errors[$field] = $this->l->t('The field "%s" must be a valid ID.', [$field]);

            return;
        }

        if (!$this->entityExists($mapper, $id)) {
            $errors[$field] = $notFoundMessage;
        }
    }
}