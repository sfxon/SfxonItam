<?php declare(strict_types=1);

namespace OCA\SfxonItam\Attribute;

/**
 * Marks routes that manage the permission system itself (superadmins + rights matrix).
 * Allowed: superadmins; as long as the system is not configured yet, also Nextcloud admins (bootstrap).
 * Combine with #[NoAdminRequired], otherwise Nextcloud blocks non-admin superadmins before our middleware runs.
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class RequiresPermissionManagement
{
}
