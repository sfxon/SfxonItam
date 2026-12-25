<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCA\SfxonItam\Db\ISortableEntity;
use OCP\AppFramework\Db\Entity;

/**
 * @method string|null getName()
 * @method void setName(string|null $name)
 * @method int|null getManufacturerId()
 * @method void setManufacturerId(int|null $manufacturerId)
 * @method int|null getNumberRangeId()
 * @method void setNumberRangeId(int|null $numberRangeId)
 * @method string|null getComment()
 * @method void setComment(string|null $comment)
 * @method int|null getImageFileId()
 * @method void setImageFileId(int|null $imageFileId)
 * @method string|null getIconKey()
 */
class DeviceType extends Entity implements \JsonSerializable, ISortableEntity
{
    use TEntityWithCustomFields;

    protected ?string $name = null;
    protected ?int $manufacturerId = null;
    protected ?int $numberRangeId = null;
    protected ?string $comment = null;
    protected ?int $imageFileId = null;
    protected ?string $iconKey = null;

    public function __construct() {
        $this->addType('id', 'integer');
        $this->addType('imageFileId', 'integer');
        $this->addType('numberRangeId', 'integer');
    }

    /**
     * Only keys of the bundled standard icons (img/device-types/icons.json) are stored.
     * Anything else (including empty strings) is normalized to null.
     */
    public function setIconKey(?string $iconKey): void {
        $this->setter('iconKey', [DeviceTypeIconCatalog::isValidKey($iconKey) ? $iconKey : null]);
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
                'index' => true,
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
                'dbType' => 'BIGINT',
                'defaultValue' => NULL,
                'filterType' => 'in',
                'foreignEntity' => 'manufacturer',
                'index' => true,
                'label' => 'Manufacturer',
                'length' => null,
                'name' => 'manufacturer_id',
                'propertyName' => 'manufacturerId',
                'type' => 'foreignKey',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
            [
                'dbType' => 'BIGINT',
                'defaultValue' => NULL,
                'filterType' => 'in',
                'foreignEntity' => 'numberRange',
                'index' => true,
                'label' => 'Number Range',
                'length' => null,
                'name' => 'number_range_id',
                'propertyName' => 'numberRangeId',
                'type' => 'foreignKey',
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
            [
                'dbType' => 'BIGINT',
                'defaultValue' => NULL,
                'filterType' => 'none',
                'foreignEntity' => 'image_file',
                'index' => false,
                'label' => 'Image File',
                'length' => null,
                'name' => 'image_file_id',
                'propertyName' => 'imageFileId',
                'type' => 'imageFile',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
            [
                'dbType' => 'VARCHAR',
                'defaultValue' => NULL,
                'filterType' => 'none',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Icon',
                'length' => 100,
                'name' => 'icon_key',
                'propertyName' => 'iconKey',
                'type' => 'string',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
        ];
    }

    public static function getSortDefinition(): array {
        return ['table' => 'sfxon_device_type', 'columns' => ['name']];
    }

    /**
     * @param mixed $customFields array<int, array{technicalName?: string}>|null
     * @return array<string, mixed>
     */
    public function jsonSerialize(mixed $customFields = null): array {
        return $this->jsonSerializeFields($customFields);
    }
}