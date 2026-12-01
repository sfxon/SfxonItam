import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import type { ListParams, ListResponse, SaveResponse } from '@/types/EntityResponses'
import type { Purchase } from '@/services/PurchaseService'

export interface TransactionDocumentItem {
    id: number
    name: string
    documentDate: string | null
    documentId: number | null
    documentNumberExternal: string | null
    documentNumberInternal: string | null
}

export interface Transaction {
    id: number
    purchaseId: number
    transactionTypeId: number
    transactionDate: string | null
    sortOrder: number
    comment: string | null
    customFields?: Record<string, unknown>
}

export interface TransactionItem extends Transaction {
    transactionType: { id: number; name: string } | null
    documents: TransactionDocumentItem[]
}

/** sortOrder is deliberately missing: the server completes it (type change = sort order of the new type). */
export interface TransactionPayload {
    purchaseId: number
    transactionTypeId: number | string | null
    transactionDate: string | null
    comment: string
    customFields?: Record<string, unknown>
}

export interface CreateWithPurchasePayload {
    deviceId: number
    purchase: {
        name: string | null
        purchaseDate: string | null
        lastDayOfGuarantee: string | null
        merchantId: number | string | null
    }
    transaction: {
        transactionTypeId: number | string | null
        transactionDate: string | null
        comment: string
    }
}

export interface CreateWithPurchaseResponse {
    status: 'ok'
    purchase: Purchase
    transaction: Transaction
    device: Record<string, unknown>
}

export async function fetchTransactions(params: ListParams = {}): Promise<ListResponse<Transaction>> {
    const response = await axios.get(generateUrl('/apps/sfxonitam/transaction/list'), { params })

    return response.data
}

export async function createTransaction(payload: TransactionPayload): Promise<SaveResponse> {
    const response = await axios.post(generateUrl('/apps/sfxonitam/transaction/save'), payload)

    return response.data
}

export async function updateTransaction(id: number, payload: TransactionPayload): Promise<SaveResponse> {
    const response = await axios.put(generateUrl(`/apps/sfxonitam/transaction/${id}`), payload)

    return response.data
}

/** Deletes the transaction together with its documents (database rows only, never the Nextcloud files). */
export async function deleteTransaction(id: number): Promise<void> {
    await axios.delete(generateUrl(`/apps/sfxonitam/transaction/${id}`))
}

/** Creates the first transaction of a device together with its purchase, atomically. */
export async function createTransactionWithPurchase(payload: CreateWithPurchasePayload): Promise<CreateWithPurchaseResponse> {
    const response = await axios.post(generateUrl('/apps/sfxonitam/transaction/createForDevice'), payload)

    return response.data
}
