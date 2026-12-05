import { translate as t } from '@nextcloud/l10n'

// Schlüssel = entityName aus dem Backend.
// t() muss mit einem Literal aufgerufen werden, damit das translationtool den String findet.
const entityLabels: Record<string, () => string> = {
    sfxon_device: () => t('sfxonitam', 'Device'),
    sfxon_device_status: () => t('sfxonitam', 'Device Status'),
    sfxon_device_type: () => t('sfxonitam', 'Device Type'),
    sfxon_location: () => t('sfxonitam', 'Location'),
    sfxon_manufacturer: () => t('sfxonitam', 'Manufacturer'),
    sfxon_merchant: () => t('sfxonitam', 'Merchant'),
    sfxon_position: () => t('sfxonitam', 'Position'),
    sfxon_purchase: () => t('sfxonitam', 'Purchase'),
    sfxon_transaction: () => t('sfxonitam', 'Purchase Transaction'),
    sfxon_transaction_document: () => t('sfxonitam', 'Purchase Transaction Document'),
    sfxon_transaction_type: () => t('sfxonitam', 'Purchase Transaction Type'),
    sfxon_quantity_unit: () => t('sfxonitam', 'Quantity Unit'),
    sfxon_itam_user: () => t('sfxonitam', 'User'),
}

export function entityLabel(entityName: string, fallback: string): string {
    return entityLabels[entityName]?.() ?? fallback
}