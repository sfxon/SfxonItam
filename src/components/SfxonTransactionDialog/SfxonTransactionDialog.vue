<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { translate as t } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import SfxonEditorFormDatePicker from '@/components/SfxonEditorFormDatePicker'
import SfxonEditorFormEntitySelect from '@/components/SfxonEditorFormEntitySelect'
import SfxonEditorFormTextarea from '@/components/SfxonEditorFormTextarea'
import SfxonPurchaseFields from '@/components/SfxonPurchaseFields'
import { useApiErrors } from '@/composables/useApiErrors'
import { parseLocalDateString, toLocalDateString } from '@/services/DateService'
import type { SelectOption } from '@/types/SelectOption'
import {
    createTransaction,
    createTransactionWithPurchase,
    updateTransaction,
} from '@/services/TransactionService'
import type { TransactionItem, TransactionPayload } from '@/services/TransactionService'
import { fetchAllTransactionTypes } from '@/services/TransactionTypeService'
import { emptyPurchaseForm, purchasePayloadFromForm } from '@/utils/purchaseForm'
import { transactionTypeLabel } from '@/utils/transactionTypeLabels'

/**
 * Modes:
 *  - 'first': first transaction of a device. Creates the purchase together with the transaction
 *             (one request, POST /transaction/createForDevice) and assigns it to the device.
 *  - 'add':   additional transaction of an existing purchase.
 *  - 'edit':  changes an existing transaction. The sort order is never sent, the server completes it.
 */
const props = defineProps<{
    open: boolean
    mode: 'first' | 'add' | 'edit'
    deviceId?: number | null
    purchaseId?: number | null
    transaction?: TransactionItem | null
}>()
const emit = defineEmits<{
    (e: 'close'): void
    (e: 'saved', payload: { purchaseId: number | null }): void
}>()

const { fieldErrors, generalError, handleApiError, clearErrors, clearFieldError } = useApiErrors()

const selectedType = ref<SelectOption | null>(null)
const transactionDate = ref<Date | null>(null)
const comment = ref('')
const purchaseForm = reactive(emptyPurchaseForm())
const saving = ref(false)

// All types in the order sortOrder, name. Few rows, so they are filtered locally.
const allTypeOptions = ref<SelectOption[]>([])
const typeOptions = ref<SelectOption[]>([])
let typesLoaded = false

const title = computed(() => {
    if (props.mode === 'first') {
        return t('sfxonitam', 'Add first transaction')
    }

    return props.mode === 'add' ? t('sfxonitam', 'Add transaction') : t('sfxonitam', 'Edit transaction')
})

async function loadTypes(): Promise<void> {
    if (typesLoaded) {
        return
    }

    const types = await fetchAllTransactionTypes()
    types.sort((a, b) => (a.sortOrder - b.sortOrder) || a.name.localeCompare(b.name))
    allTypeOptions.value = types.map((type) => ({ id: type.id, label: transactionTypeLabel(type.name) }))
    typeOptions.value = allTypeOptions.value
    typesLoaded = true
}

async function searchTypes(query: string): Promise<SelectOption[]> {
    const needle = query.trim().toLowerCase()
    typeOptions.value = needle === ''
        ? allTypeOptions.value
        : allTypeOptions.value.filter((option) => option.label.toLowerCase().includes(needle))

    return typeOptions.value
}

function resetForm(): void {
    clearErrors()
    selectedType.value = null
    transactionDate.value = null
    comment.value = ''
    Object.assign(purchaseForm, emptyPurchaseForm())

    const transaction = props.mode === 'edit' ? props.transaction : null

    if (!transaction) {
        return
    }

    selectedType.value = transaction.transactionType
        ? { id: transaction.transactionType.id, label: transactionTypeLabel(transaction.transactionType.name) }
        : null
    transactionDate.value = transaction.transactionDate ? parseLocalDateString(transaction.transactionDate) : null
    comment.value = transaction.comment ?? ''
}

watch(() => props.open, async (open) => {
    if (!open) {
        return
    }

    resetForm()

    try {
        await loadTypes()
    } catch (error) {
        console.error('Could not load transaction types:', error)
        generalError.value = t('sfxonitam', 'Could not load transaction types.')
    }
}, { immediate: true })

async function submit(): Promise<void> {
    clearErrors()
    saving.value = true

    const transactionPart = {
        transactionTypeId: selectedType.value?.id ?? null,
        transactionDate: transactionDate.value ? toLocalDateString(transactionDate.value) : null,
        comment: comment.value,
    }

    try {
        let purchaseId: number | null = props.purchaseId ?? null

        if (props.mode === 'first') {
            const result = await createTransactionWithPurchase({
                deviceId: props.deviceId as number,
                purchase: purchasePayloadFromForm(purchaseForm),
                transaction: transactionPart,
            })
            purchaseId = result.purchase.id
        } else if (props.mode === 'add') {
            await createTransaction({ purchaseId: props.purchaseId as number, ...transactionPart } as TransactionPayload)
        } else {
            const transaction = props.transaction as TransactionItem
            await updateTransaction(transaction.id, { purchaseId: transaction.purchaseId, ...transactionPart } as TransactionPayload)
            purchaseId = transaction.purchaseId
        }

        emit('saved', { purchaseId })
    } catch (error: any) {
        const data = error?.response?.data

        if (data?.status === 'error') {
            handleApiError(data, t('sfxonitam', 'Please correct the highlighted fields.'))

            // Errors that belong to no input field (e.g. the device already has a purchase).
            const deviceError = data.errors && !Array.isArray(data.errors) ? data.errors.deviceId : undefined

            if (typeof deviceError === 'string') {
                generalError.value = deviceError
            }
        } else {
            generalError.value = t('sfxonitam', 'Unknown error while saving.')
        }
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
        @closing="emit('close')"
    >
        <NcNoteCard v-if="generalError" type="error">
            {{ generalError }}
        </NcNoteCard>

        <template v-if="mode === 'first'">
            <h3>{{ t('sfxonitam', 'Purchase') }}</h3>
            <SfxonPurchaseFields
                :form="purchaseForm"
                :field-errors="fieldErrors"
                id-prefix="first-transaction"
                @clear-error="clearFieldError"
            />
            <h3>{{ t('sfxonitam', 'Transaction') }}</h3>
        </template>

        <SfxonEditorFormEntitySelect
            field="transactionTypeId"
            id="transaction-type-select"
            v-model="selectedType"
            :label="t('sfxonitam', 'Type') + ':'"
            :options="typeOptions"
            :searchFn="searchTypes"
            trackBy="id"
            :fieldError="fieldErrors.transactionTypeId"
            @input="clearFieldError('transactionTypeId')"
        />

        <SfxonEditorFormDatePicker
            field="transactionDate"
            id="transaction-date"
            v-model="transactionDate"
            :label="t('sfxonitam', 'Date') + ':'"
            :fieldError="fieldErrors.transactionDate"
            @input="clearFieldError('transactionDate')"
        />

        <SfxonEditorFormTextarea
            field="comment"
            id="transaction-comment"
            v-model="comment"
            :label="t('sfxonitam', 'Comment') + ':'"
            :fieldError="fieldErrors.comment"
            @input="clearFieldError('comment')"
        />

        <template #actions>
            <NcButton variant="tertiary" :disabled="saving" @click="emit('close')">
                {{ t('sfxonitam', 'Cancel') }}
            </NcButton>
            <NcButton variant="primary" :disabled="saving" @click="submit">
                {{ t('sfxonitam', 'Save') }}
            </NcButton>
        </template>
    </NcDialog>
</template>
