<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\Attribute\RequiresPermission;
use OCA\SfxonItam\Definition\EntityDefinition;
use OCA\SfxonItam\Definition\EntityRegistry;
use OCP\IUserSession;

/**
 * Which foreign keys may the current user NOT see, because he has no read right on the referenced module?
 *
 * The target of a foreign key property (e.g. "deviceTypeId" => module "deviceType") is what the field definition
 * declares in "foreignEntity". The definitions spell it in two ways: snake_case ("device_type", "quantity_unit" in
 * Device) and the registry key itself ("numberRange" in DeviceType). Both are normalized to the registry key
 * (camelCase), so the result does not depend on the spelling. Nothing is derived from property names.
 * Targets that are no module (foreignEntity "image_file") are never locked.
 *
 * Locked values are not delivered, not filtered, not sorted and never overwritten on save.
 */
class ForeignKeyAccess
{
    /** @var array<string, bool> */
    private array $readable = [];
    /** @var array<string, string[]> */
    private array $lockedByEntity = [];
    /** @var array<string, string>|null */
    private ?array $fieldTargets = null;
    /** @var array<string, string>|null table name => module key */
    private ?array $keyByTable = null;

    public function __construct(
        private EntityRegistry $entityRegistry,
        private PermissionService $permissionService,
        private IUserSession $userSession,
    ) {
    }

    /**
     * Property name of a foreign key => key of the referenced module, for all entities.
     * Handed to the frontend, so that it does not have to guess anything.
     *
     * @return array<string, string>
     */
    public function fieldTargets(): array
    {
        if ($this->fieldTargets !== null) {
            return $this->fieldTargets;
        }

        $targets = [];

        foreach ($this->entityRegistry->all() as $definition) {
            $class = $definition->entityClass;

            if (!method_exists($class, 'getFieldDefinition')) {
                continue;
            }

            foreach ($class::getFieldDefinition() as $field) {
                if (!$this->isForeignKeyField($field)) {
                    continue;
                }

                $property = (string)($field['propertyName'] ?? $field['name']);
                $target = $this->moduleOfForeignEntity($field['foreignEntity'] ?? null);

                if ($target !== null && !isset($targets[$property])) {
                    $targets[$property] = $target;
                }
            }
        }

        return $this->fieldTargets = $targets;
    }

    /**
     * Table name => module key (the table of an entity is the customFieldGroup of its definition).
     *
     * @return array<string, string>
     */
    private function keyByTable(): array
    {
        if ($this->keyByTable === null) {
            $this->keyByTable = [];

            foreach ($this->entityRegistry->all() as $key => $definition) {
                $this->keyByTable[$definition->customFieldGroup] = $key;
            }
        }

        return $this->keyByTable;
    }

    private function moduleOfTable(mixed $table): ?string
    {
        return is_string($table) ? ($this->keyByTable()[$table] ?? null) : null;
    }

    public function isReadable(string $entityKey): bool
    {
        if (!$this->entityRegistry->has($entityKey)) {
            return true;
        }

        return $this->readable[$entityKey] ??= $this->check($entityKey);
    }

    public function targetOf(string $property): ?string
    {
        return $this->fieldTargets()[$property] ?? null;
    }

    /**
     * Registry key of the module a "foreignEntity" declaration refers to, null if it refers to no module.
     * "device_type" and "deviceType" both give "deviceType".
     */
    private function moduleOfForeignEntity(mixed $foreignEntity): ?string
    {
        if (!is_string($foreignEntity) || $foreignEntity === '') {
            return null;
        }

        $key = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $foreignEntity))));

        return $this->entityRegistry->has($key) ? $key : null;
    }

    /** A field is a foreign key if it declares a target entity or is typed as foreignKey. */
    private function isForeignKeyField(array $field): bool
    {
        return !empty($field['foreignEntity']) || ($field['type'] ?? null) === 'foreignKey';
    }

    public function isPropertyLocked(string $property): bool
    {
        $target = $this->targetOf($property);

        return $target !== null && !$this->isReadable($target);
    }

    /**
     * Foreign key properties of an entity whose target the user cannot read.
     *
     * @return string[]
     */
    public function lockedProperties(EntityDefinition $definition): array
    {
        $class = $definition->entityClass;

        if (isset($this->lockedByEntity[$class])) {
            return $this->lockedByEntity[$class];
        }

        $locked = [];

        if (method_exists($class, 'getFieldDefinition')) {
            foreach ($class::getFieldDefinition() as $field) {
                if (!$this->isForeignKeyField($field)) {
                    continue;
                }

                $property = (string)($field['propertyName'] ?? $field['name']);

                if ($this->isPropertyLocked($property)) {
                    $locked[] = $property;
                }
            }
        }

        return $this->lockedByEntity[$class] = $locked;
    }

    /**
     * Field definitions for the editors (entity key => field list): locked foreign keys are marked
     * (locked, lockedEntity) and are no longer required for this user. The server validation does the same.
     *
     * @param array<string, array<int, array<string, mixed>>> $definitionsByEntity
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function applyToFieldDefinitions(array $definitionsByEntity): array
    {
        foreach ($definitionsByEntity as $entityKey => $fields) {
            foreach ($fields as $index => $field) {
                if (!$this->isForeignKeyField($field)) {
                    continue;
                }

                $property = (string)($field['propertyName'] ?? $field['name']);
                $target = $this->targetOf($property);

                if ($target === null || $this->isReadable($target)) {
                    continue;
                }

                $definitionsByEntity[$entityKey][$index]['locked'] = true;
                $definitionsByEntity[$entityKey][$index]['lockedEntity'] = $target;
                $definitionsByEntity[$entityKey][$index]['requiredOnCreate'] = false;
                $definitionsByEntity[$entityKey][$index]['requiredOnUpdate'] = false;
            }
        }

        return $definitionsByEntity;
    }

    /**
     * A filter is locked if it filters by a locked foreign key, or if it works through a join with a table of a module
     * the user cannot read (e.g. the device filter "locationId" runs through the position table: without read right
     * on positions it must not work, even if locations alone are readable).
     *
     * @param array<string, array{table?: string}> $joinFilters JOIN_FILTERS of the mapper
     */
    public function isFilterLocked(string $key, array $joinFilters = []): bool
    {
        if ($this->isPropertyLocked($key)) {
            return true;
        }

        $module = $this->moduleOfTable($joinFilters[$key]['table'] ?? null);

        return $module !== null && !$this->isReadable($module);
    }

    /**
     * Filter keys on locked foreign keys and locked joins are dropped.
     *
     * @param array<string, array{table?: string}> $joinFilters
     */
    public function withoutLockedFilters(?array $filters, array $joinFilters = []): ?array
    {
        if ($filters === null) {
            return null;
        }

        return array_filter(
            $filters,
            fn ($key): bool => !$this->isFilterLocked((string)$key, $joinFilters),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * All filter keys of an entity list that are locked for the user. Handed to the view, which shows a lock
     * for them instead of the filter.
     *
     * @param array<string, array{table?: string}> $joinFilters
     * @param array<int, array<string, mixed>> $customFields
     * @return string[]
     */
    public function lockedFilterKeys(EntityDefinition $definition, array $joinFilters, array $customFields): array
    {
        $keys = $this->lockedProperties($definition);

        foreach (array_keys($joinFilters) as $key) {
            if ($this->isFilterLocked((string)$key, $joinFilters)) {
                $keys[] = (string)$key;
            }
        }

        foreach ($this->lockedCustomFieldNames($customFields) as $name) {
            $keys[] = 'custom.' . $name;
        }

        return array_values(array_unique($keys));
    }

    /**
     * Makes sure that a relation which is shown with a parent in its label (position => "Location / Position") is
     * loaded together with that parent, no matter where the include comes from (default includes, request of the
     * view). Without it the label of such a record has no parent, e.g. the position selected in the device editor.
     * Includes that already define the nested relation stay untouched. Only columns that exist are requested.
     *
     * @param array<string, mixed> $include
     * @return array<string, mixed>
     */
    public function withLabelParents(array $include): array
    {
        foreach ($include as $name => $config) {
            if (!is_string($name) || !$this->entityRegistry->has($name)) {
                continue;
            }

            $config = is_array($config) ? $config : [];

            if (!empty($config['hasMany']) || isset($config['with'][$this->entityRegistry->get($name)->labelParent ?? ''])) {
                continue;
            }

            $definition = $this->entityRegistry->get($name);
            $parent = $definition->labelParent;

            if (!is_string($parent) || $parent === '' || !$this->entityRegistry->has($parent)) {
                continue;
            }

            $parentDefinition = $this->entityRegistry->get($parent);
            $localKey = $this->columnOf($definition, $parent . 'Id');

            if ($localKey === null) {
                continue;
            }

            // The mapper selects id and name when no fields are given. The foreign key to the parent is needed on top.
            $fields = $config['fields'] ?? ['id', 'name'];

            if (!in_array($localKey, $fields, true)) {
                $fields[] = $localKey;
            }

            $config['fields'] = $fields;
            $config['with'][$parent] = [
                'localKey' => $localKey,
                'table' => $parentDefinition->customFieldGroup,
                'fields' => $this->labelColumns($parentDefinition),
            ];
            $include[$name] = $config;
        }

        return $include;
    }

    /** Database column of an entity property, null if the entity has no such field. */
    private function columnOf(EntityDefinition $definition, string $property): ?string
    {
        $class = $definition->entityClass;

        if (!method_exists($class, 'getFieldDefinition')) {
            return null;
        }

        foreach ($class::getFieldDefinition() as $field) {
            if (($field['propertyName'] ?? $field['name']) === $property) {
                return (string)$field['name'];
            }
        }

        return null;
    }

    /**
     * Columns needed to build the label of an entity: id plus its label fields (only those that exist as column).
     *
     * @return string[]
     */
    private function labelColumns(EntityDefinition $definition): array
    {
        $columns = ['id'];

        foreach ((array)$definition->labelFields as $labelField) {
            $column = is_string($labelField)
                ? ($this->columnOf($definition, $labelField) ?? $this->columnNamed($definition, $labelField))
                : null;

            if ($column !== null && !in_array($column, $columns, true)) {
                $columns[] = $column;
            }
        }

        return count($columns) > 1 ? $columns : ['id', 'name'];
    }

    private function columnNamed(EntityDefinition $definition, string $column): ?string
    {
        $class = $definition->entityClass;

        if (!method_exists($class, 'getFieldDefinition')) {
            return null;
        }

        foreach ($class::getFieldDefinition() as $field) {
            if ((string)$field['name'] === $column) {
                return $column;
            }
        }

        return null;
    }

    /**
     * Relations that are not readable are not even loaded. Dependencies follow:
     *  - A relation that is dropped takes everything nested below it ("with") along, e.g. without read right on
     *    positions the location that is only loaded for the position is not loaded either.
     *  - A nested relation that is locked is dropped alone, the relation around it stays (position without location).
     *  - hasMany relations are judged by the module of their table.
     */
    public function withoutLockedIncludes(array $include): array
    {
        $result = [];

        foreach ($include as $name => $config) {
            if (!is_array($config)) {
                if ($this->isReadable((string)$name)) {
                    $result[$name] = $config;
                }
                continue;
            }

            $module = !empty($config['hasMany'])
                ? $this->moduleOfTable($config['table'] ?? null)
                : (string)$name;

            if ($module !== null && !$this->isReadable($module)) {
                continue;
            }

            if (isset($config['with']) && is_array($config['with'])) {
                $config['with'] = array_filter(
                    $config['with'],
                    function ($nested, $nestedName): bool {
                        $nestedModule = $this->moduleOfTable($nested['table'] ?? null) ?? (string)$nestedName;

                        return $this->isReadable($nestedModule);
                    },
                    ARRAY_FILTER_USE_BOTH
                );

                if ($config['with'] === []) {
                    unset($config['with']);
                }
            }

            $result[$name] = $config;
        }

        return $result;
    }

    /** Safety net for the loaded relation data (keyed by relation name). */
    public function withoutLockedRelations(array $relations): array
    {
        return array_filter($relations, fn ($name): bool => $this->isReadable((string)$name), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Technical names of custom fields of type foreignKey whose target entity the user cannot read.
     *
     * @param array<int, array<string, mixed>> $customFields
     * @return string[]
     */
    public function lockedCustomFieldNames(array $customFields): array
    {
        $locked = [];

        foreach ($customFields as $customField) {
            if (($customField['type'] ?? null) !== 'foreignKey') {
                continue;
            }

            $options = $customField['options'] ?? null;
            $options = is_string($options) ? json_decode($options, true) : $options;
            $target = is_array($options) ? ($options['foreignKey']['targetEntity'] ?? null) : null;

            if (is_string($target) && $target !== '' && !$this->isReadable($target)) {
                $locked[] = (string)($customField['technicalName'] ?? '');
            }
        }

        return array_values(array_filter($locked, static fn (string $name): bool => $name !== ''));
    }

    private function check(string $entityKey): bool
    {
        $user = $this->userSession->getUser();

        // Without a user the middleware has already denied the request; nothing to hide here.
        return $user === null || $this->permissionService->can($user, $entityKey, RequiresPermission::READ);
    }
}
