<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class TransactionDocumentMapper extends EntityMapperAbstract {
    use TSfxonEntityMapper;

    private const TABLE_NAME = 'sfxon_transaction_document';
    private const TABLE_ALIAS = 'td';
    private const DELETE_CHUNK_SIZE = 500;

    private array $allowedEntityIdFields = [
        'transaction_id',
    ];

    private array $allowedSortColumns = [
        'name',
        'documentDate',
        'documentNumberExternal',
        'documentNumberInternal',
    ];

    private const JOIN_FILTERS = [];

    public function __construct(IDBConnection $db) {
        parent::__construct($db, self::TABLE_NAME, TransactionDocument::class);
    }

    /**
     * Deletes the database rows only; Nextcloud files are never touched.
     *
     * @return int Number of deleted rows.
     */
    public function deleteByTransactionId(int $transactionId): int {
        $qb = $this->db->getQueryBuilder();
        $qb->delete($this->getTableName())
            ->where($qb->expr()->eq('transaction_id', $qb->createNamedParameter($transactionId, IQueryBuilder::PARAM_INT)));

        return $qb->executeStatement();
    }

    /**
     * One DELETE per chunk of at most 500 ids. Not atomic on its own. Caller should wrap this in transactions.
     *
     * @param array<int, int|string> $transactionIds
     * @return int Number of deleted rows.
     */
    public function deleteByTransactionIds(array $transactionIds): int {
        $ids = array_values(array_unique(array_map('intval', $transactionIds)));
        $deleted = 0;

        foreach (array_chunk($ids, self::DELETE_CHUNK_SIZE) as $chunk) {
            $qb = $this->db->getQueryBuilder();
            $qb->delete($this->getTableName())
                ->where($qb->expr()->in('transaction_id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)));

            $deleted += $qb->executeStatement();
        }

        return $deleted;
    }
}