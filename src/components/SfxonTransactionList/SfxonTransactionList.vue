<script setup lang="ts">
import { ref, watch } from 'vue'
import { generateUrl } from '@nextcloud/router'
import { translate as t } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import SfxonConfirmDialog from '@/components/SfxonConfirmDialog'
import { fetchFileMetas } from '@/services/FileService'
import type { FileMeta } from '@/services/FileService'
import { deleteTransactionDocument } from '@/services/TransactionDocumentService'
import { deleteTransaction } from '@/services/TransactionService'
import type { TransactionDocumentItem, TransactionItem } from '@/services/TransactionService'
import { formatDate } from '@/utils/display'
import { transactionTypeLabel } from '@/utils/transactionTypeLabels'

/**
 * Transactions of a purchase with their documents, in exactly the order the backend delivers them
 * (date, sort order, id; transactions without date last). The list is never sorted again on the client.
 */
const props = defineProps<{
    transactions: TransactionItem[]
    loading?: boolean
}>()
const emit = defineEmits<{
    (e: 'edit-transaction', transaction: TransactionItem): void
    (e: 'add-document', transaction: TransactionItem): void
    (e: 'edit-document', transaction: TransactionItem, document: TransactionDocumentItem): void
    /** A transaction or a document has been deleted, the list has to be reloaded. */
    (e: 'changed'): void
}>()

// Meta data by file id: undefined = still loading, null = file no longer available.
const fileMetas = ref<Record<number, FileMeta | null>>({})
const errorMessage = ref('')
const transactionToDelete = ref<TransactionItem | null>(null)
const documentToRemove = ref<TransactionDocumentItem | null>(null)

watch(() => props.transactions, async (transactions) => {
    const ids = transactions
        .flatMap((transaction) => transaction.documents.map((document) => document.documentId))
        .filter((id): id is number => id !== null && !(id in fileMetas.value))

    if (ids.length === 0) {
        return
    }

    const metas = await fetchFileMetas(ids)
    fileMetas.value = { ...fileMetas.value, ...metas }
}, { immediate: true })

function fileUrl(fileId: number): string {
    return generateUrl(`/f/${fileId}`)
}

async function confirmDeleteTransaction(): Promise<void> {
    const transaction = transactionToDelete.value
    transactionToDelete.value = null

    if (!transaction) {
        return
    }

    errorMessage.value = ''

    try {
        await deleteTransaction(transaction.id)
        emit('changed')
    } catch (error) {
        console.error('Error while deleting transaction:', error)
        errorMessage.value = t('sfxonitam', 'The transaction could not be deleted.')
    }
}

async function confirmRemoveDocument(): Promise<void> {
    const document = documentToRemove.value
    documentToRemove.value = null

    if (!document) {
        return
    }

    errorMessage.value = ''

    try {
        await deleteTransactionDocument(document.id)
        emit('changed')
    } catch (error) {
        console.error('Error while removing document:', error)
        errorMessage.value = t('sfxonitam', 'The document could not be removed.')
    }
}
</script>

<template>
    <div>
        <NcNoteCard v-if="errorMessage" type="error">
            {{ errorMessage }}
        </NcNoteCard>

        <NcLoadingIcon v-if="loading" />

        <p v-else-if="transactions.length === 0" :class="$style.muted">
            {{ t('sfxonitam', 'There are no transactions yet.') }}
        </p>

        <ul v-else :class="$style.list">
            <li v-for="transaction in transactions" :key="transaction.id" :class="$style.item">
                <div :class="$style.header">
                    <span :class="$style.badge">
                        {{ transaction.transactionType ? transactionTypeLabel(transaction.transactionType.name) : t('sfxonitam', 'Unknown type') }}
                    </span>
                    <span :class="$style.date">
                        {{ transaction.transactionDate ? formatDate(transaction.transactionDate) : t('sfxonitam', 'No date') }}
                    </span>
                    <span :class="$style.headerActions">
                        <NcButton variant="tertiary" @click="emit('edit-transaction', transaction)">
                            {{ t('sfxonitam', 'Edit') }}
                        </NcButton>
                        <NcButton variant="tertiary" @click="transactionToDelete = transaction">
                            {{ t('sfxonitam', 'Delete') }}
                        </NcButton>
                    </span>
                </div>

                <p v-if="transaction.comment" :class="$style.comment">{{ transaction.comment }}</p>

                <ul v-if="transaction.documents.length > 0" :class="$style.documents">
                    <li v-for="document in transaction.documents" :key="document.id" :class="$style.document">
                        <div :class="$style.documentMain">
                            <span :class="$style.documentName">{{ document.name }}</span>
                            <span v-if="document.documentDate" :class="$style.muted">
                                {{ formatDate(document.documentDate) }}
                            </span>
                            <span v-if="document.documentNumberExternal" :class="$style.muted">
                                {{ t('sfxonitam', 'External no.') }} {{ document.documentNumberExternal }}
                            </span>
                            <span v-if="document.documentNumberInternal" :class="$style.muted">
                                {{ t('sfxonitam', 'Internal no.') }} {{ document.documentNumberInternal }}
                            </span>
                            <template v-if="document.documentId !== null">
                                <span v-if="fileMetas[document.documentId] === undefined" :class="$style.muted">…</span>
                                <span v-else-if="fileMetas[document.documentId] === null" :class="$style.muted">
                                    {{ t('sfxonitam', 'File no longer available') }}
                                </span>
                                <a v-else :href="fileUrl(document.documentId)" target="_blank" rel="noopener">
                                    {{ fileMetas[document.documentId]?.name }}
                                </a>
                            </template>
                        </div>
                        <span :class="$style.headerActions">
                            <NcButton variant="tertiary" @click="emit('edit-document', transaction, document)">
                                {{ t('sfxonitam', 'Edit') }}
                            </NcButton>
                            <NcButton variant="tertiary" @click="documentToRemove = document">
                                {{ t('sfxonitam', 'Remove') }}
                            </NcButton>
                        </span>
                    </li>
                </ul>

                <NcButton variant="secondary" @click="emit('add-document', transaction)">
                    {{ t('sfxonitam', 'Add document') }}
                </NcButton>
            </li>
        </ul>

        <SfxonConfirmDialog
            :open="!!transactionToDelete"
            :title="t('sfxonitam', 'Delete transaction')"
            :message="t('sfxonitam', 'This transaction and all its documents ({n}) will be deleted.', { n: transactionToDelete?.documents.length ?? 0 })"
            :confirm-label="t('sfxonitam', 'Delete')"
            @confirm="confirmDeleteTransaction"
            @cancel="transactionToDelete = null"
        />

        <SfxonConfirmDialog
            :open="!!documentToRemove"
            :title="t('sfxonitam', 'Remove document')"
            :message="t('sfxonitam', 'Remove the entry \'{name}\'? The file in Nextcloud will not be deleted.', { name: documentToRemove?.name ?? '' })"
            :confirm-label="t('sfxonitam', 'Remove')"
            @confirm="confirmRemoveDocument"
            @cancel="documentToRemove = null"
        />
    </div>
</template>

<style module>
.list,
.documents {
    list-style: none;
    margin: 0;
    padding: 0;
}

.item {
    border: 1px solid var(--color-border);
    border-radius: var(--border-radius-large);
    padding: 8px 12px;
    margin-bottom: 10px;
}

.header {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.badge {
    background: var(--color-primary-element-light);
    color: var(--color-primary-element-light-text);
    border-radius: var(--border-radius-pill);
    padding: 2px 10px;
    font-weight: 500;
}

.date {
    font-weight: 500;
}

.headerActions {
    margin-left: auto;
    display: inline-flex;
    gap: 4px;
}

.comment {
    margin: 6px 0;
    white-space: pre-wrap;
}

.documents {
    margin: 8px 0;
    border-left: 3px solid var(--color-border-dark);
    padding-left: 10px;
}

.document {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 2px 0;
}

.documentMain {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 12px;
    min-width: 0;
}

.documentName {
    font-weight: 500;
}

.muted {
    color: var(--color-text-maxcontrast);
}
</style>
