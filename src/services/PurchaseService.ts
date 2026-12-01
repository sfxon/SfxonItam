import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import type { ListParams, ListResponse, SaveResponse, ShowResponse } from '@/types/EntityResponses'
import type { TransactionItem } from '@/services/TransactionService'

export interface Purchase {
    id: number
    name: string | null
    purchaseDate: string | null
    lastDayOfGuarantee: string | null
    merchantId: number | null
    customFields?: Record<string, unknown>
}

export interface PurchasePayload {
    name: string
    purchaseDate: string | null
    lastDayOfGuarantee: string | null
    merchantId: number | string | null
    customFields?: Record<string, unknown>
}

export async function fetchPurchases(params: ListParams = {}): Promise<ListResponse<Purchase>> {
    const response = await axios.get(generateUrl('/apps/sfxonitam/purchase/list'), { params })

    return response.data
}

export async function fetchPurchase(id: number): Promise<ShowResponse<Purchase>> {
    const response = await axios.post(generateUrl(`/apps/sfxonitam/purchase/${id}`))

    return response.data
}

export async function createPurchase(payload: PurchasePayload): Promise<SaveResponse> {
    const response = await axios.post(generateUrl('/apps/sfxonitam/purchase/save'), payload)

    return response.data
}

export async function updatePurchase(id: number, payload: PurchasePayload): Promise<SaveResponse> {
    const response = await axios.put(generateUrl(`/apps/sfxonitam/purchase/${id}`), payload)

    return response.data
}

export async function deletePurchase(id: number): Promise<void> {
    await axios.delete(generateUrl(`/apps/sfxonitam/purchase/${id}`))
}

/**
 * Transactions of a purchase in the order of the backend (date, sortOrder, id; without date last),
 * each with its type and its documents.
 */
export async function fetchTransactionsForPurchase(purchaseId: number): Promise<TransactionItem[]> {
    const response = await axios.get(generateUrl(`/apps/sfxonitam/purchase/${purchaseId}/transactions`))

    return response.data.transactions ?? []
}
