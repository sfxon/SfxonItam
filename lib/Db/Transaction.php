<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int|null getPurchaseId()
 * @method void setPurchaseId(int|null $purchaseId)
 * @method int|null getTransactionTypeId()
 * @method void setTransactionTypeId(int|null $transactionTypeId)
 * @method string|null getTransactionDate()
 * @method void setTransactionDate(string|null $transactionDate)
 * @method int|null getSortOrder()
 * @method void setSortOrder(int|null $sortOrder)
 * @method string|null getComment()
 * @method void setComment(string|null $comment)
 */
class Transaction extends Entity implements \JsonSerializable {
    use TEntityWithCustomFields;

    protected ?int $purchaseId = null;
    protected ?int $transactionTypeId = null;
    protected ?string $transactionDate = null;
    protected ?int $sortOrder = null;
    protected ?string $comment = null;

    public function __construct() {
        $this->addType('id', 'integer');
        $this->addType('purchaseId', 'integer');
        $this->addType('transactionTypeId', 'integer');
        $this->addType('sortOrder', 'integer');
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
                'dbType' => 'BIGINT',
                'defaultValue' => NULL,
                'filterType' => 'in',
                'foreignEntity' => 'purchase',
                'index' => true,
                'label' => 'Purchase',
                'length' => null,
                'name' => 'purchase_id',
                'propertyName' => 'purchaseId',
                'type' => 'foreignKey',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => false,
            ],
            [
                'dbType' => 'BIGINT',
                'defaultValue' => NULL,
                'filterType' => 'in',
                'foreignEntity' => 'transactionType',
                'index' => true,
                'label' => 'Transaction Type',
                'length' => null,
                'name' => 'transaction_type_id',
                'propertyName' => 'transactionTypeId',
                'type' => 'foreignKey',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => false,
            ],
            [
                'dbType' => 'DATE',
                'defaultValue' => NULL,
                'filterType' => 'dateFromTo',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Transaction Date',
                'length' => null,
                'name' => 'transaction_date',
                'propertyName' => 'transactionDate',
                'type' => 'date',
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
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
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
        ];
    }

    /**
     * @param array<int, array{technicalName?: string}>|null $customFields
     * @return array<string, mixed>
     */
    public function jsonSerialize(mixed $customFields = null): array {
        return $this->jsonSerializeFields($customFields);
    }
}