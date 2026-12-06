import { generateFilePath } from '@nextcloud/router'
import { translate as t } from '@nextcloud/l10n'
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

export function deviceTypeIconLabel(icon: DeviceTypeIcon): string {
    const labels: Record<string, string> = {
        'laptop': t('sfxonitam', 'Laptop'),
        'desktop-pc': t('sfxonitam', 'Desktop PC'),
        'workstation': t('sfxonitam', 'Workstation'),
        'tablet': t('sfxonitam', 'Tablet'),
        'smartphone': t('sfxonitam', 'Smartphone'),
        'monitor': t('sfxonitam', 'Monitor'),
        'printer': t('sfxonitam', 'Printer'),
        'keyboard': t('sfxonitam', 'Keyboard'),
        'mouse': t('sfxonitam', 'Mouse'),
        'headset': t('sfxonitam', 'Headset'),
        'server-rack': t('sfxonitam', 'Server'),
        'network-device': t('sfxonitam', 'Network device'),
        'storage': t('sfxonitam', 'Storage'),
        'desk-phone': t('sfxonitam', 'Phone'),
        'other-device': t('sfxonitam', 'Other device'),
    }

    return Object.prototype.hasOwnProperty.call(labels, icon.key) ? labels[icon.key] : icon.label
}

export function deviceTypeIconCategoryLabel(category: string | null | undefined): string {
    if (!category) {
        return ''
    }

    const labels: Record<string, string> = {
        computers: t('sfxonitam', 'Computers'),
        mobile: t('sfxonitam', 'Mobile'),
        peripherals: t('sfxonitam', 'Peripherals'),
        infrastructure: t('sfxonitam', 'Infrastructure'),
        other: t('sfxonitam', 'Other'),
    }

    return Object.prototype.hasOwnProperty.call(labels, category) ? labels[category] : category
}