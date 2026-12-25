<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { translate as t } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import SfxonEditorFormDatePicker from '@/components/SfxonEditorFormDatePicker'
import SfxonEditorFormInput from '@/components/SfxonEditorFormInput'
import { useApiErrors } from '@/composables/useApiErrors'
import { provideEditorReadonly } from '@/composables/useEditorReadonly'
import { usePermissions } from '@/composables/usePermissions'
import { useSfxonFileUploadField } from '@/composables/useSfxonFileUploadField'
import { parseLocalDateString, toLocalDateString } from '@/services/DateService'
import { uploadDocumentFile } from '@/services/DocumentUploadService'
import {
    createTransactionDocument,
    updateTransactionDocument,
} from '@/services/TransactionDocumentService'
import type { TransactionDocumentPayload } from '@/services/TransactionDocumentService'
import type { TransactionDocumentItem } from '@/services/TransactionService'
import { checkFileName, extensionOf, toSafeFileName } from '@/utils/documentFileName'

/**
 * Creates or edits a document of a transaction. A file is optional and can be
 *  - uploaded new (goes through the upload endpoint, with the optional "File name"), or
 *  - an existing Nextcloud file (only its id is stored, the file is never renamed).
 */
const props = defineProps<{
    open: boolean
    mode: 'add' | 'edit'
    transactionId: number
    document?: TransactionDocumentItem | null
}>()
const emit = defineEmits<{
    (e: 'close'): void
    (e: 'saved'): void
}>()

// Broad list of document types; the picker and the field validation only know patterns like "type/*".
const DOCUMENT_ACCEPT = ['application/*', 'image/*', 'text/*', 'message/*']

const { fieldErrors, generalError, handleApiError, clearErrors, clearFieldError } = useApiErrors()

// The fields follow the right on documents, not the lock of the surrounding device editor.
provideEditorReadonly(!usePermissions('transactionDocument').canWrite)
// Only used to choose an existing Nextcloud file and to show it; new files are uploaded by this dialog.
const existingFile = reactive(useSfxonFileUploadField({ folder: 'ITAM-Documents', accept: DOCUMENT_ACCEPT }))

const name = ref('')
const documentDate = ref<Date | null>(null)
const documentNumberExternal = ref('')
const documentNumberInternal = ref('')
const localFile = ref<File | null>(null)
const fileInput = ref<HTMLInputElement | null>(null)
const saving = ref(false)

// "File name" (F14): follows the document name until the user changes it.
const fileName = ref('')
const fileNameTouched = ref(false)
// Changes whenever the input has to be re-created, e.g. if clearing it brings back the very same text.
const fileNameInputKey = ref(0)

const fileNameModel = computed({
    get: () => fileName.value,
    set: (value: string) => {
        if (value.trim() === '') {
            // Emptied by the user: the field follows the document name again.
            fileNameTouched.value = false
            fileName.value = toSafeFileName(name.value)
            fileNameInputKey.value++

            return
        }

        fileNameTouched.value = true
        fileName.value = value
    },
})

const fileExtension = computed(() => localFile.value ? extensionOf(localFile.value.name) : '')

const fileNameError = computed(() => {
    if (!localFile.value) {
        return ''
    }

    const problem = checkFileName(fileName.value, fileExtension.value)

    if (problem === 'forbidden') {
        return t('sfxonitam', 'The file name must not contain any of these characters: / \\ : * ? " < > |')
    }

    return problem === 'tooLong'
        ? t('sfxonitam', 'The file name is too long (maximum {max} characters including the extension).', { max: 255 })
        : ''
})

watch(name, (value) => {
    if (!fileNameTouched.value) {
        fileName.value = toSafeFileName(value)
    }
})

watch(localFile, (file) => {
    if (file && !fileNameTouched.value) {
        fileName.value = toSafeFileName(name.value)
    }
})

// Choosing a Nextcloud file replaces a newly selected local file.
watch(() => existingFile.fileId, (fileId) => {
    if (fileId) {
        localFile.value = null
    }
})

const hasFile = computed(() => !!localFile.value || !!existingFile.fileId)

const selectedFileLabel = computed(() => {
    if (localFile.value) {
        return localFile.value.name
    }

    return existingFile.fileId ? (existingFile.selectedLabel || '#' + existingFile.fileId) : ''
})

function resetForm(): void {
    clearErrors()
    localFile.value = null
    fileNameTouched.value = false
    fileName.value = ''

    const document = props.mode === 'edit' ? props.document : null

    name.value = document?.name ?? ''
    documentDate.value = document?.documentDate ? parseLocalDateString(document.documentDate) : null
    documentNumberExternal.value = document?.documentNumberExternal ?? ''
    documentNumberInternal.value = document?.documentNumberInternal ?? ''
    existingFile.setFromExisting(document?.documentId ?? null)
}

watch(() => props.open, (open) => {
    if (open) {
        resetForm()
    }
}, { immediate: true })

function chooseLocalFile(): void {
    fileInput.value?.click()
}

function onLocalFileChange(event: Event): void {
    const input = event.target as HTMLInputElement
    const file = input.files?.[0] ?? null
    input.value = ''

    if (!file) {
        return
    }

    existingFile.setFromExisting(null)
    localFile.value = file
}

async function chooseNextcloudFile(): Promise<void> {
    await existingFile.openNextcloudFilePicker(t('sfxonitam', 'Select document'))
}

function removeFile(): void {
    localFile.value = null
    existingFile.setFromExisting(null)
}

async function save(): Promise<void> {
    if (fileNameError.value !== '') {
        return
    }

    clearErrors()
    saving.value = true

    try {
        let documentId: number | null = existingFile.fileId ?? null

        if (localFile.value) {
            try {
                const upload = await uploadDocumentFile(localFile.value, fileName.value)
                documentId = upload.fileId

                // If saving the entry fails below, a retry must not upload the file a second time.
                localFile.value = null
                existingFile.setFromExisting(upload.fileId)
            } catch (error: any) {
                const errors = error?.response?.data?.errors
                generalError.value = Array.isArray(errors) && typeof errors[0] === 'string'
                    ? errors[0]
                    : t('sfxonitam', 'File upload failed.')

                return
            }
        }

        const payload: TransactionDocumentPayload = {
            transactionId: props.transactionId,
            documentId,
            name: name.value,
            documentDate: documentDate.value ? toLocalDateString(documentDate.value) : null,
            documentNumberExternal: documentNumberExternal.value,
            documentNumberInternal: documentNumberInternal.value,
        }

        const data = props.mode === 'edit' && props.document
            ? await updateTransactionDocument(props.document.id, payload)
            : await createTransactionDocument(payload)

        if (data?.status === 'error') {
            handleApiError(data, t('sfxonitam', 'Please correct the highlighted fields.'))
            return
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
        :name="mode === 'edit' ? t('sfxonitam', 'Edit document') : t('sfxonitam', 'Add document')"
        size="normal"
        @closing="emit('close')"
    >
        <NcNoteCard v-if="generalError" type="error">
            {{ generalError }}
        </NcNoteCard>

        <SfxonEditorFormInput
            field="name"
            id="transaction-document-name"
            v-model="name"
            :label="t('sfxonitam', 'Name') + ':'"
            type="text"
            :placeholder="t('sfxonitam', 'e.g. Invoice 2026-0042')"
            :fieldError="fieldErrors.name"
            @input="clearFieldError('name')"
        />

        <SfxonEditorFormDatePicker
            field="documentDate"
            id="transaction-document-date"
            v-model="documentDate"
            :label="t('sfxonitam', 'Document date') + ':'"
            :fieldError="fieldErrors.documentDate"
            @input="clearFieldError('documentDate')"
        />

        <SfxonEditorFormInput
            field="documentNumberExternal"
            id="transaction-document-number-external"
            v-model="documentNumberExternal"
            :label="t('sfxonitam', 'External document number') + ':'"
            type="text"
            :fieldError="fieldErrors.documentNumberExternal"
            @input="clearFieldError('documentNumberExternal')"
        />

        <SfxonEditorFormInput
            field="documentNumberInternal"
            id="transaction-document-number-internal"
            v-model="documentNumberInternal"
            :label="t('sfxonitam', 'Internal document number') + ':'"
            type="text"
            :fieldError="fieldErrors.documentNumberInternal"
            @input="clearFieldError('documentNumberInternal')"
        />

        <!-- File -->
        <div :class="$style.fileBox">
            <div :class="$style.fileLabel">{{ t('sfxonitam', 'File') }}:</div>
            <div :class="$style.fileSelection">
                <span v-if="hasFile" :class="$style.fileName">{{ selectedFileLabel }}</span>
                <span v-else :class="$style.muted">{{ t('sfxonitam', 'No file selected') }}</span>
            </div>

            <div :class="$style.fileButtons">
                <NcButton variant="secondary" :disabled="saving" @click="chooseLocalFile">
                    {{ t('sfxonitam', 'Upload new file') }}
                </NcButton>
                <NcButton variant="secondary" :disabled="saving" @click="chooseNextcloudFile">
                    {{ t('sfxonitam', 'Choose from Nextcloud') }}
                </NcButton>
                <NcButton v-if="hasFile" variant="tertiary" :disabled="saving" @click="removeFile">
                    {{ t('sfxonitam', 'Remove file') }}
                </NcButton>
            </div>
            <input ref="fileInput" type="file" hidden @change="onLocalFileChange">

            <div v-if="fieldErrors.documentId" :class="$style.error">{{ fieldErrors.documentId }}</div>
        </div>

        <!-- File name: only for a newly uploaded file. An existing Nextcloud file is never renamed. -->
        <div v-if="localFile" :class="$style.fileNameRow">
            <SfxonEditorFormInput
                :key="fileNameInputKey"
                field="fileName"
                id="transaction-document-file-name"
                v-model="fileNameModel"
                :label="t('sfxonitam', 'File name') + ':'"
                type="text"
                :fieldError="fileNameError"
            />
            <span :class="$style.extension">{{ fileExtension }}</span>
        </div>

        <template #actions>
            <NcButton variant="tertiary" :disabled="saving" @click="emit('close')">
                {{ t('sfxonitam', 'Cancel') }}
            </NcButton>
            <NcButton variant="primary" :disabled="saving || fileNameError !== ''" @click="save">
                {{ t('sfxonitam', 'Save') }}
            </NcButton>
        </template>
    </NcDialog>
</template>

<style module>
.fileBox {
    margin: 12px 0;
}

.fileLabel {
    font-weight: bold;
    margin-bottom: 4px;
}

.fileSelection {
    margin-bottom: 8px;
    word-break: break-all;
}

.fileName {
    font-weight: 500;
}

.muted {
    color: var(--color-text-maxcontrast);
}

.fileButtons {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.fileNameRow {
    display: flex;
    align-items: flex-end;
    gap: 6px;
}

.fileNameRow > :first-child {
    flex: 1 1 auto;
    min-width: 0;
}

.extension {
    padding-bottom: 12px;
    color: var(--color-text-maxcontrast);
    white-space: nowrap;
}

.error {
    margin-top: 6px;
    color: var(--color-error-text);
}
</style>
