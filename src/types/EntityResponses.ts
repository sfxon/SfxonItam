/** Shapes of the list, show and save responses of the generic entity controllers (AbstractItamController). */

/** relation name => related id => row of the related table */
export type Relations = Record<string, Record<string, Record<string, any>>>

export interface ListParams {
    orderBy?: string
    direction?: 'ASC' | 'DESC'
    page?: number
    limit?: number
    filters?: Record<string, unknown>
}

export interface ListResponse<T> {
    data: { mainData: T[]; relations: Relations }
    total: number
    page: number
    limit: number
}

export interface ShowResponse<T> {
    mainData: T
    relations: Relations
}

export interface SaveResponse {
    status: 'ok' | 'error'
    id?: number
    errors?: Record<string, string> | string[]
}
