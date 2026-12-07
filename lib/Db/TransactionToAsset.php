<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\AppFramework\Db\Entity;

/**
 * Reine Mapping-Entität (kein id-/name-Feld, keine Custom Fields).
 * Der zusammengesetzte Primärschlüssel ist (transaction_id, entity_id, entity_name).
 *
 * @method int|null getTransactionId()
 * @method void setTransactionId(int|null $transactionId)
 * @method int|null getEntityId()
 * @method void setEntityId(int|null $entityId)
 * @method string getEntityName()
 * @method void setEntityName(string $entityName)
 */
class TransactionToAsset extends Entity implements \JsonSerializable {
    protected ?int $transactionId = null;
    protected ?int $entityId = null;
    protected ?string $entityName = null;

    public function __construct() {
        // Die geerbte Property "id" bleibt ungenutzt (null) und wird nie persistiert.
        $this->addType('transactionId', 'integer');
        $this->addType('entityId', 'integer');
    }

    /**
     * Field definitions are used to check input and create automatic forms.
     */
    public static function getFieldDefinition() {
        return [
            [
                'dbType' => 'BIGINT',
                'defaultValue' => NULL,
                'filterType' => 'in',
                'foreignEntity' => 'transaction',
                'index' => true,
                'label' => 'Transaction',
                'length' => null,
                'name' => 'transaction_id',
                'propertyName' => 'transactionId',
                'type' => 'foreignKey',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => false,
            ],
            [
                'dbType' => 'BIGINT',
                'defaultValue' => NULL,
                'filterType' => 'in',
                'foreignEntity' => false,
                'index' => true,
                'label' => 'Entity Id',
                'length' => null,
                'name' => 'entity_id',
                'propertyName' => 'entityId',
                'type' => 'integer',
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
                'label' => 'Entity Name',
                'length' => 32,
                'name' => 'entity_name',
                'propertyName' => 'entityName',
                'type' => 'string',
                'requiredOnCreate' => true,
                'requiredOnUpdate' => true,
                'unique' => false,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array {
        return [
            'transactionId' => $this->transactionId,
            'entityId' => $this->entityId,
            'entityName' => $this->entityName,
        ];
    }
}