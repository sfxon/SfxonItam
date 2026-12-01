<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string|null getName()
 * @method void setName(string|null $name)
 * @method string|null getComment()
 * @method void setComment(string|null $comment)
 * @method int|null getSortOrder()
 * @method void setSortOrder(int|null $sortOrder)
 * @method int|null getIsSystem()
 * @method void setIsSystem(int|null $isSystem)
 */
class TransactionType extends Entity implements \JsonSerializable, ISortableEntity {
    use TEntityWithCustomFields;

    protected ?string $name = null;
    protected ?string $comment = null;
    protected ?int $sortOrder = null;
    protected ?int $isSystem = null;

    public function __construct() {
        $this->addType('id', 'integer');
        $this->addType('sortOrder', 'integer');
        $this->addType('isSystem', 'integer');
    }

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
                'type' => 'id',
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
                'length' => 300,
                'name' => 'name',
                'propertyName' => 'name',
                'type' => 'string',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => true,
            ],
            [
                'dbType' => 'TEXT',
                'defaultValue' => NULL,
                'filterType' => 'none',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Comment',
                'length' => null,
                'name' => 'comment',
                'propertyName' => 'comment',
                'type' => 'text',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
            [
                'dbType' => 'INT',
                'defaultValue' => NULL,
                'filterType' => 'none',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Sort order',
                'length' => null,
                'name' => 'sort_order',
                'propertyName' => 'sortOrder',
                'type' => 'integer',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => false,
            ],
            [
                'dbType' => 'SMALLINT',
                'defaultValue' => NULL,
                'filterType' => 'in',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'System type',
                'length' => null,
                'name' => 'is_system',
                'propertyName' => 'isSystem',
                'type' => 'integer',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
        ];
    }

    public static function getSortDefinition(): array {
        return ['table' => 'sfxon_transaction_type', 'columns' => [['column' => 'sort_order', 'text' => false], 'name']];
    }

    /**
     * @param array<int, array{technicalName?: string}>|null $customFields
     * @return array<string, mixed>
     */
    public function jsonSerialize(mixed $customFields = null): array {
        return $this->jsonSerializeFields($customFields);
    }
}