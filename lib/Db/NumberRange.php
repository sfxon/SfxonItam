<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCA\SfxonItam\Db\ISortableEntity;
use OCP\AppFramework\Db\Entity;

/**
 * @method string|null getName()
 * @method void setName(string|null $name)
 * @method string|null getPrefix()
 * @method int|null getDigits()
 * @method void setDigits(int|null $digits)
 * @method int|null getStartValue()
 * @method int|null getNextValue()
 * @method void setNextValue(int|null $nextValue)
 * @method bool|null getIsDefault()
 * @method void setIsDefault(bool|null $isDefault)
 */
class NumberRange extends Entity implements \JsonSerializable, ISortableEntity
{
    use TEntityWithCustomFields;

    protected ?string $name = null;
    protected ?string $prefix = null;
    protected ?int $digits = null;
    protected ?int $startValue = null;
    protected ?int $nextValue = null;
    protected ?bool $isDefault = false;

    public function __construct() {
        $this->addType('id', 'integer');
        $this->addType('digits', 'integer');
        $this->addType('startValue', 'integer');
        $this->addType('nextValue', 'integer');
        $this->addType('isDefault', 'boolean');
    }

    /** Prefixes are stored in upper case, so the unique index is case-insensitive. */
    public function setPrefix(?string $prefix): void {
        $this->setter('prefix', [$prefix === null ? null : strtoupper(trim($prefix))]);
    }

    /**
     * As long as no number has been issued, the counter follows the start value.
     * Once numbers have been issued, the NumberRangeService rejects changes of the start value.
     */
    public function setStartValue(?int $startValue): void {
        if (!$this->hasIssuedNumbers()) {
            $this->setter('nextValue', [$startValue]);
        }
        $this->setter('startValue', [$startValue]);
    }

    /**
     * Entity::setter() ignores values that equal the current property value, so the defaults
     * would be missing in the INSERT when the client sends exactly those values.
     * Call this for NEW records only, never for updates.
     */
    public function markDefaultsForInsert(): void {
        foreach (['digits', 'startValue', 'nextValue', 'isDefault'] as $field) {
            $this->markFieldUpdated($field);
        }
    }

    /** True as soon as at least one number has been drawn from this range. */
    public function hasIssuedNumbers(): bool {
        return ($this->nextValue ?? 0) > ($this->startValue ?? 0);
    }

    public function format(int $value): string {
        return ($this->prefix ?? '') . str_pad((string)$value, $this->digits ?? 1, '0', STR_PAD_LEFT);
    }

    /**
     * Field definitions are used to check input and create automatic forms.
     */
    public static function getFieldDefinition() {
        return [
            [
                'dbType' => 'BIGINT',
                'defaultValue' => NULL,
                'filterType' => 'none',
                'foreignEntity' => false,
                'index' => true,
                'label' => 'Identifier',
                'length' => 20,
                'name' => 'id',
                'propertyName' => 'id',
                'type' => 'BIGINT',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => true,
                'unique' => true,
            ],
            [
                'dbType' => 'VARCHAR',
                'defaultValue' => NULL,
                'filterType' => 'like',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Name',
                'length' => 200,
                'name' => 'name',
                'propertyName' => 'name',
                'type' => 'string',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => false,
            ],
            [
                'dbType' => 'VARCHAR',
                'defaultValue' => NULL,
                'filterType' => 'like',
                'foreignEntity' => false,
                'index' => true,
                'label' => 'Prefix',
                'length' => 50,
                'name' => 'prefix',
                'propertyName' => 'prefix',
                'type' => 'string',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => true,
            ],
            [
                'dbType' => 'SMALLINT',
                'defaultValue' => 5,
                'filterType' => 'none',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Digits',
                'length' => null,
                'name' => 'digits',
                'propertyName' => 'digits',
                'type' => 'INT',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => false,
            ],
            [
                'dbType' => 'BIGINT',
                'defaultValue' => 1,
                'filterType' => 'none',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Start value',
                'length' => null,
                'name' => 'start_value',
                'propertyName' => 'startValue',
                'type' => 'BIGINT',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => false,
            ],
            [
                'dbType' => 'BIGINT',
                'defaultValue' => 1,
                'filterType' => 'none',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Next value',
                'length' => null,
                'name' => 'next_value',
                'propertyName' => 'nextValue',
                'type' => 'BIGINT',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
            [
                'dbType' => 'BOOLEAN',
                'defaultValue' => false,
                'filterType' => 'none',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Default',
                'length' => null,
                'name' => 'is_default',
                'propertyName' => 'isDefault',
                'type' => 'boolean',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
        ];
    }

    public static function getSortDefinition(): array {
        return ['table' => 'sfxon_number_range', 'columns' => ['name']];
    }

    /**
     * @param mixed $customFields array<int, array{technicalName?: string}>|null
     * @return array<string, mixed>
     */
    public function jsonSerialize(mixed $customFields = null): array {
        return $this->jsonSerializeFields($customFields) + [
            'hasIssuedNumbers' => $this->hasIssuedNumbers(),
        ];
    }
}
