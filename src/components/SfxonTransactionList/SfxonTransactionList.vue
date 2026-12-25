<script setup lang="ts">
import { ref, watch } from 'vue'
import { generateUrl } from '@nextcloud/router'
import { translate as t } from '@nextcloud/l10n'
import { mdiChevronDown, mdiChevronRight, mdiClose, mdiPencil, mdiTrashCanOutline } from '@mdi/js'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import SfxonConfirmDialog from '@/components/SfxonConfirmDialog'
import SfxonFileBadge from '@/components/SfxonFileBadge'
import SfxonNoAccess from '@/components/SfxonNoAccess'
import { usePermissions } from '@/composables/usePermissions'
import { fetchFileMetas } from '@/services/FileService'
import type { FileMeta } from '@/services/FileService'
import { deleteTransactionDocument } from '@/services/TransactionDocumentService'
import { deleteTransaction } from '@/services/TransactionService'
import type { TransactionDocumentItem, TransactionItem } from '@/services/TransactionService'
import { formatDate } from '@/utils/display'
import { transactionTypeLabel } from '@/utils/transactionTypeLabels'

/**
 * Transactions of a purchase as a timeline, in exactly the order the backend delivers them
 * (date, sort order, id; transactions without date last). The list is never sorted again on the client.
 * Every transaction is collapsed at first (type, date and a document symbol with the number of documents)
 * and shows comment, documents and actions once it is expanded.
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

// Rights of the three modules this list shows. The server delivers no data of modules the user may not read
// (documents, type) and refuses changes without the right; the buttons are only hidden for convenience.
const transactionPerms = usePermissions('transaction')
const documentPerms = usePermissions('transactionDocument')
const typeReadable = usePermissions('transactionType').canRead
// Deleting a transaction also deletes its documents.
const canDeleteTransaction = transactionPerms.canDelete && documentPerms.canDelete

// Meta data by file id: undefined = still loading, null = file no longer available.
const fileMetas = ref<Record<number, FileMeta | null>>({})
const expanded = ref<Record<number, boolean>>({})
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

function toggle(transactionId: number): void {
    expanded.value = { ...expanded.value, [transactionId]: !expanded.value[transactionId] }
}

function fileUrl(fileId: number): string {
    return generateUrl(`/f/${fileId}`)
}

/** Name of the Nextcloud file of a document, null while it is loading or if there is no file. */
function fileNameOf(document: TransactionDocumentItem): string | null {
    return document.documentId === null ? null : (fileMetas.value[document.documentId]?.name ?? null)
}

function documentDetails(document: TransactionDocumentItem): string {
    return [
        // Without a file the name is shown as the title of the row instead.
        document.documentId !== null ? document.name : null,
        document.documentDate ? formatDate(document.documentDate) : null,
        document.documentNumberExternal ? `${t('sfxonitam', 'External no.')} ${document.documentNumberExternal}` : null,
        document.documentNumberInternal ? `${t('sfxonitam', 'Internal no.')} ${document.documentNumberInternal}` : null,
    ].filter(Boolean).join(' · ')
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

        <ul v-else :class="$style.timeline">
            <li
                v-for="transaction in transactions"
                :key="transaction.id"
                :class="[$style.entry, expanded[transaction.id] && $style.entryOpen]"
            >
                <div :class="$style.row" @click="toggle(transaction.id)">
                    <button
                        type="button"
                        :class="$style.toggle"
                        :aria-expanded="!!expanded[transaction.id]"
                    >
                        <span>{{ transaction.transactionDate ? formatDate(transaction.transactionDate) : t('sfxonitam', 'No date') }}</span>
                        <span :class="$style.muted">·</span>
                        <SfxonNoAccess v-if="!typeReadable" variant="inline" entity="transactionType" />
                        <strong v-else>
                            {{ transaction.transactionType ? transactionTypeLabel(transaction.transactionType.name) : t('sfxonitam', 'Unknown type') }}
                        </strong>
                    </button>

                    <NcButton
                        v-if="expanded[transaction.id] && transactionPerms.canWrite"
                        variant="tertiary"
                        :aria-label="t('sfxonitam', 'Edit')"
                        :title="t('sfxonitam', 'Edit')"
                        @click.stop="emit('edit-transaction', transaction)"
                    >
                        <template #icon>
                            <NcIconSvgWrapper :path="mdiPencil" />
                        </template>
                    </NcButton>

                    <SfxonFileBadge
                        v-if="documentPerms.canRead && transaction.documents.length > 0"
                        :file-names="transaction.documents.map(fileNameOf)"
                        :count="transaction.documents.length"
                    />

                    <NcIconSvgWrapper
                        :path="expanded[transaction.id] ? mdiChevronDown : mdiChevronRight"
                        :class="$style.chevron"
                    />
                </div>

                <div v-if="expanded[transaction.id]" :class="$style.details">
                    <p v-if="transaction.comment" :class="$style.comment">{{ transaction.comment }}</p>

                    <SfxonNoAccess v-if="!documentPerms.canRead" variant="inline" entity="transactionDocument" />

                    <ul v-else-if="transaction.documents.length > 0" :class="$style.documents">
                        <li v-for="document in transaction.documents" :key="document.id" :class="$style.document">
                            <SfxonFileBadge :file-names="[fileNameOf(document)]" />

                            <div :class="$style.documentMain">
                                <template v-if="document.documentId !== null">
                                    <span v-if="fileMetas[document.documentId] === undefined" :class="$style.muted">…</span>
                                    <span v-else-if="fileMetas[document.documentId] === null" :class="$style.muted">
                                        {{ t('sfxonitam', 'File no longer available') }}
                                    </span>
                                    <a v-else :href="fileUrl(document.documentId)" target="_blank" rel="noopener">
                                        {{ fileNameOf(document) }}
                                    </a>
                                </template>
                                <span v-else>{{ document.name }}</span>

                                <span v-if="documentDetails(document)" :class="[$style.muted, $style.documentDetails]">
                                    {{ documentDetails(document) }}
                                </span>
                            </div>

                            <NcButton
                                v-if="documentPerms.canWrite"
                                variant="tertiary"
                                :aria-label="t('sfxonitam', 'Edit')"
                                :title="t('sfxonitam', 'Edit')"
                                @click="emit('edit-document', transaction, document)"
                            >
                                <template #icon>
                                    <NcIconSvgWrapper :path="mdiPencil" />
                                </template>
                            </NcButton>
                            <NcButton
                                v-if="documentPerms.canDelete"
                                variant="tertiary"
                                :aria-label="t('sfxonitam', 'Remove')"
                                :title="t('sfxonitam', 'Remove')"
                                @click="documentToRemove = document"
                            >
                                <template #icon>
                                    <NcIconSvgWrapper :path="mdiClose" />
                                </template>
                            </NcButton>
                        </li>
                    </ul>

                    <div :class="$style.footer">
                        <NcButton v-if="documentPerms.canWrite" variant="secondary" @click="emit('add-document', transaction)">
                            {{ t('sfxonitam', 'Add document') }}
                        </NcButton>
                        <NcButton
                            v-if="canDeleteTransaction"
                            variant="tertiary"
                            :aria-label="t('sfxonitam', 'Delete')"
                            :title="t('sfxonitam', 'Delete')"
                            @click="transactionToDelete = transaction"
                        >
                            <template #icon>
                                <NcIconSvgWrapper :path="mdiTrashCanOutline" />
                            </template>
                        </NcButton>
                    </div>
                </div>
            </li>
        </ul>

        <SfxonConfirmDialog
            :open="!!transactionToDelete"
            :title="t('sfxonitam', 'Delete transaction')"
            :message="documentPerms.canRead
                ? t('sfxonitam', 'This transaction and all its documents ({n}) will be deleted.', { n: transactionToDelete?.documents.length ?? 0 })
                : t('sfxonitam', 'This transaction and all its documents will be deleted.')"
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
.timeline,
.documents {
    list-style: none;
    margin: 0;
    padding: 0;
}

.timeline {
    padding-left: 22px;
}

.entry {
    position: relative;
    padding: 0 4px 0 12px;
    border-radius: var(--border-radius-element, 8px);
}

/* The blue point of the entry on the line. */
.entry::before {
    content: '';
    position: absolute;
    left: -22px;
    top: 17px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--color-primary-element);
}

/* The line from this point to the point of the next entry. */
.entry:not(:last-child)::after {
    content: '';
    position: absolute;
    left: -18px;
    top: 22px;
    bottom: -22px;
    width: 2px;
    background: var(--color-primary-element);
}

.entryOpen {
    background: var(--color-background-hover);
}

.row {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
    cursor: pointer;
}

.toggle {
    display: flex;
    flex: 1 1 auto;
    align-items: center;
    gap: 6px;
    min-width: 0;
    min-height: 44px;
    padding: 0;
    border: 0;
    background: none;
    color: inherit;
    font: inherit;
    text-align: left;
    cursor: pointer;
}

.chevron {
    flex: none;
    color: var(--color-text-maxcontrast);
}

.details {
    padding: 0 0 8px;
}

.comment {
    margin: 0 0 8px;
    white-space: pre-wrap;
}

.document {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 2px 0;
}

.documentMain {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    min-width: 0;
    overflow-wrap: anywhere;
}

.documentDetails {
    font-size: 0.9em;
}

.footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 8px;
}

.muted {
    color: var(--color-text-maxcontrast);
}
</style>
