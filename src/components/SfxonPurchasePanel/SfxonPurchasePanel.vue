<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { translate as t, translatePlural as n } from '@nextcloud/l10n'
import { mdiPencil, mdiPlus } from '@mdi/js'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import SfxonPurchaseDialog from '@/components/SfxonPurchaseDialog'
import SfxonTransactionDialog from '@/components/SfxonTransactionDialog'
import SfxonTransactionDocumentDialog from '@/components/SfxonTransactionDocumentDialog'
import SfxonTransactionList from '@/components/SfxonTransactionList'
import SfxonNoAccess from '@/components/SfxonNoAccess'
import { fetchDeviceCounts } from '@/services/PurchaseAssignmentService'
import { fetchPurchase, fetchTransactionsForPurchase } from '@/services/PurchaseService'
import type { Purchase } from '@/services/PurchaseService'
import type { TransactionDocumentItem, TransactionItem } from '@/services/TransactionService'
import { formatDate } from '@/utils/display'
import { merchantNameOf } from '@/utils/purchaseForm'
import { usePermissions, usePermissionsByRoute } from '@/composables/usePermissions'

const props = defineProps<{
    deviceId?: number | null
    purchaseId?: number | null
}>()

const emit = defineEmits<{
    (e: 'purchase-changed', purchaseId: number | null): void
}>()

// The panel touches several modules, each with its own rights. The assignment itself is saved with the device.
const devicePerms = usePermissionsByRoute('device')
const purchasePerms = usePermissions('purchase')
const transactionPerms = usePermissions('transaction')
// A new transaction needs a type to choose from.
const transactionTypeReadable = usePermissions('transactionType').canRead

interface PurchaseSummary extends Purchase {
    merchantName: string | null
    deviceCount: number | null
}

const purchase = ref<PurchaseSummary | null>(null)
const transactions = ref<TransactionItem[]>([])
const loading = ref(false)
const errorMessage = ref('')

const transactionDialog = reactive<{ open: boolean; mode: 'add' | 'edit'; transaction: TransactionItem | null }>({
    open: false,
    mode: 'add',
    transaction: null,
})

const documentDialog = reactive<{ open: boolean; mode: 'add' | 'edit'; transactionId: number; document: TransactionDocumentItem | null }>({
    open: false,
    mode: 'add',
    transactionId: 0,
    document: null,
})

const purchaseDialogOpen = ref(false)
const hasDevice = computed(() => !!props.deviceId)
const currentPurchaseId = computed(() => props.purchaseId ?? null)

const purchaseSubline = computed(() => [
    purchase.value?.purchaseDate ? formatDate(purchase.value.purchaseDate) : null,
    purchase.value?.merchantName,
].filter(Boolean).join(' · '))

// Responses of older requests must not overwrite newer data (e.g. when the purchase is switched quickly).
let loadCounter = 0

async function load(): Promise<void> {
    const requestId = ++loadCounter
    const purchaseId = currentPurchaseId.value

    if (!hasDevice.value || purchaseId === null || !purchasePerms.canRead) {
        purchase.value = null
        transactions.value = []
        errorMessage.value = ''
        loading.value = false
        return
    }

    // Never show the previous purchase while another one is loading (or failed to load).
    if (purchase.value && Number(purchase.value.id) !== purchaseId) {
        purchase.value = null
        transactions.value = []
    }

    loading.value = true
    errorMessage.value = ''

    try {
        const [detail, list, counts] = await Promise.all([
            fetchPurchase(purchaseId),
            transactionPerms.canRead ? fetchTransactionsForPurchase(purchaseId) : Promise.resolve([] as TransactionItem[]),
            fetchDeviceCounts([purchaseId]).catch(() => ({} as Record<number, number>)),
        ])

        if (requestId !== loadCounter) {
            return
        }

        purchase.value = {
            ...detail.mainData,
            merchantName: merchantNameOf(detail.relations, detail.mainData.merchantId),
            deviceCount: counts[purchaseId] ?? null,
        }
        transactions.value = list
    } catch (error) {
        if (requestId === loadCounter) {
            console.error('Error while loading purchase data:', error)
            errorMessage.value = t('sfxonitam', 'Could not load purchase data.')
        }
    } finally {
        if (requestId === loadCounter) {
            loading.value = false
        }
    }
}

watch(() => [props.deviceId, props.purchaseId] as const, () => { void load() }, { immediate: true })

function openAddTransaction(): void {
    Object.assign(transactionDialog, { open: true, mode: 'add', transaction: null })
}

function openEditTransaction(transaction: TransactionItem): void {
    Object.assign(transactionDialog, { open: true, mode: 'edit', transaction })
}

function openAddDocument(transaction: TransactionItem): void {
    Object.assign(documentDialog, { open: true, mode: 'add', transactionId: transaction.id, document: null })
}

function openEditDocument(transaction: TransactionItem, document: TransactionDocumentItem): void {
    Object.assign(documentDialog, { open: true, mode: 'edit', transactionId: transaction.id, document })
}

async function onTransactionSaved(): Promise<void> {
    transactionDialog.open = false
    await load()
}

async function onDocumentSaved(): Promise<void> {
    documentDialog.open = false
    await load()
}

async function onPurchaseSaved(): Promise<void> {
    purchaseDialogOpen.value = false
    await load()
}

function onPurchaseAssigned(newId: number | null): void {
    purchaseDialogOpen.value = false

    if (newId !== null && (!Number.isInteger(newId) || newId <= 0)) {
        return
    }

    if (newId !== currentPurchaseId.value) {
        emit('purchase-changed', newId)
    }
}
</script>

<template>
    <div :class="$style.panel">
        <h3 :class="$style.title">{{ t('sfxonitam', 'Lifecycle') }}</h3>

        <!-- Without read right the section stays visible and says why it is empty. -->
        <SfxonNoAccess v-if="!purchasePerms.canRead" variant="note" entity="purchase" />

        <NcNoteCard v-else-if="!hasDevice" type="info">
            {{ t('sfxonitam', 'Please save the device first to add purchase data and transactions.') }}
        </NcNoteCard>

        <template v-else>
            <NcNoteCard v-if="errorMessage" type="error">
                {{ errorMessage }}
            </NcNoteCard>

            <NcLoadingIcon v-if="loading && !purchase" />

            <!-- No purchase yet -->
            <div v-else-if="currentPurchaseId === null" :class="$style.empty">
                <p :class="$style.muted">
                    {{ t('sfxonitam', 'No lifecycle entries yet.') }}
                    {{ t('sfxonitam', 'Use this section to add seller, purchase date, guarantee information and documents') }}
                </p>
                <NcButton v-if="devicePerms.canWrite" variant="primary" @click="purchaseDialogOpen = true">
                    {{ t('sfxonitam', 'Assign purchase') }}
                </NcButton>
            </div>

            <!-- Purchase assigned -->
            <template v-else-if="purchase">
                <div :class="$style.card">
                    <div :class="$style.cardMain">
                        <strong>{{ purchase.name || '–' }}</strong>
                        <span v-if="purchaseSubline" :class="$style.muted">{{ purchaseSubline }}</span>
                        <span v-if="purchase.lastDayOfGuarantee" :class="$style.muted">
                            {{ t('sfxonitam', 'Last day of guarantee') }} {{ formatDate(purchase.lastDayOfGuarantee) }}
                        </span>
                        <span v-if="purchase.deviceCount !== null" :class="$style.muted">
                            {{ n('sfxonitam', '%n device', '%n devices', purchase.deviceCount) }}
                        </span>
                    </div>
                    <NcButton
                        v-if="purchasePerms.canWrite || devicePerms.canWrite"
                        variant="tertiary"
                        :aria-label="t('sfxonitam', 'Edit purchase')"
                        @click="purchaseDialogOpen = true"
                    >
                        <template #icon>
                            <NcIconSvgWrapper :path="mdiPencil" />
                        </template>
                    </NcButton>
                </div>

                <SfxonTransactionList
                    v-if="transactionPerms.canRead"
                    :transactions="transactions"
                    :loading="loading"
                    @edit-transaction="openEditTransaction"
                    @add-document="openAddDocument"
                    @edit-document="openEditDocument"
                    @changed="load"
                />

                <NcButton v-if="transactionPerms.canWrite && transactionTypeReadable" :class="$style.addTransaction" variant="secondary" @click="openAddTransaction">
                    <template #icon>
                        <NcIconSvgWrapper :path="mdiPlus" />
                    </template>
                    {{ t('sfxonitam', 'Add transaction') }}
                </NcButton>
            </template>
        </template>

        <SfxonTransactionDialog
            :open="transactionDialog.open"
            :mode="transactionDialog.mode"
            :purchase-id="purchaseId"
            :transaction="transactionDialog.transaction"
            @close="transactionDialog.open = false"
            @saved="onTransactionSaved"
        />

        <SfxonTransactionDocumentDialog
            :open="documentDialog.open"
            :mode="documentDialog.mode"
            :transaction-id="documentDialog.transactionId"
            :document="documentDialog.document"
            @close="documentDialog.open = false"
            @saved="onDocumentSaved"
        />

        <SfxonPurchaseDialog
            :open="purchaseDialogOpen"
            :purchase-id="currentPurchaseId"
            @close="purchaseDialogOpen = false"
            @saved="onPurchaseSaved"
            @assign="onPurchaseAssigned"
        />
    </div>
</template>

<style module>
.panel {
    width: 100%;
}

.title {
    margin: 0 0 8px;
}

.empty {
    margin: 12px 0;
}

.card {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin: 12px 0;
    padding: 12px;
    border: 1px solid var(--color-border);
    border-radius: var(--border-radius-large, 12px);
}

.cardMain {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.addTransaction {
    margin-top: 8px;
}

.muted {
    color: var(--color-text-maxcontrast);
}
</style>
