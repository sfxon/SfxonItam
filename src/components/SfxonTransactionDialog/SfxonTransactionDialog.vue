<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { translate as t } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import SfxonEditorFormDatePicker from '@/components/SfxonEditorFormDatePicker'
import SfxonEditorFormEntitySelect from '@/components/SfxonEditorFormEntitySelect'
import SfxonEditorFormTextarea from '@/components/SfxonEditorFormTextarea'
import { useApiErrors } from '@/composables/useApiErrors'
import { provideEditorReadonly } from '@/composables/useEditorReadonly'
import { isEntityReadable, usePermissions } from '@/composables/usePermissions'
import { parseLocalDateString, toLocalDateString } from '@/services/DateService'
import type { SelectOption } from '@/types/SelectOption'
import { createTransaction, updateTransaction } from '@/services/TransactionService'
import type { TransactionItem, TransactionPayload } from '@/services/TransactionService'
import { fetchAllTransactionTypes } from '@/services/TransactionTypeService'
import { transactionTypeLabel } from '@/utils/transactionTypeLabels'

/**
 * Modes:
 *  - 'add':  additional transaction of an existing purchase.
 *  - 'edit': changes an existing transaction. The sort order is never sent, the server completes it.
 *
 * The first transaction of a purchase ("order") is created together with the purchase (see SfxonPurchaseDialog).
 */
const props = defineProps<{
    open: boolean
    mode: 'add' | 'edit'
    purchaseId?: number | null
    transaction?: TransactionItem | null
}>()
const emit = defineEmits<{
    (e: 'close'): void
    (e: 'saved'): void
}>()

const { fieldErrors, generalError, handleApiError, clearErrors, clearFieldError } = useApiErrors()

// The fields follow the right on transactions, not the lock of the surrounding device editor (a user may edit
// transactions without being allowed to edit devices, and the other way round).
provideEditorReadonly(!usePermissions('transaction').canWrite)

const selectedType = ref<SelectOption | null>(null)
const transactionDate = ref<Date | null>(null)
const comment = ref('')
const saving = ref(false)

// All types in the order sortOrder, name. Few rows, so they are filtered locally.
const allTypeOptions = ref<SelectOption[]>([])
const typeOptions = ref<SelectOption[]>([])
let typesLoaded = false

const title = computed(() => props.mode === 'add' ? t('sfxonitam', 'Add transaction') : t('sfxonitam', 'Edit transaction'))

async function loadTypes(): Promise<void> {
    // Without read right on transaction types there is nothing to choose from (the select shows a lock).
    if (typesLoaded || !isEntityReadable('transactionType')) {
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
        if (props.mode === 'add') {
            await createTransaction({ purchaseId: props.purchaseId as number, ...transactionPart } as TransactionPayload)
        } else {
            const transaction = props.transaction as TransactionItem
            await updateTransaction(transaction.id, { purchaseId: transaction.purchaseId, ...transactionPart } as TransactionPayload)
        }

        emit('saved')
    } catch (error: any) {
        const data = error?.response?.data

        if (data?.status === 'error') {
            handleApiError(data, t('sfxonitam', 'Please correct the highlighted fields.'))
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
