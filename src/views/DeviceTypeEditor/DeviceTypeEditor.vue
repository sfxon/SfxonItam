<script setup lang="ts">

import * as services from '@/services/EntityServices'
import { computed, onMounted, reactive, ref } from 'vue'
import { generateUrl } from '@nextcloud/router'
import { loadState } from '@nextcloud/initial-state'
import { mdiPlus } from '@mdi/js'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcAppNavigationList from '@nextcloud/vue/components/NcAppNavigationList'
import NcAppNavigationNew from '@nextcloud/vue/components/NcAppNavigationNew'
import NcContent from '@nextcloud/vue/components/NcContent'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import { fetchDeviceType, createDeviceType, updateDeviceType } from '@/services/DeviceTypeService'
import SfxonCustomFields from '@/components/SfxonCustomFields'
import SfxonEntityDialog from '@/components/SfxonEntityDialog'
import SfxonItamHeaderBc, { type BreadcrumbItem } from '@/components/SfxonItamHeaderBc'
import SfxonSaveBadge from '@/components/SfxonSaveBadge'
import SfxonEditorFormEntitySelect from '@/components/SfxonEditorFormEntitySelect'
import SfxonEditorFormIconSelector from '@/components/SfxonEditorFormIconSelector'
import SfxonEditorFormImageSelector from '@/components/SfxonEditorFormImageSelector'
import SfxonEditorFormInput from '@/components/SfxonEditorFormInput'
import SfxonEditorFormTextareaLabeled from '@/components/SfxonEditorFormTextareaLabeled'
import SfxonEditorStyles from '@/components/SfxonEditor/SfxonEditor.module.css'
import SfxonMainNavigation from '@/components/SfxonMainNavigation'
import { translate as t } from '@nextcloud/l10n'
import { useApiErrors } from '@/composables/useApiErrors'
import { useRelatedEntities } from '@/composables/useRelatedEntities'
import { useSfxonFileUploadField } from '@/composables/useSfxonFileUploadField'
import type { RelationMeta } from '@/composables/useRelatedEntities'
import { useSaveBadge } from '@/composables/useSaveBadge'
import { buildRelations } from '@/utils/buildRelations'
import { isEntityReadable, usePermissionsByRoute } from '@/composables/usePermissions'
import { provideEditorReadonly } from '@/composables/useEditorReadonly'

const addEntityEntryDialogEntityName = ref('')
const name = ref('')
const props = defineProps({
    entityDefinitions: {
        type: Object,
        required: true,
    },
    customFields: {
        type: Array,
        default: () => [],
    },
})
const selectedManufacturer = ref<{ id: string; label: string } | null>(null)
const selectedNumberRange = ref<{ id: string; label: string } | null>(null)
const comment = ref('')
const iconKey = ref<string | null>(null)
const deviceTypeImage = reactive(useSfxonFileUploadField({ folder: 'ITAM-Images', accept: ['image/*'] }))
const deviceTypeLoading = ref(false)
const isSaving = ref(false)
const { fieldErrors, generalError, handleApiError, clearErrors, clearFieldError } = useApiErrors()
const { visible: saveVisible, isReflash: saveIsReflash, flashKey: saveFlashKey, trigger: triggerSaveSuccess } = useSaveBadge()
const initialDeviceTypeId = new URLSearchParams(window.location.search).get('deviceTypeId')
const deviceTypeId = ref<number | undefined>(
    initialDeviceTypeId ? parseInt(initialDeviceTypeId, 10) : undefined
)
const isEditMode = computed(() => !!deviceTypeId.value)
const { canWrite } = usePermissionsByRoute('device-type')
// Locks all form components of this editor (inputs, selects, date, image, custom fields) without write right.
provideEditorReadonly(!canWrite)
// Without read right on number ranges the select is locked: the hint below must not claim "none selected".
const canSeeNumberRange = isEntityReadable('numberRange')
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        label: t('sfxonitam', 'Device Types'),
        link: generateUrl('/apps/sfxonitam/device-type/'),
        forceIconText: true,
        disableDrop: true,
    },
    {
        label: isEditMode.value ? (canWrite ? t('sfxonitam', 'Edit') : t('sfxonitam', 'View')) : t('sfxonitam', 'Create'),
        clickable: false,
        forceIconText: true,
        disableDrop: true,
    },
])
const entityMeta = loadState<Record<string, RelationMeta>>('sfxonitam', 'entityMeta', {})
const {
    data: relatedEntityData,
    applyRelations,
    searchFns: relatedEntitySearchFns,
} = useRelatedEntities(entityMeta)
const customFieldsRef = ref<InstanceType<typeof SfxonCustomFields> | null>(null)
const customFieldValues = ref<Record<string, unknown>>({})

function onCustomFieldValuesUpdate(newValues: Record<string, unknown>) {
    customFieldValues.value = newValues
}

const customFieldInitialValues = ref<Record<string, unknown>>({})

/**
 * @deprecated
 * 
 * This is in subject to be more streamlined.
 * Since entities will be even more dynamic in the future, especially when we think of custom fields,
 * this is only a first draft, on how this could be archived.
 * Later, the fields "selectTarget, optionsTarget and labelFields" should be dynamically generated in the buildRelations method.
 * The input fields below should then only be rendered in a loop, with the given input fields.
 * For the time between, we use this as a middle solution.
 * 
 */
const entityConfig = {
    manufacturer: {
        selectTarget: selectedManufacturer,
        optionsTarget: computed(() => relatedEntityData.manufacturer),
        labelFields: { fields: ['name'] },
    },
    numberRange: {
        selectTarget: selectedNumberRange,
        optionsTarget: computed(() => relatedEntityData.numberRange),
        labelFields: { fields: ['name', 'prefix'], technique: 'concat', separator: ' � ' },
    },
}
const relations = reactive(buildRelations(props.entityDefinitions, entityConfig))

function onImageChosen() {
    if (!deviceTypeImage.validationError && deviceTypeImage.previewUrl) {
        iconKey.value = null
    }
}

function onDeviceTypeImageLocalFileChange(event: Event) {
    const files = Array.from((event.target as HTMLInputElement).files ?? [])
    deviceTypeImage.onLocalFileSelected(files)
    onImageChosen()
}

async function onDeviceTypeImageFilePicker(): Promise<void> {
    await deviceTypeImage.openNextcloudFilePicker(t('sfxonitam', 'Select device type image'))
    onImageChosen()
}

function onIconSelected(key: string | null) {
    iconKey.value = key

    if (key) {
        deviceTypeImage.setFromExisting(null)
    }
}

const numberRangeOverviewUrl = generateUrl('/apps/sfxonitam/number-range/')

function addItem() {
    window.location.href = generateUrl('/apps/sfxonitam/device-type/detail')
}

async function loadDeviceType(id: number): Promise<void> {
    try {
        deviceTypeLoading.value = true
        const data = await fetchDeviceType(id)

        applyRelations(data.relations)

        const d = data.mainData
        name.value = d.name ?? ''
        selectedManufacturer.value = relatedEntityData.manufacturer.find(s => s.id == d.manufacturerId) ?? null
        selectedNumberRange.value = relatedEntityData.numberRange.find(s => s.id == d.numberRangeId) ?? null
        comment.value = d.comment ? d.comment : ''
        iconKey.value = d.iconKey ?? null
        deviceTypeImage.setFromExisting(d.imageFileId ?? null)
        customFieldInitialValues.value = d.customFields ?? {}
    } catch (e: any) {
        generalError.value = t('sfxonitam', 'Device Type could not be loaded.')
        console.error('Error while loading DeviceType:', e)
    } finally {
        deviceTypeLoading.value = false
    }
}

function onEntitySaved(payload: { entityName: string; newOption: { id: string; label: string } }) {
    const { entityName, newOption } = payload
    const relation = relations[entityName]
    const config = entityConfig[entityName]

     if (relation?.optionsTarget) {
        if (!relation.optionsTarget.some((o: any) => o.id === newOption.id)) {
            relation.optionsTarget.push(newOption)
        }
    }

    if (config?.selectTarget) {
        config.selectTarget.value = newOption
    }

    triggerSaveSuccess()
}

async function openAddEntityDialog(payload: any) {
    addEntityEntryDialogEntityName.value = payload.entity
}

async function save() {
    const id = await submitForm()

    if (id !== false && !isEditMode.value) {
        deviceTypeId.value = id

        const url = new URL(window.location.href)
        url.searchParams.set('deviceTypeId', String(id))
        window.history.replaceState(window.history.state, '', url)
    }
}

async function saveAndBack() {
    const submitSuccess = await submitForm()

    if (submitSuccess !== false) {
        window.location.href = generateUrl('/apps/sfxonitam/device-type')
    }
}

async function saveAndNew() {
    const submitSuccess = await submitForm()
    
    if (submitSuccess !== false) {
        window.location.href = generateUrl('/apps/sfxonitam/device-type/detail')
    }
}

async function submitForm() {
    clearErrors()
    isSaving.value = true

    try {
        await deviceTypeImage.uploadIfNeeded()
        await customFieldsRef.value?.uploadPendingFiles()
    } catch (e) {
        console.error('Image upload failed:', e)
        generalError.value = t('sfxonitam', 'Image upload failed.')
        isSaving.value = false
        return false
    }

    const payload = {
        name: name.value,
        manufacturerId: selectedManufacturer.value?.id ?? null,
        numberRangeId: selectedNumberRange.value?.id ?? null,
        comment: comment.value,
        imageFileId: deviceTypeImage.fileId,
        iconKey: deviceTypeImage.fileId ? null : iconKey.value,
        customFields: customFieldValues.value,
    }

    try {
        const data = isEditMode.value
            ? await updateDeviceType(deviceTypeId.value!, payload)
            : await createDeviceType(payload)

        // Backend returns status: 'error' with HTTP 200.
        if (data?.status === 'error') {
            handleApiError(data, t('sfxonitam', 'Please correct the highlighted fields.'))
            return false
        }

        triggerSaveSuccess()
        isSaving.value = false
        return data.id
    } catch (error: any) {
        // HTTP-Error (4xx/5xx), backend may despite return JSON.
        const data = error?.response?.data

        if (data?.status === 'error') {
            handleApiError(data, t('sfxonitam', 'Please correct the highlighted fields.'))
        } else {
            generalError.value = t('sfxonitam', 'Unknown error while saving.')
        }

        isSaving.value = false
    }

    return false
}

onMounted(async () => {
    if (deviceTypeId.value) {
        await loadDeviceType(deviceTypeId.value)
    }
})
</script>

<template>
    <NcContent app-name="sfxonitamdevicetypeeditor">
        <NcAppNavigation>
            <NcAppNavigationList>
                <NcAppNavigationNew v-if="canWrite"
                :text="t('sfxonitam', 'Add Device Type')"
                @click="addItem"
                >
                    <template #icon>
                        <NcIconSvgWrapper :path="mdiPlus" :size="20" />
                    </template>
                </NcAppNavigationNew>
            </NcAppNavigationList>
            <SfxonMainNavigation :currentPage="'deviceTypes'" />
        </NcAppNavigation>

        <NcAppContent>
            <SfxonItamHeaderBc
                :breadcrumbs="breadcrumbs">
            </SfxonItamHeaderBc>

            <div :class="SfxonEditorStyles.form">
                <NcNoteCard v-if="!canWrite" type="info">
                    {{ t('sfxonitam', 'You have read-only access. Changes cannot be saved.') }}
                </NcNoteCard>
                <div
                    :class="SfxonEditorStyles.myfavNotificationContainer"
                    v-if="generalError"
                >
                    <NcNoteCard type="error">
                        {{ generalError }}
                    </NcNoteCard>
                </div>

                <SfxonSaveBadge
                    :visible="saveVisible"
                    :is-reflash="saveIsReflash"
                    :flash-key="saveFlashKey"
                />

                <div :class="[SfxonEditorStyles.sfxonFormRow]">
                    <div :class="[SfxonEditorStyles.sfxonFormSection, $style.formSection1]">
                        <div :class="[SfxonEditorStyles.sfxonFormColumn]">
                            <SfxonEditorFormInput
                                field="name"
                                id="name"
                                v-model="name"
                                :label="t('sfxonitam', 'Name') + ':'"
                                type="text"
                                :placeholder="t('sfxonitam', 'e.g. Laptop')"
                                @input="clearFieldError('name')"
                                :fieldError="fieldErrors.name"
                            />

                            <SfxonEditorFormEntitySelect
                                :addRecordFn="() => openAddEntityDialog({ entity: 'manufacturer' })"
                                field="manufacturerId"
                                :fieldError="fieldErrors.manufacturerId"
                                id="manufacturer-select"
                                @input="clearFieldError('manufacturerId')"
                                :label="t('sfxonitam', 'Manufacturer') + ':'"
                                :options="relatedEntityData.manufacturer"
                                :searchFn="relatedEntitySearchFns.manufacturer"
                                trackBy="id"
                                v-model="selectedManufacturer"
                            />

                            <SfxonEditorFormEntitySelect
                                field="numberRangeId"
                                :fieldError="fieldErrors.numberRangeId"
                                id="number-range-select"
                                @input="clearFieldError('numberRangeId')"
                                :label="t('sfxonitam', 'Number Range') + ':'"
                                :options="relatedEntityData.numberRange"
                                :searchFn="relatedEntitySearchFns.numberRange"
                                trackBy="id"
                                v-model="selectedNumberRange"
                            />
                            <p v-if="canSeeNumberRange" :class="$style.numberRangeHint">
                                <template v-if="selectedNumberRange">
                                    {{ t('sfxonitam', 'New devices of this type get their identifier from this number range. Several device types can share one range.') }}
                                </template>
                                <template v-else>
                                    {{ t('sfxonitam', 'No number range selected: new devices of this type use the default number range.') }}
                                </template>
                                <a :href="numberRangeOverviewUrl">{{ t('sfxonitam', 'Manage number ranges') }}</a>
                            </p>

                            <SfxonEditorFormIconSelector
                                field="iconKey"
                                id="device-type-icon"
                                v-model="iconKey"
                                :label="t('sfxonitam', 'Standard icon') + ':'"
                                :field-error="fieldErrors.iconKey"
                                show-label
                                @update:modelValue="onIconSelected"
                                @input="clearFieldError('iconKey')"
                            />

                            <SfxonEditorFormImageSelector
                                field="imageFileId"
                                id="device-type-image"
                                :label="t('sfxonitam', 'Own image') + ':'"
                                :field-error="fieldErrors.imageFileId || deviceTypeImage.validationError"
                                :image-preview-url="deviceTypeImage.previewUrl"
                                :is-image="deviceTypeImage.isImage"
                                :download-url="deviceTypeImage.downloadUrl"
                                :accept="deviceTypeImage.acceptAttr"
                                :selected-image-label="deviceTypeImage.selectedLabel"
                                show-label
                                style="sfxonImageSelectorCompact"
                                @input="clearFieldError('imageFileId')"
                                @local-file-change="onDeviceTypeImageLocalFileChange"
                                @nextcloud-file-picker="onDeviceTypeImageFilePicker"
                                @preview-error="deviceTypeImage.onPreviewError"
                            />

                            <SfxonEditorFormTextareaLabeled
                                field="comment"
                                id="comment"
                                v-model="comment"
                                :label="t('sfxonitam', 'Description/Comment') + ':'"
                                @input="clearFieldError('comment')"
                                :field-error="fieldErrors.comment"
                                :class="$style.commentField"
                            />

                            <SfxonCustomFields
                                ref="customFieldsRef"
                                :customFields="customFields"
                                :field-errors="fieldErrors"
                                :initial-values="customFieldInitialValues"
                                :entity-definitions="entityDefinitions"
                                :services="services"
                                @record-added="triggerSaveSuccess"
                                @update:values="onCustomFieldValuesUpdate"
                                @input="(technicalName) => clearFieldError(`customFields.${technicalName}`)"
                            />
                        </div>
                    </div>
                </div>


                <!-- Bottom Action Bar -->
                <div v-if="canWrite" :class="[SfxonEditorStyles.sfxonFormRow, SfxonEditorStyles.sfxonFormRowActionBar]">
                    <div :class="[SfxonEditorStyles.sfxonFormSection, SfxonEditorStyles.sfxonFormSectionSave]">
                        <div :class="SfxonEditorStyles.sfxonFormColumn">
                            <div :class="SfxonEditorStyles.actions">
                                <NcButton
                                    :disabled="isSaving"
                                    variant="secondary"
                                    @click="saveAndBack"
                                >
                                    {{ t('sfxonitam', 'Save & Back') }}
                                </NcButton>

                                <NcButton
                                    :disabled="isSaving"
                                    variant="secondary"
                                    @click="saveAndNew"
                                >
                                    {{ t('sfxonitam', 'Save & New') }}
                                </NcButton>
                                
                                <NcButton
                                    :disabled="isSaving"
                                    variant="primary"
                                    @click="save">
                                    {{ t('sfxonitam', 'Save') }}
                                </NcButton>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </NcAppContent>
    </NcContent>

    <SfxonEntityDialog
        :relations="relations"
        :entity-name="addEntityEntryDialogEntityName"
        @close="addEntityEntryDialogEntityName = ''"
        @saved="onEntitySaved"
    />
</template>

<style module scoped>
.formSection1 {
    max-width: 600px;
}

.commentField :deep(textarea) {
    min-height: 160px!important;
}

.numberRangeHint {
    margin: -0.25rem 0 1rem;
    color: var(--color-text-maxcontrast);
    font-size: 0.9em;
}

.numberRangeHint a {
    margin-left: 0.25rem;
    text-decoration: underline;
}
</style>