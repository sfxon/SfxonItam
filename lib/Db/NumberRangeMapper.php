<?php

declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * List/detail queries (countAll, findAllPaged, findById) come from the shared mapper traits,
 * the same way as in DeviceTypeMapper. Everything below is specific to number ranges.
 */
class NumberRangeMapper extends EntityMapperAbstract
{
    use TSfxonEntityMapper;
    use TSfxonEntityMapperWithNameFilter;

    private const TABLE_NAME = 'sfxon_number_range';
    private const TABLE_ALIAS = 'nr';
    private array $allowedEntityIdFields = [];
    private array $allowedSortColumns = [
        'name',
        'prefix',
        'digits',
        'next_value',
    ];
    private const JOIN_FILTERS = [];

    public function __construct(IDBConnection $db) {
        parent::__construct($db, self::TABLE_NAME, NumberRange::class);
    }

    /** @throws DoesNotExistException */
    public function find(int $id): NumberRange
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from(self::TABLE_NAME)
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));

        return $this->findEntity($qb);
    }

    public function findDefault(): ?NumberRange
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from(self::TABLE_NAME)
            ->where($qb->expr()->eq('is_default', $qb->createNamedParameter(true, IQueryBuilder::PARAM_BOOL)))
            ->setMaxResults(1);

        try {
            return $this->findEntity($qb);
        } catch (DoesNotExistException) {
            return null;
        }
    }

    /** Prefixes are stored in upper case, so a plain comparison is case-insensitive. */
    public function prefixExists(string $prefix, ?int $excludeId = null): bool
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id')
            ->from(self::TABLE_NAME)
            ->where($qb->expr()->eq('prefix', $qb->createNamedParameter(strtoupper($prefix))))
            ->setMaxResults(1);

        if ($excludeId !== null) {
            $qb->andWhere($qb->expr()->neq('id', $qb->createNamedParameter($excludeId, IQueryBuilder::PARAM_INT)));
        }

        $result = $qb->executeQuery();
        $exists = $result->fetchOne() !== false;
        $result->closeCursor();

        return $exists;
    }

    /**
     * Atomically increments next_value and returns the value that was reserved.
     * Must be called inside a transaction: the UPDATE takes the row lock, parallel
     * transactions wait until commit/rollback.
     */
    public function reserveNextValue(int $id): int
    {
        $qb = $this->db->getQueryBuilder();
        $qb->update(self::TABLE_NAME)
            ->set('next_value', $qb->createFunction($qb->getColumnName('next_value') . ' + 1'))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
            ->executeStatement();

        $select = $this->db->getQueryBuilder();
        $select->select('next_value')
            ->from(self::TABLE_NAME)
            ->where($select->expr()->eq('id', $select->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
        $result = $select->executeQuery();
        $next = (int)$result->fetchOne();
        $result->closeCursor();

        return $next - 1;
    }

    public function clearDefaultExcept(int $id): void
    {
        $qb = $this->db->getQueryBuilder();
        $qb->update(self::TABLE_NAME)
            ->set('is_default', $qb->createNamedParameter(false, IQueryBuilder::PARAM_BOOL))
            ->where($qb->expr()->neq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
    }

    public function findNumberRangeIdForDeviceType(int $deviceTypeId): ?int
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('number_range_id')
            ->from('sfxon_device_type')
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($deviceTypeId, IQueryBuilder::PARAM_INT)));
        $result = $qb->executeQuery();
        $value = $result->fetchOne();
        $result->closeCursor();

        return ($value === false || $value === null) ? null : (int)$value;
    }

    /**
     * Device types that explicitly use this range. For the default range, types without
     * an assignment use it as well; they are returned with "implicit" = true.
     *
     * @return list<array{id: int, name: string, implicit: bool}>
     */
    public function findDeviceTypesUsing(NumberRange $range): array
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id', 'name', 'number_range_id')
            ->from('sfxon_device_type')
            ->where($qb->expr()->eq('number_range_id', $qb->createNamedParameter($range->getId(), IQueryBuilder::PARAM_INT)))
            ->orderBy('name', 'ASC');

        if ($range->getIsDefault()) {
            $qb->orWhere($qb->expr()->isNull('number_range_id'));
        }

        $rows = [];
        $result = $qb->executeQuery();
        while ($row = $result->fetch()) {
            $rows[] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'implicit' => $row['number_range_id'] === null,
            ];
        }
        $result->closeCursor();

        return $rows;
    }

    public function countExplicitDeviceTypes(int $rangeId): int
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select($qb->func()->count('id'))
            ->from('sfxon_device_type')
            ->where($qb->expr()->eq('number_range_id', $qb->createNamedParameter($rangeId, IQueryBuilder::PARAM_INT)));
        $result = $qb->executeQuery();
        $count = (int)$result->fetchOne();
        $result->closeCursor();

        return $count;
    }

    /** Case-insensitive check whether a device already carries this identifier. */
    public function deviceNameExists(string $name, ?int $excludeDeviceId = null): bool
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id')
            ->from('sfxon_device')
            ->where($qb->expr()->eq($qb->func()->lower('name'), $qb->createNamedParameter(mb_strtolower($name))))
            ->setMaxResults(1);

        if ($excludeDeviceId !== null) {
            $qb->andWhere($qb->expr()->neq('id', $qb->createNamedParameter($excludeDeviceId, IQueryBuilder::PARAM_INT)));
        }

        $result = $qb->executeQuery();
        $exists = $result->fetchOne() !== false;
        $result->closeCursor();

        return $exists;
    }

    /** Highest numeric part among existing device identifiers with this prefix (for start value suggestions). */
    public function findHighestIssuedValue(string $prefix): ?int
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('name')
            ->from('sfxon_device')
            ->where($qb->expr()->like(
                $qb->func()->lower('name'),
                $qb->createNamedParameter($this->db->escapeLikeParameter(mb_strtolower($prefix)) . '%')
            ));

        $max = null;
        $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/i';
        $result = $qb->executeQuery();
        while (($name = $result->fetchOne()) !== false) {
            if (preg_match($pattern, (string)$name, $m)) {
                $max = max($max ?? 0, (int)$m[1]);
            }
        }
        $result->closeCursor();

        return $max;
    }
}
