<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\IDBConnection;

class PurchaseMapper extends EntityMapperAbstract {
    use TSfxonEntityMapper;

    private const TABLE_NAME = 'sfxon_purchase';
    private const TABLE_ALIAS = 'pu';

    private array $allowedEntityIdFields = [
        'merchant_id',
    ];

    private array $allowedSortColumns = [
        'name',
        'purchaseDate',
        'lastDayOfGuarantee',
    ];

    private const JOIN_FILTERS = [];

    public function __construct(IDBConnection $db) {
        parent::__construct($db, self::TABLE_NAME, Purchase::class);
    }

    protected function getRelationSorts(): array {
        return [
            'merchantId' => ['entity' => Merchant::class, 'localKey' => 'merchant_id'],
        ];
    }
}