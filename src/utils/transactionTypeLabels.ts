import { translate as t } from '@nextcloud/l10n'

/**
 * Display name of a transaction type. The system types have technical keys, which are translated through an
 * explicit map of string literals (so that the l10n extraction finds them). Everything else is shown as it is.
 */
export function transactionTypeLabel(name: string): string {
    const labels: Record<string, string> = {
        order: t('sfxonitam', 'Order'),
        delivery: t('sfxonitam', 'Delivery'),
        refund: t('sfxonitam', 'Refund'),
        bonus: t('sfxonitam', 'Bonus'),
        sale: t('sfxonitam', 'Sale'),
        disposal: t('sfxonitam', 'Disposal'),
        repair: t('sfxonitam', 'Repair'),
    }

    return Object.prototype.hasOwnProperty.call(labels, name) ? labels[name] : name
}
