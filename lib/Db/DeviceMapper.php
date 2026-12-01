<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class DeviceMapper extends EntityMapperAbstract {
    use TSfxonEntityMapper;
    use TSfxonEntityMapperWithNameFilter;

    private const TABLE_NAME = 'sfxon_device';
    private const TABLE_ALIAS = 'd';
    private const COUNT_CHUNK_SIZE = 500;

    private array $allowedEntityIdFields = [
        'device_status_id',
        'device_type_id',
        'itam_user_id',
        'position_id',
        'purchase_id',
        'quantity_unit_id'
    ];

    private array $allowedSortColumns = [
        'assetNumber',
        'name',
        'quantity',
        'serialNumber',
        'serialNumber2',
    ];

    private const JOIN_FILTERS = [
        'locationId' => [
            'table' => 'sfxon_position',
            'alias' => 'p',
            'condition' => 'd.position_id = p.id',
            'column' => 'p.location_id',
            'handler' => 'in',
        ],
        'manufacturerId' => [
            'table' => 'sfxon_device_type',
            'alias' => 'dt',
            'condition' => 'd.device_type_id = dt.id',
            'column' => 'dt.manufacturer_id',
            'handler' => 'in',
        ],
        'merchantId' => [
            'table' => 'sfxon_purchase',
            'alias' => 'puf',
            'condition' => 'd.purchase_id = puf.id',
            'column' => 'puf.merchant_id',
            'handler' => 'in',
        ],
        'purchaseDate' => [
            'table' => 'sfxon_purchase',
            'alias' => 'puf',
            'condition' => 'd.purchase_id = puf.id',
            'column' => 'puf.purchase_date',
            'handler' => 'dateFromTo',
        ],
    ];

    public function __construct(IDBConnection $db) {
        parent::__construct($db, self::TABLE_NAME, Device::class);
    }

    /**
     * Number of devices per purchase. Purchases without devices are not part of the result.
     *
     * @param array<int, int|string> $purchaseIds
     * @return array<int, int> purchase id => number of devices
     */
    public function countByPurchaseIds(array $purchaseIds): array {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $purchaseIds),
            static fn (int $id): bool => $id > 0
        )));
        $counts = [];

        foreach (array_chunk($ids, self::COUNT_CHUNK_SIZE) as $chunk) {
            $qb = $this->db->getQueryBuilder();
            $qb->select('purchase_id')
                ->addSelect($qb->func()->count('*', 'device_count'))
                ->from($this->getTableName())
                ->where($qb->expr()->in('purchase_id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
                ->groupBy('purchase_id');

            $result = $qb->executeQuery();

            while ($row = $result->fetchAssociative()) {
                $counts[(int)$row['purchase_id']] = (int)$row['device_count'];
            }

            $result->closeCursor();
        }

        return $counts;
    }

    protected function getRelationSorts(): array {
        return [
            'deviceStatusId' => ['entity' => DeviceStatus::class, 'localKey' => 'device_status_id'],
            'deviceTypeId' => ['entity' => DeviceType::class, 'localKey' => 'device_type_id'],
            'itamUserId' => ['entity' => ItamUser::class, 'localKey' => 'itam_user_id'],
            'positionId' => ['entity' => Position::class, 'localKey' => 'position_id'],
            'purchaseId' => ['entity' => Purchase::class, 'localKey' => 'purchase_id'],
        ];
    }
}