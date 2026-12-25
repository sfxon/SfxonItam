<?php declare(strict_types=1);

namespace OCA\SfxonItam\Attribute;

/**
 * For routes that serve helpers used by several modules (e.g. file meta data for images and documents) and belong to
 * no single module: allowed for everybody who has any right in the app (superadmins; Nextcloud admins as long as the
 * system is not configured; users with at least one read right). What a user may do with the data is decided by the
 * route itself (Nextcloud's own file permissions).
 * Combine with #[NoAdminRequired].
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class RequiresAppAccess
{
}