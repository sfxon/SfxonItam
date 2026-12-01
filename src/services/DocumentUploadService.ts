import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

export interface UploadResponse {
    status: 'ok'
    fileId: number
    fileName: string
}

/**
 * Uploads a new document file. The server keeps the extension of the file, cleans the optional file name
 * (without extension) and makes it unique. Returns the new file id and the assigned file name.
 */
export async function uploadDocumentFile(file: File, fileName?: string): Promise<UploadResponse> {
    const formData = new FormData()
    formData.append('file', file)

    if (fileName !== undefined && fileName.trim() !== '') {
        formData.append('fileName', fileName)
    }

    const response = await axios.post(generateUrl('/apps/sfxonitam/transactionDocument/upload'), formData)

    return response.data
}
