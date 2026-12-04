import { generateFilePath } from '@nextcloud/router'
// Single source of truth for the allowed keys; the backend reads the same file (DeviceTypeIconCatalog).
// Requires "resolveJsonModule": true in tsconfig.json.
import manifest from '../../img/device-types/icons.json'

export interface DeviceTypeIcon {
    key: string
    label: string
    category?: string
}

export const deviceTypeIcons: DeviceTypeIcon[] = manifest.icons

const knownKeys = new Set(deviceTypeIcons.map((icon) => icon.key))

export function isDeviceTypeIconKey(key: string | null | undefined): key is string {
    return !!key && knownKeys.has(key)
}

/** URL of the bundled SVG for a standard icon, e.g. /apps/sfxonitam/img/device-types/laptop.svg */
export function deviceTypeIconUrl(key: string): string {
    return generateFilePath('sfxonitam', 'img', `device-types/${key}.svg`)
}
