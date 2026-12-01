<script setup lang="ts">
import { onMounted, reactive } from 'vue'
import { translate as t } from '@nextcloud/l10n'
import { mdiClose, mdiFileDocumentOutline } from '@mdi/js'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import { useSfxonFileUploadField } from '@/composables/useSfxonFileUploadField'
import type { PurchaseDocumentInput } from '@/services/PurchaseAssignmentService'

const DOCUMENT_FOLDER = 'ITAM-Documents'
const DOCUMENT_ACCEPT = ['application/pdf', 'image/*']

/**
 * One document of the "create purchase" dialog: either a local file (dropped/selected)
 * or a file picked from Nextcloud (no `file` given). The upload happens in prepare(),
 * which the parent calls right before the purchase is created.
 */
const props = defineProps<{
    file?: File | null
    pickerTitle: string
}>()
const emit = defineEmits<{
    (e: 'remove'): void
}>()

const upload = reactive(useSfxonFileUploadField({ folder: DOCUMENT_FOLDER, accept: DOCUMENT_ACCEPT }))

onMounted(async () => {
    if (props.file) {
        upload.onLocalFileSelected([props.file])
        return
    }

    await upload.openNextcloudFilePicker(props.pickerTitle)

    // Picker closed without a selection.
    if (!upload.selectedLabel && !upload.fileId) {
        emit('remove')
    }
})

async function prepare(): Promise<PurchaseDocumentInput> {
    if (upload.validationError) {
        throw new Error(String(upload.validationError))
    }

    await upload.uploadIfNeeded()

    if (upload.fileId === null || upload.fileId === undefined || upload.fileId === '') {
        throw new Error(t('sfxonitam', 'A document could not be uploaded.'))
    }

    return {
        documentId: Number(upload.fileId),
        name: String(upload.selectedLabel || props.file?.name || ''),
    }
}

defineExpose({ prepare })
</script>

<template>
    <li :class="$style.item">
        <NcIconSvgWrapper :path="mdiFileDocumentOutline" :size="20" />
        <span :class="$style.label">{{ upload.selectedLabel || file?.name }}</span>
        <span v-if="upload.validationError" :class="$style.error">{{ upload.validationError }}</span>
        <NcButton
            variant="tertiary"
            :aria-label="t('sfxonitam', 'Remove document')"
            @click="emit('remove')"
        >
            <template #icon>
                <NcIconSvgWrapper :path="mdiClose" :size="18" />
            </template>
        </NcButton>
    </li>
</template>

<style module>
.item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 2px 4px 2px 8px;
    border-radius: var(--border-radius-element, 8px);
    background: var(--color-background-hover);
}

.label {
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.error {
    color: var(--color-error-text, var(--color-error));
}
</style>