<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int|null getTransactionId()
 * @method void setTransactionId(int|null $transactionId)
 * @method int|null getDocumentId()
 * @method void setDocumentId(int|null $documentId)
 * @method string|null getName()
 * @method void setName(string|null $name)
 * @method string|null getDocumentDate()
 * @method void setDocumentDate(string|null $documentDate)
 * @method string|null getDocumentNumberExternal()
 * @method void setDocumentNumberExternal(string|null $documentNumberExternal)
 * @method string|null getDocumentNumberInternal()
 * @method void setDocumentNumberInternal(string|null $documentNumberInternal)
 */
class TransactionDocument extends Entity implements \JsonSerializable {
    use TEntityWithCustomFields;

    protected ?int $transactionId = null;
    protected ?int $documentId = null;
    protected ?string $name = null;
    protected ?string $documentDate = null;
    protected ?string $documentNumberExternal = null;
    protected ?string $documentNumberInternal = null;

    public function __construct() {
        $this->addType('id', 'integer');
        $this->addType('transactionId', 'integer');
        $this->addType('documentId', 'integer');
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
                'foreignEntity' => 'file',
                'index' => false,
                'label' => 'File',
                'length' => null,
                'name' => 'document_id',
                'propertyName' => 'documentId',
                'type' => 'foreignKey',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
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
                'label' => 'Document Date',
                'length' => null,
                'name' => 'document_date',
                'propertyName' => 'documentDate',
                'type' => 'date',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
            [
                'dbType' => 'VARCHAR',
                'defaultValue' => NULL,
                'filterType' => 'like',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'External Document Number',
                'length' => 300,
                'name' => 'document_number_external',
                'propertyName' => 'documentNumberExternal',
                'type' => 'string',
                'requiredOnCreate' => false,
                'requiredOnUpdate' => false,
                'unique' => false,
            ],
            [
                'dbType' => 'VARCHAR',
                'defaultValue' => NULL,
                'filterType' => 'like',
                'foreignEntity' => false,
                'index' => false,
                'label' => 'Internal Document Number',
                'length' => 300,
                'name' => 'document_number_internal',
                'propertyName' => 'documentNumberInternal',
                'type' => 'string',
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