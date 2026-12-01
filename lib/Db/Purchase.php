<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string|null getPurchaseDate()
 * @method void setPurchaseDate(string|null $purchaseDate)
 * @method string|null getLastDayOfGuarantee()
 * @method void setLastDayOfGuarantee(string|null $lastDayOfGuarantee)
 * @method int|null getMerchantId()
 * @method void setMerchantId(int|null $merchantId)
 * @method string|null getName()
 * @method void setName(string|null $name)
 */
class Purchase extends Entity implements \JsonSerializable, ISortableEntity {
    use TEntityWithCustomFields;

    protected ?string $name = null;
    protected ?string $purchaseDate = null;
    protected ?string $lastDayOfGuarantee = null;
    protected ?int $merchantId = null;

    public function __construct() {
        $this->addType('id', 'integer');
        $this->addType('merchantId', 'integer');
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
                'unique' => false,
            ],
            [
                'dbType' => 'DATE',
                'defaultValue' => NULL,
                'filterType' => 'dateFromTo',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Purchase Date',
                'length' => null,
                'name' => 'purchase_date',
                'propertyName' => 'purchaseDate',
                'type' => 'date',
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
                'label' => 'Last Day Of Guarantee',
                'length' => null,
                'name' => 'last_day_of_guarantee',
                'propertyName' => 'lastDayOfGuarantee',
                'type' => 'date',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => false,
            ],
            [
                'dbType' => 'BIGINT',
                'defaultValue' => NULL,
                'filterType' => 'in',
                'foreignEntity' => 'merchant',
                'index' => true,
                'label' => 'Merchant',
                'length' => null,
                'name' => 'merchant_id',
                'propertyName' => 'merchantId',
                'type' => 'foreignKey',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
        ];
    }

    public static function getSortDefinition(): array {
        return ['table' => 'sfxon_purchase', 'columns' => ['name']];
    }

    /**
     * @param array<int, array{technicalName?: string}>|null $customFields
     * @return array<string, mixed>
     */
    public function jsonSerialize(mixed $customFields = null): array {
        return $this->jsonSerializeFields($customFields);
    }
}