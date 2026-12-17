<?php declare(strict_types=1);

namespace OCA\SfxonItam\Service;

use OCA\SfxonItam\Definition\EntityRegistry;
use OCP\IL10N;

/**
 * All modules for which rights can be granted (key => label).
 * The key is what controllers put into #[RequiresPermission(module: ...)]; for all entities it is the
 * KEY constant of their definition (e.g. DeviceDefinition::KEY), so new entities show up automatically.
 */
class ModuleCatalog
{
    public function __construct(
        private EntityRegistry $entityRegistry,
        private IL10N $l,
    ) {
    }

    /** @return array<string, string> */
    public function all(): array
    {
        $modules = [];

        foreach ($this->entityRegistry->all() as $key => $definition) {
            // The label of a definition is the (untranslated) singular name, e.g. "Device".
            $modules[$key] = $this->l->t($definition->label);
        }

        // Areas that are not entities of the registry. Their controllers use this key.
        $modules[self::CUSTOM_FIELD] = $this->l->t('Custom Fields');

        return $modules;
    }

    public const CUSTOM_FIELD = 'custom_field';

    /**
     * URL route of every entity => module key. The frontend uses it to find the rights of an entity
     * by the route it already knows, without having to know the keys.
     *
     * @return array<string, string>
     */
    public function routes(): array
    {
        $routes = [];

        foreach ($this->entityRegistry->all() as $key => $definition) {
            $routes[$definition->route] = $key;
        }

        // Custom fields are no registry entity; their pages (fields and field groups) share one module.
        $routes['custom-field'] = self::CUSTOM_FIELD;
        $routes['custom-field-group'] = self::CUSTOM_FIELD;

        return $routes;
    }

    public function has(string $module): bool
    {
        return array_key_exists($module, $this->all());
    }
}
