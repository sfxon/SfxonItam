<script setup lang="ts">
import { ref } from 'vue'
import { translate as t } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import SfxonPurchaseDocumentItem from '@/components/SfxonPurchaseDocumentItem'
import type { PurchaseDocumentInput } from '@/services/PurchaseAssignmentService'

/**
 * Drop zone for the documents of a new purchase (invoice, delivery note, ...).
 * Files are only collected here; collectDocuments() uploads them and returns the Nextcloud file ids.
 */
interface Entry {
    key: number
    file: File | null
}

const entries = ref<Entry[]>([])
const dragging = ref(false)
const fileInput = ref<HTMLInputElement | null>(null)
const itemRefs = new Map<number, { prepare: () => Promise<PurchaseDocumentInput> }>()
let nextKey = 1

function setItemRef(key: number, element: any): void {
    if (element) {
        itemRefs.set(key, element)
    } else {
        itemRefs.delete(key)
    }
}

function addFiles(files: File[]): void {
    for (const file of files) {
        entries.value.push({ key: nextKey++, file })
    }
}

function addFromNextcloud(): void {
    entries.value.push({ key: nextKey++, file: null })
}

function removeEntry(key: number): void {
    entries.value = entries.value.filter((entry) => entry.key !== key)
}

function onDragLeave(event: DragEvent): void {
    // Moving onto a child element (text, button) does not leave the zone.
    const zone = event.currentTarget as HTMLElement

    if (!zone.contains(event.relatedTarget as Node | null)) {
        dragging.value = false
    }
}

function onDrop(event: DragEvent): void {
    dragging.value = false
    addFiles(Array.from(event.dataTransfer?.files ?? []))
}

function onFileInput(event: Event): void {
    const input = event.target as HTMLInputElement
    addFiles(Array.from(input.files ?? []))
    input.value = ''
}

async function collectDocuments(): Promise<PurchaseDocumentInput[]> {
    const documents: PurchaseDocumentInput[] = []

    for (const entry of entries.value) {
        const item = itemRefs.get(entry.key)

        if (item) {
            documents.push(await item.prepare())
        }
    }

    return documents
}

defineExpose({ collectDocuments })
</script>

<template>
    <div>
        <div
            :class="[$style.zone, dragging && $style.zoneActive]"
            @dragover.prevent="dragging = true"
            @dragleave="onDragLeave"
            @drop.prevent="onDrop"
        >
            <p :class="$style.hint">
                {{ t('sfxonitam', 'Drop invoice, delivery note or other documents here or select them') }}
            </p>
            <div :class="$style.buttons">
                <NcButton variant="secondary" size="small" @click="fileInput?.click()">
                    {{ t('sfxonitam', 'Select files') }}
                </NcButton>
                <NcButton variant="secondary" size="small" @click="addFromNextcloud">
                    {{ t('sfxonitam', 'From Nextcloud') }}
                </NcButton>
            </div>
            <input ref="fileInput" type="file" multiple hidden @change="onFileInput">
        </div>

        <ul v-if="entries.length > 0" :class="$style.list">
            <SfxonPurchaseDocumentItem
                v-for="entry in entries"
                :key="entry.key"
                :ref="(element) => setItemRef(entry.key, element)"
                :file="entry.file"
                :picker-title="t('sfxonitam', 'Select document')"
                @remove="removeEntry(entry.key)"
            />
        </ul>
    </div>
</template>

<style module>
.zone {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 16px;
    border: 2px dashed var(--color-border-maxcontrast);
    border-radius: var(--border-radius-large, 12px);
    text-align: center;
}

.zoneActive {
    border-color: var(--color-primary-element);
    background: var(--color-primary-element-light);
}

.hint {
    margin: 0;
    color: var(--color-text-maxcontrast);
}

.buttons {
    display: flex;
    gap: 8px;
}

.list {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 8px 0 0;
    padding: 0;
    list-style: none;
}
</style>