import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

/** Meta data of a Nextcloud file as delivered by FileMetaService. */
export interface FileMeta {
    id: number
    name: string
    mimetype: string
    size: number
    /** Path relative to the user folder, e.g. "/ITAM-Documents/invoice.pdf". */
    path: string
}

/** The server accepts at most this many ids per request (FileController::MAX_META_IDS). */
const MAX_IDS_PER_REQUEST = 200

/**
 * Meta data of a Nextcloud file of the current user.
 * Returns null if the file does not exist or is not accessible (HTTP 404).
 */
export async function fetchFileMeta(fileId: number): Promise<FileMeta | null> {
    try {
        const response = await axios.get(generateUrl(`/apps/sfxonitam/file/${fileId}/meta`))

        return response.data.file
    } catch (error: any) {
        if (error?.response?.status === 404) {
            return null
        }

        throw error
    }
}

/**
 * Meta data of several files with as few requests as possible (one request per 200 files).
 * Ids are de-duplicated. Files that do not exist, are not accessible or could not be loaded are null,
 * so that one failing request does not hide the files of the others.
 */
export async function fetchFileMetas(fileIds: number[]): Promise<Record<number, FileMeta | null>> {
    const uniqueIds = Array.from(new Set(fileIds))
    const chunks: number[][] = []

    for (let i = 0; i < uniqueIds.length; i += MAX_IDS_PER_REQUEST) {
        chunks.push(uniqueIds.slice(i, i + MAX_IDS_PER_REQUEST))
    }

    const parts = await Promise.all(chunks.map(async (ids): Promise<Record<number, FileMeta | null>> => {
        try {
            const response = await axios.get(generateUrl('/apps/sfxonitam/file/metas'), { params: { ids } })

            return response.data.files ?? {}
        } catch (error) {
            console.error('Could not load meta data of files ' + ids.join(', '), error)

            return {}
        }
    }))

    const result: Record<number, FileMeta | null> = Object.assign({}, ...parts)

    for (const id of uniqueIds) {
        result[id] ??= null
    }

    return result
}
