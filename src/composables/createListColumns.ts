import type { CellMounted } from '@/composables/useMediaPreview'
import { isFilterLocked, isRelationLocked } from '@/composables/usePermissions'

export interface ListColumnContext {
    relatedEntityOf: (key: string) => string | undefined
    detailUrl: (entity: any, idOrRow: any) => string
    rowUrl: (dataRow: any) => string
    cellMounted: CellMounted
}

type Extra = Record<string, unknown>

export function createListColumns(ctx: ListColumnContext) {
    const linked = (extra: Extra = {}) => ({
        sortable: true,
        cellMounted: ctx.cellMounted,
        colLinkCallback: ctx.rowUrl,
        ...extra,
    })

    return {
        text: (key: string, label: string, extra: Extra = {}) => ({ key, label, ...linked(extra) }),
        date: (key: string, label: string) => ({ type: 'date', key, label, ...linked() }),
        relation: (key: string, label: string) => {
            const entity = ctx.relatedEntityOf(key)
            // No read right on the target: the cell shows a lock, there is nothing to sort by.
            const locked = isRelationLocked(key, entity)

            return {
                type: 'relatedEntity',
                relatedEntityName: entity,
                key,
                label,
                locked,
                entityDetailUrlCallback: (idOrRow: any) => ctx.detailUrl(entity, idOrRow),
                ...linked({ sortable: !locked }),
            }
        },
        quantityWithUnit: (key: string, unitKey: string, label: string) => {
            const entity = ctx.relatedEntityOf(unitKey)

            return {
                type: 'quantityWithUnit',
                relatedEntityName: entity,
                key,
                relatedEntityKey: unitKey,
                entityDetailUrlCallback: (idOrRow: any) => ctx.detailUrl(entity, idOrRow),
                label,
                ...linked(),
            }
        },
        media: (type: string, key: string, label: string, cellMounted: CellMounted, extra: Extra = {}) => ({
            type,
            key,
            label,
            cellMounted,
            ...extra,
        }),
        actions: (label: string) => ({
            type: 'actions',
            key: '#actions',
            label,
            sortable: false,
            cellMounted: ctx.cellMounted,
        }),
        textFilter: (key: string, label: string) => ({ key, label, locked: isFilterLocked(key) }),
        relationFilter: (key: string, label: string) => ({
            type: 'relatedEntity',
            relatedEntityName: ctx.relatedEntityOf(key),
            key,
            label,
            locked: isRelationLocked(key, ctx.relatedEntityOf(key)) || isFilterLocked(key),
        }),
        numericRangeFilter: (key: string, labelFrom: string, labelTo: string) => ({
            type: 'numericFromTo',
            key,
            labelFrom,
            labelTo,
            locked: isFilterLocked(key),
        }),
        dateRangeFilter: (key: string, labelFrom: string, labelTo: string) => ({
            type: 'date',
            key,
            labelFrom,
            labelTo,
            locked: isFilterLocked(key),
        }),
    }
}
