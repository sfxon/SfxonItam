import { parseLocalDateString, toLocalDateString } from '@/services/DateService'
import type { Relations } from '@/types/EntityResponses'
import type { SelectOption } from '@/types/SelectOption'
import type { Purchase, PurchasePayload } from '@/services/PurchaseService'

export interface PurchaseFormState {
    name: string
    merchant: SelectOption | null
    purchaseDate: Date | null
    lastDayOfGuarantee: Date | null
}

export function emptyPurchaseForm(): PurchaseFormState {
    return { name: '', merchant: null, purchaseDate: null, lastDayOfGuarantee: null }
}

export function merchantNameOf(relations: Relations | undefined, merchantId: number | null): string | null {
    if (merchantId === null || !relations) {
        return null
    }

    return relations.merchant?.[merchantId]?.name ?? null
}

export function purchaseFormFromPurchase(purchase: Purchase, relations?: Relations): PurchaseFormState {
    const merchantName = merchantNameOf(relations, purchase.merchantId)

    return {
        name: purchase.name ?? '',
        merchant: purchase.merchantId !== null
            ? { id: purchase.merchantId, label: merchantName ?? '#' + purchase.merchantId }
            : null,
        purchaseDate: purchase.purchaseDate ? parseLocalDateString(purchase.purchaseDate) : null,
        lastDayOfGuarantee: purchase.lastDayOfGuarantee ? parseLocalDateString(purchase.lastDayOfGuarantee) : null,
    }
}

export function purchasePayloadFromForm(form: PurchaseFormState): PurchasePayload {
    return {
        name: form.name.trim(),
        merchantId: form.merchant?.id ?? null,
        purchaseDate: form.purchaseDate ? toLocalDateString(form.purchaseDate) : null,
        lastDayOfGuarantee: form.lastDayOfGuarantee ? toLocalDateString(form.lastDayOfGuarantee) : null,
    }
}
