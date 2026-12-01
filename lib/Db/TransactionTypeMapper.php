<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\IDBConnection;

class TransactionTypeMapper extends EntityMapperAbstract {
    use TSfxonEntityMapper;
    use TSfxonEntityMapperWithNameFilter;

    private const TABLE_NAME = 'sfxon_transaction_type';
    private const TABLE_ALIAS = 'tt';

    private array $allowedEntityIdFields = [];

    private array $allowedSortColumns = [
        'sortOrder',
        'name',
    ];

    private const JOIN_FILTERS = [];

    public function __construct(IDBConnection $db) {
        parent::__construct($db, self::TABLE_NAME, TransactionType::class);
    }

    public function findMaxSortOrder(): int {
        $qb = $this->db->getQueryBuilder();
        $qb->select($qb->func()->max('sort_order'))
            ->from($this->getTableName());

        $result = $qb->executeQuery();
        $max = $result->fetchOne();
        $result->closeCursor();

        return $max === false || $max === null ? 0 : (int)$max;
    }
}