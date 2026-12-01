import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import type { ListParams, ListResponse, SaveResponse, ShowResponse } from '@/types/EntityResponses'
import type { TransactionDocumentItem } from '@/services/TransactionService'

export interface TransactionDocument extends TransactionDocumentItem {
    transactionId: number
    customFields?: Record<string, unknown>
}

export interface TransactionDocumentPayload {
    transactionId: number
    documentId: number | null
    name: string
    documentDate: string | null
    documentNumberExternal: string
    documentNumberInternal: string
    customFields?: Record<string, unknown>
}

export async function fetchTransactionDocuments(params: ListParams = {}): Promise<ListResponse<TransactionDocument>> {
    const response = await axios.get(generateUrl('/apps/sfxonitam/transactionDocument/list'), { params })

    return response.data
}

export async function fetchDocumentsForTransaction(transactionId: number): Promise<ListResponse<TransactionDocument>> {
    const response = await axios.get(generateUrl(`/apps/sfxonitam/transactionDocument/forTransaction/${transactionId}`))

    return response.data
}

export async function fetchTransactionDocument(id: number): Promise<ShowResponse<TransactionDocument>> {
    const response = await axios.post(generateUrl(`/apps/sfxonitam/transactionDocument/${id}`))

    return response.data
}

export async function createTransactionDocument(payload: TransactionDocumentPayload): Promise<SaveResponse> {
    const response = await axios.post(generateUrl('/apps/sfxonitam/transactionDocument/save'), payload)

    return response.data
}

export async function updateTransactionDocument(id: number, payload: TransactionDocumentPayload): Promise<SaveResponse> {
    const response = await axios.put(generateUrl(`/apps/sfxonitam/transactionDocument/${id}`), payload)

    return response.data
}

/** Removes the entry only, the Nextcloud file stays untouched. */
export async function deleteTransactionDocument(id: number): Promise<void> {
    await axios.delete(generateUrl(`/apps/sfxonitam/transactionDocument/${id}`))
}
