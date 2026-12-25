<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { translate as t, translatePlural as n } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import SfxonPurchaseDocumentDrop from '@/components/SfxonPurchaseDocumentDrop'
import SfxonPurchaseFields from '@/components/SfxonPurchaseFields'
import { useApiErrors } from '@/composables/useApiErrors'
import { createPurchaseWithOrder, fetchDeviceCounts } from '@/services/PurchaseAssignmentService'
import { fetchPurchase, fetchPurchases, updatePurchase } from '@/services/PurchaseService'
import type { Purchase } from '@/services/PurchaseService'
import type { Relations } from '@/types/EntityResponses'
import { formatDate } from '@/utils/display'
import { emptyPurchaseForm, merchantNameOf, purchaseFormFromPurchase, purchasePayloadFromForm } from '@/utils/purchaseForm'
import { provideEditorReadonly } from '@/composables/useEditorReadonly'
import { usePermissions, usePermissionsByRoute } from '@/composables/usePermissions'

/**
 * Manages the purchase of a device in three states:
 *  - edit:   edit the assigned purchase (affects all devices that share it)
 *  - select: pick another purchase or remove the assignment
 *  - create: create a new purchase (with its first transaction "order" and documents) and assign it
 *
 * Without an assigned purchase the dialog starts in "select".
 * Assigning does not persist anything on the device: the parent gets `assign` and sets the purchase id,
 * which is saved together with the device.
 */
type Mode = 'edit' | 'select' | 'create'

interface ListItem {
    id: number
    name: string
    purchaseDate: string | null
    merchantName: string | null
    deviceCount: number | null
}

const props = defineProps<{
    open: boolean
    purchaseId: number | null
}>()
const emit = defineEmits<{
    (e: 'close'): void
    (e: 'saved'): void
    (e: 'assign', purchaseId: number | null): void
}>()

const { fieldErrors, generalError, handleApiError, clearErrors, clearFieldError } = useApiErrors()

// Rights: the assignment is saved with the device (device write), the purchase fields belong to the purchase module,
// a new purchase also creates its first transaction (and documents).
const devicePerms = usePermissionsByRoute('device')
const purchasePerms = usePermissions('purchase')
const transactionPerms = usePermissions('transaction')
const documentPerms = usePermissions('transactionDocument')
const canCreatePurchase = devicePerms.canWrite && purchasePerms.canWrite && transactionPerms.canWrite
// The purchase fields follow the purchase right, not the lock of the surrounding device editor.
provideEditorReadonly(!purchasePerms.canWrite)
const form = reactive(emptyPurchaseForm())
const mode = ref<Mode>('select')
const loading = ref(false)
const saving = ref(false)

// edit
const deviceCount = ref<number | null>(null)
// Saving is only allowed once the form really holds the data of the assigned purchase.
const loaded = ref(false)
// Outdated responses must not overwrite the form (other purchase, or the user switched the mode).
let editCounter = 0

// select
const searchTerm = ref('')
const items = ref<ListItem[]>([])
const listLoading = ref(false)
const chosenId = ref<number | null>(null)

// create
const documentDrop = ref<InstanceType<typeof SfxonPurchaseDocumentDrop> | null>(null)

const title = computed(() => {
    switch (mode.value) {
        case 'edit': return t('sfxonitam', 'Edit purchase')
        case 'create': return t('sfxonitam', 'Create new purchase')
        default: return t('sfxonitam', 'Assign purchase')
    }
})

const saveLabel = computed(() => deviceCount.value === null
    ? t('sfxonitam', 'Save')
    : n('sfxonitam', 'Save for %n device', 'Save for %n devices', deviceCount.value))

function deviceCountLabel(count: number | null): string {
    return count === null ? '' : n('sfxonitam', '%n device', '%n devices', count)
}

function itemSubline(item: ListItem): string {
    return [item.purchaseDate ? formatDate(item.purchaseDate) : null, item.merchantName]
        .filter(Boolean)
        .join(' · ')
}

watch(() => [props.open, props.purchaseId] as const, ([open, purchaseId]) => {
    if (!open) {
        return
    }

    clearErrors()
    searchTerm.value = ''
    chosenId.value = purchaseId

    if (purchaseId !== null) {
        mode.value = 'edit'
        void loadEdit(purchaseId)
    } else {
        openSelect()
    }
}, { immediate: true })

async function loadEdit(purchaseId: number): Promise<void> {
    const requestId = ++editCounter
    loading.value = true
    loaded.value = false
    deviceCount.value = null

    try {
        const [data, counts] = await Promise.all([
            fetchPurchase(purchaseId),
            fetchDeviceCounts([purchaseId]).catch(() => ({} as Record<number, number>)),
        ])

        if (requestId !== editCounter) {
            return
        }

        Object.assign(form, purchaseFormFromPurchase(data.mainData, data.relations))
        deviceCount.value = counts[purchaseId] ?? null
        loaded.value = true
    } catch (error) {
        if (requestId === editCounter) {
            console.error('Error while loading purchase:', error)
            generalError.value = t('sfxonitam', 'Could not load purchase.')
        }
    } finally {
        if (requestId === editCounter) {
            loading.value = false
        }
    }
}

async function save(): Promise<void> {
    if (props.purchaseId === null || !loaded.value) {
        return
    }

    clearErrors()
    saving.value = true

    try {
        const data = await updatePurchase(props.purchaseId, purchasePayloadFromForm(form))

        if (data?.status === 'error') {
            handleApiError(data, t('sfxonitam', 'Please correct the highlighted fields.'))
            return
        }

        emit('saved')
    } catch (error: any) {
        reportSaveError(error)
    } finally {
        saving.value = false
    }
}

function reportSaveError(error: any): void {
    const data = error?.response?.data

    if (data?.status === 'error') {
        handleApiError(data, t('sfxonitam', 'Please correct the highlighted fields.'))
    } else if (!error?.response && error instanceof Error && error.message) {
        // e.g. a failed document upload
        generalError.value = error.message
    } else {
        generalError.value = t('sfxonitam', 'Unknown error while saving.')
    }
}

// ---- select ----

let searchCounter = 0
let searchTimer: ReturnType<typeof setTimeout> | undefined

function toItem(purchase: Purchase, relations: Relations, counts: Record<number, number>): ListItem {
    const id = Number(purchase.id)

    return {
        id,
        name: purchase.name ?? '',
        purchaseDate: purchase.purchaseDate ?? null,
        merchantName: merchantNameOf(relations, purchase.merchantId),
        deviceCount: counts[id] ?? null,
    }
}

async function runSearch(): Promise<void> {
    const requestId = ++searchCounter
    const term = searchTerm.value.trim()
    listLoading.value = true

    try {
        const response = await fetchPurchases({
            orderBy: 'purchaseDate',
            direction: 'DESC',
            page: 1,
            limit: 25,
            filters: term === '' ? undefined : { _search: [term], _searchFields: ['name'] },
        })
        const rows: Array<{ purchase: Purchase; relations: Relations }> = response.data.mainData
            .map((purchase: Purchase) => ({ purchase, relations: response.data.relations }))

        // The assigned purchase always stays visible when nothing is searched for.
        if (term === '' && props.purchaseId !== null && !rows.some((row) => Number(row.purchase.id) === props.purchaseId)) {
            const detail = await fetchPurchase(props.purchaseId)
            rows.unshift({ purchase: detail.mainData, relations: detail.relations })
        }

        const counts = await fetchDeviceCounts(rows.map((row) => Number(row.purchase.id))).catch(() => ({} as Record<number, number>))

        if (requestId !== searchCounter) {
            return
        }

        items.value = rows.map((row) => toItem(row.purchase, row.relations, counts))
        // Remove the message of an earlier failed search.
        if (mode.value === 'select') {
            generalError.value = ''
        }
    } catch (error) {
        if (requestId === searchCounter) {
            console.error('Error while loading purchases:', error)
            generalError.value = t('sfxonitam', 'Could not load purchases.')
        }
    } finally {
        if (requestId === searchCounter) {
            listLoading.value = false
        }
    }
}

watch(searchTerm, () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => { void runSearch() }, 250)
})

onBeforeUnmount(() => clearTimeout(searchTimer))

// A selection that the search has filtered out must not be assigned unseen.
const canAssign = computed(() => chosenId.value !== props.purchaseId
    && items.value.some((item) => item.id === chosenId.value))

function openSelect(): void {
    editCounter++
    loading.value = false
    clearErrors()
    mode.value = 'select'
    chosenId.value = props.purchaseId
    void runSearch()
}

function confirmSelection(): void {
    if (chosenId.value !== null && canAssign.value) {
        emit('assign', chosenId.value)
    }
}

function removeAssignment(): void {
    emit('assign', null)
}

// ---- create ----

function openCreate(): void {
    editCounter++
    clearErrors()
    Object.assign(form, emptyPurchaseForm(), { purchaseDate: new Date() })
    mode.value = 'create'
}

async function createAndAssign(): Promise<void> {
    clearErrors()
    saving.value = true

    try {
        const documents = await documentDrop.value?.collectDocuments() ?? []
        const data = await createPurchaseWithOrder(purchasePayloadFromForm(form), documents)

        if (data?.status === 'error') {
            handleApiError(data, t('sfxonitam', 'Please correct the highlighted fields.'))
            return
        }

        const newId = Number(data?.id)

        if (!Number.isInteger(newId) || newId <= 0) {
            generalError.value = t('sfxonitam', 'Unknown error while saving.')
            return
        }

        emit('assign', newId)
    } catch (error: any) {
        reportSaveError(error)
    } finally {
        saving.value = false
    }
}
</script>

<template>
    <NcDialog
        v-if="open"
        :name="title"
        size="normal"
        :can-close="!saving"
        :no-close="saving"
        @closing="emit('close')"
    >
        <NcNoteCard v-if="generalError" type="error">
            {{ generalError }}
        </NcNoteCard>

        <!-- edit -->
        <template v-if="mode === 'edit'">
            <NcNoteCard type="info">
                {{ t('sfxonitam', 'This purchase may be used by several devices. Your changes apply to all of them.') }}
            </NcNoteCard>

            <NcLoadingIcon v-if="loading" />
            <SfxonPurchaseFields
                v-else-if="loaded"
                :form="form"
                :field-errors="fieldErrors"
                id-prefix="edit-purchase"
                @clear-error="clearFieldError"
            />
        </template>

        <!-- select -->
        <template v-else-if="mode === 'select'">
            <NcTextField
                v-model="searchTerm"
                :label="t('sfxonitam', 'Search by number')"
                :class="$style.search"
            />

            <NcLoadingIcon v-if="listLoading && items.length === 0" />
            <p v-else-if="items.length === 0" :class="$style.muted">
                {{ t('sfxonitam', 'No purchases found.') }}
            </p>

            <ul v-else :class="$style.list">
                <li v-for="item in items" :key="item.id">
                    <button
                        type="button"
                        :class="[$style.item, chosenId === item.id && $style.itemChosen]"
                        @click="chosenId = item.id"
                    >
                        <span :class="$style.itemMain">
                            <strong>{{ item.name || '–' }}</strong>
                            <span :class="$style.muted">{{ itemSubline(item) }}</span>
                        </span>
                        <span :class="[$style.itemMeta, $style.muted]">
                            {{ deviceCountLabel(item.deviceCount) }}<template v-if="item.id === purchaseId"> · {{ t('sfxonitam', 'current') }}</template>
                        </span>
                    </button>
                </li>
            </ul>

            <p v-if="purchaseId !== null" :class="[$style.muted, $style.hint]">
                {{ t('sfxonitam', 'Only this device is assigned to another purchase. The previous purchase and its transactions stay as they are.') }}
            </p>
        </template>

        <!-- create -->
        <template v-else>
            <SfxonPurchaseFields
                :form="form"
                :field-errors="fieldErrors"
                id-prefix="create-purchase"
                @clear-error="clearFieldError"
            />

            <template v-if="documentPerms.canWrite">
                <p :class="$style.documentsLabel">{{ t('sfxonitam', 'Documents for the purchase') }}:</p>
                <SfxonPurchaseDocumentDrop ref="documentDrop" />
                <p v-if="fieldErrors.documents" :class="$style.error">{{ fieldErrors.documents }}</p>
            </template>
        </template>

        <template #actions>
            <template v-if="mode === 'edit'">
                <NcButton v-if="devicePerms.canWrite" variant="tertiary" :disabled="saving" :class="$style.leftAction" @click="openSelect">
                    {{ t('sfxonitam', 'Choose another/Create new') }}
                </NcButton>
                <NcButton variant="tertiary" :disabled="saving" @click="emit('close')">
                    {{ t('sfxonitam', 'Cancel') }}
                </NcButton>
                <NcButton v-if="purchasePerms.canWrite" variant="primary" :disabled="saving || !loaded" @click="save">
                    {{ saveLabel }}
                </NcButton>
            </template>

            <template v-else-if="mode === 'select'">
                <NcButton
                    v-if="purchaseId !== null"
                    variant="tertiary"
                    :class="$style.leftAction"
                    @click="removeAssignment"
                >
                    {{ t('sfxonitam', 'Remove assignment for this device') }}
                </NcButton>
                <NcButton v-if="canCreatePurchase" variant="secondary" @click="openCreate">
                    {{ t('sfxonitam', '+ New purchase') }}
                </NcButton>
                <NcButton variant="tertiary" @click="emit('close')">
                    {{ t('sfxonitam', 'Cancel') }}
                </NcButton>
                <NcButton
                    variant="primary"
                    :disabled="!canAssign"
                    @click="confirmSelection"
                >
                    {{ t('sfxonitam', 'Assign') }}
                </NcButton>
            </template>

            <template v-else>
                <NcButton variant="tertiary" :disabled="saving" :class="$style.leftAction" @click="openSelect">
                    {{ t('sfxonitam', 'Back to selection') }}
                </NcButton>
                <NcButton variant="tertiary" :disabled="saving" @click="emit('close')">
                    {{ t('sfxonitam', 'Cancel') }}
                </NcButton>
                <NcButton variant="primary" :disabled="saving" @click="createAndAssign">
                    {{ t('sfxonitam', 'Create and assign') }}
                </NcButton>
            </template>
        </template>
    </NcDialog>
</template>

<style module>
.search {
    margin-bottom: 12px;
}

.list {
    display: flex;
    flex-direction: column;
    gap: 6px;
    max-height: 40vh;
    margin: 0;
    padding: 0;
    overflow-y: auto;
    list-style: none;
}

.item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    width: 100%;
    padding: 8px 12px;
    border: 2px solid transparent;
    border-radius: var(--border-radius-large, 12px);
    background: var(--color-background-hover);
    color: var(--color-main-text);
    text-align: left;
    cursor: pointer;
}

.item:hover {
    background: var(--color-background-dark);
}

.itemChosen {
    border-color: var(--color-primary-element);
}

.itemMain {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.itemMeta {
    flex: none;
    white-space: nowrap;
}

.muted {
    color: var(--color-text-maxcontrast);
}

.hint {
    margin: 12px 0 0;
}

.documentsLabel {
    margin: 12px 0 4px;
}

.error {
    margin: 4px 0 0;
    color: var(--color-error-text, var(--color-error));
}

.leftAction {
    margin-right: auto;
}
</style>