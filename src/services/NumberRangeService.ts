import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import type { ListFetchParams, ListResponse } from '@/composables/useEntityList'

export interface NumberRange {
    id: number
    name: string
    prefix: string
    digits: number
    startValue: number
    nextValue: number
    isDefault: boolean
    hasIssuedNumbers: boolean
}

export interface NumberRangeUsage {
    range: NumberRange
    deviceTypes: { id: number; name: string; implicit: boolean }[]
    nextNumber: string
    highestExisting: number | null
}

export interface NumberPreview {
    number: string
    rangeId: number
    rangeName: string
}

export interface NumberRangePayload {
    name: string
    prefix: string
    digits: number | string
    startValue: number | string
}

const base = '/apps/sfxonitam/number-range'

/** Same rules as NumberRangeService::validatePrefix() (without the uniqueness check). */
export const PREFIX_PATTERN = /^[A-Z_-](?:[A-Z0-9_-]*[A-Z_-])?$/

export async function fetchUsage(id: number): Promise<NumberRangeUsage> {
    const { data } = await axios.get(generateUrl(`${base}/${id}/usage`))
    return data
}

export async function createNumberRange(payload: NumberRangePayload) {
    const { data } = await axios.post(generateUrl(`${base}/save`), payload)
    return data
}

export async function updateNumberRange(id: number, payload: NumberRangePayload) {
    const { data } = await axios.put(generateUrl(`${base}/${id}`), payload)
    return data
}

export async function makeDefault(id: number) {
    const { data } = await axios.post(generateUrl(`${base}/${id}/default`))
    return data
}

export async function checkPrefix(prefix: string, id?: number): Promise<{ valid: boolean; message: string | null }> {
    const { data } = await axios.get(generateUrl(`${base}/check-prefix`), { params: { prefix, id } })
    return data
}

/** Next free identifier for a device type; null means "use the default range". Reserves nothing. */
export async function previewNumber(deviceTypeId: string | number | null): Promise<NumberPreview | null> {
    const { data } = await axios.get(generateUrl(`${base}/preview`), {
        params: deviceTypeId ? { deviceTypeId } : {},
    })
    return data?.status === 'ok' ? data : null
}

/* List and delete, used by NumberRangeList.vue (same shape as fetchDeviceStatis()/deleteDeviceStatus()). */
export async function fetchNumberRanges(params: ListFetchParams): Promise<ListResponse> {
    const { data } = await axios.get(generateUrl(`${base}/list`), { params })
    return data
}

export async function deleteNumberRange(id: number): Promise<void> {
    await axios.delete(generateUrl(`${base}/${id}`))
}
