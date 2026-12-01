import { translate as t } from '@nextcloud/l10n'

/** 'YYYY-MM-DD' as a date in the locale of the browser. Unparsable values are returned unchanged. */
export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return ''
    }

    const date = new Date(value + 'T00:00:00')

    return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString(undefined, { dateStyle: 'medium' })
}

/**
 * Label of a purchase: its name, otherwise "merchant – purchase date".
 * Falls back to "Purchase #id" if there is nothing to show.
 */
export function purchaseLabel(
    purchase: { id: number; name?: string | null; purchaseDate?: string | null },
    merchantName?: string | null,
): string {
    const name = (purchase.name ?? '').trim()

    if (name !== '') {
        return name
    }

    const fallback = [merchantName ?? '', formatDate(purchase.purchaseDate)]
        .filter((part) => part !== '')
        .join(' – ')

    return fallback !== '' ? fallback : t('sfxonitam', 'Purchase') + ' #' + purchase.id
}
