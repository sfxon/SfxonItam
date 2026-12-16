<?php declare(strict_types=1);

namespace OCA\SfxonItam\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version101000Date20261211000000 extends SimpleMigrationStep
{
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('sfxon_permission')) {
            $table = $schema->createTable('sfxon_permission');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'length' => 20]);
            $table->addColumn('principal_type', Types::STRING, ['notnull' => true, 'length' => 16]);
            $table->addColumn('principal_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('module', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('can_read', Types::BOOLEAN, ['notnull' => false, 'default' => false]);
            $table->addColumn('can_write', Types::BOOLEAN, ['notnull' => false, 'default' => false]);
            $table->addColumn('can_delete', Types::BOOLEAN, ['notnull' => false, 'default' => false]);
            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['principal_type', 'principal_id', 'module'], 'sfxon_perm_principal_mod');
        }

        return $schema;
    }
}
