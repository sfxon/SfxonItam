import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

const BASE = '/apps/sfxonitam/purchase'

export interface PurchaseDocumentInput {
    /** Nextcloud file id of the uploaded document. */
    documentId: number
    name: string
}

/**
 * Number of devices per purchase, keyed by purchase id.
 */
export async function fetchDeviceCounts(purchaseIds: number[]): Promise<Record<number, number>> {
    if (purchaseIds.length === 0) {
        return {}
    }

    const response = await axios.get(generateUrl(`${BASE}/device-counts`), {
        params: { ids: purchaseIds.join(',') },
    })

    return response.data?.counts ?? {}
}

/**
 * Creates a purchase together with its first transaction (type "order") and the given documents.
 * Like the other endpoints this answers with `{ status: 'error', ... }` on validation errors,
 * otherwise with `{ id }` of the new purchase.
 */
export async function createPurchaseWithOrder(
    payload: Record<string, unknown>,
    documents: PurchaseDocumentInput[],
): Promise<any> {
    const response = await axios.post(generateUrl(`${BASE}/with-order`), { ...payload, documents })

    return response.data
}