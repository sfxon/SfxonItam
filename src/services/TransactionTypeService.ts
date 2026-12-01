import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import type { ListParams, ListResponse, SaveResponse, ShowResponse } from '@/types/EntityResponses'

export interface TransactionType {
    id: number
    name: string
    comment: string | null
    sortOrder: number
    /** 1 = system type: cannot be edited or deleted. */
    isSystem: number
    customFields?: Record<string, unknown>
}

/** isSystem is deliberately missing: it can never be set through the API. */
export interface TransactionTypePayload {
    name: string
    comment: string
    sortOrder?: number | string | null
    customFields?: Record<string, unknown>
}

export async function fetchTransactionTypes(params: ListParams = {}): Promise<ListResponse<TransactionType>> {
    const response = await axios.get(generateUrl('/apps/sfxonitam/transactionType/list'), { params })

    return response.data
}

/** All types in the order sortOrder, id (the caller adds the name as second criterion). */
export async function fetchAllTransactionTypes(): Promise<TransactionType[]> {
    const response = await fetchTransactionTypes({ orderBy: 'sortOrder', direction: 'ASC', page: 1, limit: 1000 })

    return response.data.mainData
}

export async function fetchTransactionType(id: number): Promise<ShowResponse<TransactionType>> {
    const response = await axios.post(generateUrl(`/apps/sfxonitam/transactionType/${id}`))

    return response.data
}

export async function createTransactionType(payload: TransactionTypePayload): Promise<SaveResponse> {
    const response = await axios.post(generateUrl('/apps/sfxonitam/transactionType/save'), payload)

    return response.data
}

export async function updateTransactionType(id: number, payload: TransactionTypePayload): Promise<SaveResponse> {
    const response = await axios.put(generateUrl(`/apps/sfxonitam/transactionType/${id}`), payload)

    return response.data
}

export async function deleteTransactionType(id: number): Promise<void> {
    await axios.delete(generateUrl(`/apps/sfxonitam/transactionType/${id}`))
}
