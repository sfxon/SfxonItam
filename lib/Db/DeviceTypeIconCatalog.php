<?php

declare(strict_types=1);

namespace OCA\SfxonItam\Db;

/**
 * Catalog of the bundled standard icons for device types.
 *
 * Single source of truth is img/device-types/icons.json (also imported by the frontend).
 */
final class DeviceTypeIconCatalog
{
    private const MANIFEST = __DIR__ . '/../../img/device-types/icons.json';

    /** @var list<string>|null */
    private static ?array $keys = null;

    /**
     * @return list<string>
     */
    public static function getKeys(): array
    {
        if (self::$keys !== null) {
            return self::$keys;
        }

        $keys = [];
        $json = is_readable(self::MANIFEST) ? file_get_contents(self::MANIFEST) : false;
        $data = $json !== false ? json_decode($json, true) : null;

        foreach (($data['icons'] ?? []) as $icon) {
            $key = $icon['key'] ?? null;

            if (is_string($key) && preg_match('/^[a-z0-9-]+$/', $key) === 1) {
                $keys[] = $key;
            }
        }

        return self::$keys = $keys;
    }

    public static function isValidKey(?string $key): bool
    {
        return $key !== null && in_array($key, self::getKeys(), true);
    }
}
