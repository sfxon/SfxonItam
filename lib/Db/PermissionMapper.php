<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/**
 * @template-extends QBMapper<Permission>
 */
class PermissionMapper extends QBMapper
{
    public const TABLE_NAME = 'sfxon_permission';

    public function __construct(IDBConnection $db)
    {
        parent::__construct($db, self::TABLE_NAME, Permission::class);
    }

    /** @return Permission[] */
    public function findAll(): array
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')->from($this->getTableName());

        return $this->findEntities($qb);
    }

    /**
     * Replaces the complete rights matrix atomically.
     *
     * @param Permission[] $entries
     */
    public function replaceAll(array $entries): void
    {
        $this->db->beginTransaction();

        try {
            $qb = $this->db->getQueryBuilder();
            $qb->delete($this->getTableName())->executeStatement();

            foreach ($entries as $entry) {
                $this->insert($entry);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
