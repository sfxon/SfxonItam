<?php declare(strict_types=1);

namespace OCA\SfxonItam\Attribute;

/**
 * Declares which permission a route needs. Checked by PermissionMiddleware.
 * Repeatable: if a route touches several modules, every declared permission must be granted (all of them).
 *
 * Must be combined with #[NoAdminRequired]: Nextcloud itself blocks every non-admin on routes without that
 * attribute (this is the "RequiresAdmin" behaviour), before our middleware gets a chance to look at group rights.
 */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class RequiresPermission
{
    public const READ = 'read';
    public const WRITE = 'write';   // create + edit
    public const DELETE = 'delete';

    public function __construct(
        public readonly string $module,
        public readonly string $level = self::READ,
    ) {
    }
}
