<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class TransactionMapper extends EntityMapperAbstract {
    use TSfxonEntityMapper;

    private const TABLE_NAME = 'sfxon_transaction';
    private const TABLE_ALIAS = 'tr';

    private array $allowedEntityIdFields = [
        'purchase_id',
        'transaction_type_id',
    ];

    private array $allowedSortColumns = [
        'transactionDate',
    ];

    private const JOIN_FILTERS = [];

    public function __construct(IDBConnection $db) {
        parent::__construct($db, self::TABLE_NAME, Transaction::class);
    }

    /**
     * Finds all transactions of a purchase in chronological order: date ascending (without date last),
     * then sort_order, then id. Documents are not loaded here (see hasMany in TSfxonEntityMapper).
     *
     * @return list<Transaction>
     */
    public function findByPurchaseId(int $purchaseId): array {
        $alias = self::TABLE_ALIAS;

        $qb = $this->db->getQueryBuilder();
        $qb->select($alias . '.*')
            ->from($this->getTableName(), $alias)
            ->where($qb->expr()->eq($alias . '.purchase_id', $qb->createNamedParameter($purchaseId, IQueryBuilder::PARAM_INT)))
            ->orderBy($qb->createFunction('CASE WHEN ' . $alias . '.transaction_date IS NULL THEN 1 ELSE 0 END'), 'ASC')
            ->addOrderBy($alias . '.transaction_date', 'ASC')
            ->addOrderBy($alias . '.sort_order', 'ASC')
            ->addOrderBy($alias . '.id', 'ASC');

        return $this->findEntities($qb);
    }
    
    public function findByPurchaseIdWithRelations(int $purchaseId, array $include): array {
        $transactions = $this->findByPurchaseId($purchaseId);

        return [
            'mainData' => $transactions,
            'relations' => ($transactions === [] || $include === []) ? [] : $this->loadRelations($transactions, $include),
        ];
    }

    /**
     * @return list<int>
     */
    public function findIdsByPurchaseId(int $purchaseId): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id')
            ->from($this->getTableName())
            ->where($qb->expr()->eq('purchase_id', $qb->createNamedParameter($purchaseId, IQueryBuilder::PARAM_INT)))
            ->orderBy('id', 'ASC');

        $result = $qb->executeQuery();
        $ids = [];

        while ($row = $result->fetchAssociative()) {
            $ids[] = (int)$row['id'];
        }

        $result->closeCursor();

        return $ids;
    }

    /**
     * @return int Number of deleted rows.
     */
    public function deleteByPurchaseId(int $purchaseId): int {
        $qb = $this->db->getQueryBuilder();
        $qb->delete($this->getTableName())
            ->where($qb->expr()->eq('purchase_id', $qb->createNamedParameter($purchaseId, IQueryBuilder::PARAM_INT)));

        return $qb->executeStatement();
    }

    protected function getDefaultSortField(): string {
        return 'transaction_date';
    }

    protected function getRelationSorts(): array {
        return [
            'transactionTypeId' => ['entity' => TransactionType::class, 'localKey' => 'transaction_type_id'],
        ];
    }
}