<script setup lang="ts">
import { computed } from 'vue'
import { generateUrl } from '@nextcloud/router'
import { translate as t } from '@nextcloud/l10n'
import { deleteNumberRange, fetchNumberRanges } from '@/services/NumberRangeService'
import type { NumberRange } from '@/services/NumberRangeService'
import SfxonColumnOrderModal from '@/components/SfxonColumnOrderModal'
import SfxonConfirmDialog from '@/components/SfxonConfirmDialog'
import SfxonFilterBar from '@/components/SfxonFilterBar'
import SfxonListLayout from '@/components/SfxonListLayout'
import SfxonPagination from '@/components/SfxonPagination'
import SfxonTable from '@/components/SfxonTable'
import type { BreadcrumbItem } from '@/components/SfxonItamHeaderBc'
import { createListColumns } from '@/composables/createListColumns'
import { customFieldColumns, customFieldFilters, withCustomFieldValues } from '@/composables/customFieldColumns'
import type { CustomField } from '@/composables/customFieldColumns'
import { registerCustomFieldFilterOptions } from '@/composables/useCustomFieldFilterOptions'
import { useColumnOrder } from '@/composables/useColumnOrder'
import { useEntityList } from '@/composables/useEntityList'
import { useListViewUiState } from '@/composables/useListViewUiState'
import type { CellMounted } from '@/composables/useMediaPreview'
import { usePermissionsByRoute } from '@/composables/usePermissions'

const props = defineProps<{
    entityDefinitions?: Record<string, unknown>
    customFields?: CustomField[]
}>()

const { canWrite, canDelete } = usePermissionsByRoute('number-range')
const VIEW_ID = 'number-range-list'
const numberRangeUrl = (numberRange: Pick<NumberRange, 'id'>) => generateUrl(`/apps/sfxonitam/number-range/detail?numberRangeId=${numberRange.id}`)
const breadcrumbs = computed<BreadcrumbItem[]>(() => [{
    label: t('sfxonitam', 'Number Ranges'),
    link: generateUrl('/apps/sfxonitam/number-range'),
    forceIconText: true,
    disableDrop: true,
}])

const { filterSidebarOpen } = useListViewUiState(VIEW_ID)
const {
    listState,
    items: numberRanges,
    loading,
    error,
    filterValues,
    applyFilters,
    itemToDelete: numberRangeToDelete,
    requestDelete,
    cancelDelete,
    confirmDelete,
    relatedEntityData,
    relatedEntitySearchFns,
    relatedEntityOf,
    detailUrl,
} = useEntityList<NumberRange>({
    fetch: fetchNumberRanges,
    remove: deleteNumberRange,
    // Display values derived from the stored counter.
    mapRow: (row) => withCustomFieldValues({
        ...row,
        nextNumber: (row.prefix ?? '') + String(row.nextValue ?? 0).padStart(row.digits ?? 1, '0'),
        defaultLabel: row.isDefault ? t('sfxonitam', 'Default') : '',
    }, props.customFields ?? []),
    errorMessage: t('sfxonitam', 'Error on loading number ranges.'),
})

const deleteMessage = computed(() => t('sfxonitam', 'Delete entry „{name}"?', {
    name: numberRangeToDelete.value?.name ?? '',
}))

const noopCellMounted: CellMounted = () => () => {}
const col = createListColumns({
    relatedEntityOf,
    detailUrl,
    rowUrl: numberRangeUrl,
    cellMounted: noopCellMounted,
})

const staticColumns = [
    col.text('name', t('sfxonitam', 'Name')),
    col.text('prefix', t('sfxonitam', 'Prefix')),
    col.text('digits', t('sfxonitam', 'Digits')),
    col.text('nextNumber', t('sfxonitam', 'Next number'), { sortable: false }),
    col.text('defaultLabel', t('sfxonitam', 'Default'), { sortable: false }),
    col.actions(t('sfxonitam', 'Action')),
]
const columns = computed(() => [
    ...staticColumns,
    ...customFieldColumns(props.customFields ?? [], noopCellMounted, numberRangeUrl),
])
const defaultColumns = ['name', 'prefix', 'nextNumber', 'defaultLabel', '#actions']
const { orderedColumns, showModal: columnOrderModalOpen, onSaved } = useColumnOrder(VIEW_ID, columns, defaultColumns)

registerCustomFieldFilterOptions(props.customFields ?? [], relatedEntityData, relatedEntitySearchFns)
const filterFields = computed(() => [
    col.textFilter('name', t('sfxonitam', 'Name')),
    ...customFieldFilters(props.customFields ?? [], (entity) => entity in relatedEntityData),
])

function addItem() {
    window.location.href = generateUrl('/apps/sfxonitam/number-range/detail')
}

function onEditNumberRange(numberRange: NumberRange) {
    window.location.href = numberRangeUrl(numberRange)
}
</script>

<template>
    <SfxonListLayout
        v-model:filterSidebarOpen="filterSidebarOpen"
        :breadcrumbs="breadcrumbs"
        current-page="numberRanges"
        :add-label="t('sfxonitam', 'Add Number Range')"
        :can-add="canWrite"
        :loading="loading"
        :error="error"
        @add="addItem"
        @edit-columns="columnOrderModalOpen = true"
    >
        <SfxonTable
            :columns="orderedColumns"
            :dataArray="numberRanges"
            :dataArrayKey="'id'"
            :deleteCallback="canDelete ? requestDelete : null"
            :editCallback="onEditNumberRange"
            :editLabel="canWrite ? undefined : t('sfxonitam', 'View')"
            :listState="listState"
            :orderByCallback="listState.sortBy"
            :relatedEntityData="relatedEntityData"
        />

        <SfxonPagination
            v-model:page="listState.page"
            :listState="listState"
        />

        <template #filter>
            <SfxonFilterBar
                v-model:filterSidebarOpen="filterSidebarOpen"
                :filterFields="filterFields"
                :filterValues="filterValues"
                :onFilterBtn="applyFilters"
                :relatedEntityData="relatedEntityData"
                :relatedEntitySearchFns="relatedEntitySearchFns"
            />
        </template>

        <template #dialogs>
            <SfxonConfirmDialog
                :open="!!numberRangeToDelete"
                :title="t('sfxonitam', 'Delete number range')"
                :message="deleteMessage"
                :confirm-label="t('sfxonitam', 'Delete')"
                @confirm="confirmDelete"
                @cancel="cancelDelete"
            />

            <SfxonColumnOrderModal
                :active-columns="orderedColumns"
                :all-columns="columns"
                :default-columns="defaultColumns"
                :list-id="VIEW_ID"
                :show="columnOrderModalOpen"
                @close="columnOrderModalOpen = false"
                @saved="onSaved"
            />
        </template>
    </SfxonListLayout>
</template>
