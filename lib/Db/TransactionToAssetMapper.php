<?php declare(strict_types=1);

namespace OCA\SfxonItam\Db;

use OCP\AppFramework\Db\Entity;
use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/**
 * Mapper für die reine Mapping-Tabelle sfxon_transaction_to_asset.
 *
 * Bewusst direkt von QBMapper abgeleitet (nicht von EntityMapperAbstract) und ohne
 * TSfxonEntityMapper-Traits, da es weder id noch name noch Filter/Sortierung gibt.
 *
 * @extends QBMapper<TransactionToAsset>
 */
class TransactionToAssetMapper extends QBMapper {
    private const TABLE_NAME = 'sfxon_transaction_to_asset';

    public function __construct(IDBConnection $db) {
        parent::__construct($db, self::TABLE_NAME, TransactionToAsset::class);
    }

    /**
     * @return TransactionToAsset[]
     */
    public function findByTransactionId(int $transactionId): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from(self::TABLE_NAME)
            ->where($qb->expr()->eq('transaction_id', $qb->createNamedParameter($transactionId, $qb::PARAM_INT)));

        return $this->findEntities($qb);
    }

    /**
     * @return TransactionToAsset[]
     */
    public function findByEntity(string $entityName, int $entityId): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from(self::TABLE_NAME)
            ->where($qb->expr()->eq('entity_name', $qb->createNamedParameter($entityName)))
            ->andWhere($qb->expr()->eq('entity_id', $qb->createNamedParameter($entityId, $qb::PARAM_INT)));

        return $this->findEntities($qb);
    }

    /**
     * Der Standard-Insert von QBMapper ruft getLastInsertId() auf, was ohne
     * Auto-Increment-Spalte (v. a. unter PostgreSQL) fehlschlägt. Daher eigener Insert.
     *
     * @param TransactionToAsset $entity
     */
    public function insert(Entity $entity): Entity {
        $qb = $this->db->getQueryBuilder();
        $qb->insert(self::TABLE_NAME);

        foreach (array_keys($entity->getUpdatedFields()) as $property) {
            $getter = 'get' . ucfirst($property);
            $qb->setValue(
                $entity->propertyToColumn($property),
                $qb->createNamedParameter($entity->$getter(), $this->getParameterTypeForProperty($entity, $property))
            );
        }

        $qb->executeStatement();
        $entity->resetUpdatedFields();

        return $entity;
    }

    /**
     * Ein Update ergibt bei reinen Mapping-Zeilen keinen Sinn (alle Spalten sind Teil des Schlüssels).
     * Stattdessen löschen und neu anlegen.
     */
    public function update(Entity $entity): Entity {
        throw new \LogicException('Mapping rows cannot be updated, delete and insert instead.');
    }

    /**
     * Löscht über den zusammengesetzten Schlüssel (QBMapper::delete würde die fehlende id verwenden).
     *
     * @param TransactionToAsset $entity
     */
    public function delete(Entity $entity): Entity {
        $qb = $this->db->getQueryBuilder();
        $qb->delete(self::TABLE_NAME)
            ->where($qb->expr()->eq('transaction_id', $qb->createNamedParameter($entity->getTransactionId(), $qb::PARAM_INT)))
            ->andWhere($qb->expr()->eq('entity_id', $qb->createNamedParameter($entity->getEntityId(), $qb::PARAM_INT)))
            ->andWhere($qb->expr()->eq('entity_name', $qb->createNamedParameter($entity->getEntityName())));
        $qb->executeStatement();

        return $entity;
    }

    public function deleteByTransactionId(int $transactionId): int {
        $qb = $this->db->getQueryBuilder();
        $qb->delete(self::TABLE_NAME)
            ->where($qb->expr()->eq('transaction_id', $qb->createNamedParameter($transactionId, $qb::PARAM_INT)));

        return $qb->executeStatement();
    }

    public function deleteByEntity(string $entityName, int $entityId): int {
        $qb = $this->db->getQueryBuilder();
        $qb->delete(self::TABLE_NAME)
            ->where($qb->expr()->eq('entity_name', $qb->createNamedParameter($entityName)))
            ->andWhere($qb->expr()->eq('entity_id', $qb->createNamedParameter($entityId, $qb::PARAM_INT)));

        return $qb->executeStatement();
    }
}