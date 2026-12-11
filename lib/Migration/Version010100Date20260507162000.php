<?php

declare(strict_types=1);

namespace OCA\SfxonItam\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\DB\Types;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Number ranges (Nummernkreise) for generated device identifiers.
 *
 * - sfxon_number_range: one row per range, prefix is unique and stored in upper case.
 * - sfxon_device_type.number_range_id: NULL means "use the default range".
 * - Seeds one default range so that number generation works out of the box.
 */
class Version010100Date20260507162000 extends SimpleMigrationStep
{
    public function __construct(
        private IDBConnection $db,
    ) {
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('sfxon_number_range')) {
            $table = $schema->createTable('sfxon_number_range');

            $table->addColumn('id', Types::BIGINT, [
                'autoincrement' => true,
                'notnull' => true,
                'length' => 20,
                'unsigned' => true,
            ]);

            $table->addColumn('name', Types::STRING, [
                'notnull' => true,
                'length' => 200,
            ]);

            // Upper case, must not start or end with a digit (checked in NumberRangeService).
            $table->addColumn('prefix', Types::STRING, [
                'notnull' => true,
                'length' => 50,
            ]);

            // Minimum number of digits, padded with leading zeros. Overflow simply adds a digit.
            $table->addColumn('digits', Types::SMALLINT, [
                'notnull' => true,
                'default' => 5,
                'unsigned' => true,
            ]);

            $table->addColumn('start_value', Types::BIGINT, [
                'notnull' => true,
                'default' => 1,
                'unsigned' => true,
            ]);

            // The value that will be issued next.
            $table->addColumn('next_value', Types::BIGINT, [
                'notnull' => true,
                'default' => 1,
                'unsigned' => true,
            ]);

            $table->addColumn('is_default', Types::BOOLEAN, [
                'notnull' => false,
                'default' => false,
            ]);

            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['prefix'], 'sfxon_numrange_prefix');
        }

        if ($schema->hasTable('sfxon_device_type')) {
            $table = $schema->getTable('sfxon_device_type');

            if (!$table->hasColumn('number_range_id')) {
                $table->addColumn('number_range_id', Types::BIGINT, [
                    'notnull' => false,
                    'default' => null,
                    'unsigned' => true,
                ]);
                $table->addIndex(['number_range_id'], 'sfxon_devtype_numrange');
            }
        }

        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id')
            ->from('sfxon_number_range')
            ->where($qb->expr()->eq('is_default', $qb->createNamedParameter(true, IQueryBuilder::PARAM_BOOL)))
            ->setMaxResults(1);
        $result = $qb->executeQuery();
        $exists = $result->fetchOne() !== false;
        $result->closeCursor();

        if ($exists) {
            return;
        }

        // Prefix can still be changed in the UI as long as no number has been issued.
        $insert = $this->db->getQueryBuilder();
        $insert->insert('sfxon_number_range')
            ->values([
                'name' => $insert->createNamedParameter('Standard'),
                'prefix' => $insert->createNamedParameter('ITAM-'),
                'digits' => $insert->createNamedParameter(5, IQueryBuilder::PARAM_INT),
                'start_value' => $insert->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                'next_value' => $insert->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                'is_default' => $insert->createNamedParameter(true, IQueryBuilder::PARAM_BOOL),
            ])
            ->executeStatement();

        $output->info('Created default number range "Standard" (prefix ITAM-).');
    }
}
