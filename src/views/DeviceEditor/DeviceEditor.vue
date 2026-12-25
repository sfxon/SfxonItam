<script setup lang="ts">

import * as DeviceService from '@/services/DeviceService'
import { fetchDeviceType } from '@/services/DeviceTypeService'
import { previewNumber, type NumberPreview } from '@/services/NumberRangeService'
import * as services from '@/services/EntityServices'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcAppNavigationList from '@nextcloud/vue/components/NcAppNavigationList'
import NcAppNavigationNew from '@nextcloud/vue/components/NcAppNavigationNew'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcContent from '@nextcloud/vue/components/NcContent'
import { mdiAutorenew, mdiPencil, mdiPlus } from '@mdi/js'
import { generateUrl } from '@nextcloud/router'
import { loadState } from '@nextcloud/initial-state'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import SfxonBarcode from '@/components/SfxonBarcode'
import SfxonCustomFields from '@/components/SfxonCustomFields'
import SfxonEditorFormEntitySelect from '@/components/SfxonEditorFormEntitySelect'
import SfxonEditorFormImageSelector from '@/components/SfxonEditorFormImageSelector'
import SfxonEditorFormInput from '@/components/SfxonEditorFormInput'
import SfxonEditorFormTextarea from '@/components/SfxonEditorFormTextarea'
import SfxonEditorStyles from '@/components/SfxonEditor/SfxonEditor.module.css'
import SfxonEntityDialog from '@/components/SfxonEntityDialog'
import SfxonItamHeaderBc, { type BreadcrumbItem } from '@/components/SfxonItamHeaderBc'
import SfxonMainNavigation from '@/components/SfxonMainNavigation'
import SfxonPurchasePanel from '@/components/SfxonPurchasePanel'
import SfxonQrCodeView from '@/components/SfxonQrCodeView'
import SfxonSaveBadge from '@/components/SfxonSaveBadge'
import { translate as t } from '@nextcloud/l10n'
import { useApiErrors } from '@/composables/useApiErrors'
import { useRelatedEntities } from '@/composables/useRelatedEntities'
import type { RelationMeta } from '@/composables/useRelatedEntities'
import { useSfxonFileUploadField } from '@/composables/useSfxonFileUploadField'
import { useSaveBadge } from '@/composables/useSaveBadge'
import { buildRelations } from '@/utils/buildRelations'
import { isEntityReadable, usePermissionsByRoute } from '@/composables/usePermissions'
import { provideEditorReadonly } from '@/composables/useEditorReadonly'

const addEntityEntryDialogEntityName = ref('')
const assetNumber = ref('')
const description = ref('')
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
const purchaseId = ref<number | null>(null)
const quantity = ref('')
const selectedDeviceStatus = ref<{ id: string; label: string } | null>(null)
const selectedDeviceType = ref<{ id: string; label: string } | null>(null)
const selectedItamUser = ref<{ id: string; label: string } | null>(null)
const selectedPosition = ref<{ id: string; label: string } | null>(null)
const selectedQuantityUnit = ref<{ id: string; label: string } | null>(null)
const serialNumber = ref('')
const serialNumber2 = ref('')
const deviceLoading = ref(false)
const isSaving = ref(false)
const { fieldErrors, generalError, handleApiError, clearErrors, clearFieldError } = useApiErrors()
const { visible: saveVisible, isReflash: saveIsReflash, flashKey: saveFlashKey, trigger: triggerSaveSuccess } = useSaveBadge()

const initialDeviceId = new URLSearchParams(window.location.search).get('deviceId')
const deviceId = ref<number | undefined>(
    initialDeviceId ? parseInt(initialDeviceId, 10) : undefined
)
const isEditMode = computed(() => !!deviceId.value)
const { canWrite } = usePermissionsByRoute('device')
// Locks all form components of this editor (inputs, selects, date, image, custom fields) without write right.
provideEditorReadonly(!canWrite)

/*
 * Identifier (name) from the number range.
 * 'auto':   the identifier is drawn on the server when saving; the editor only shows a preview.
 * 'manual': the user types the identifier (always the case for saved devices).
 */
const numberMode = ref<'auto' | 'manual'>(isEditMode.value ? 'manual' : 'auto')
const numberPreview = ref<NumberPreview | null>(null)
const numberPreviewError = ref('')
const numberPreviewLoading = ref(false)
let previewRequest = 0

async function refreshNumberPreview(): Promise<void> {
    if (numberMode.value !== 'auto') {
        return
    }

    const requestId = ++previewRequest
    numberPreviewLoading.value = true
    numberPreviewError.value = ''

    try {
        const preview = await previewNumber(selectedDeviceType.value?.id ?? null)
        if (requestId !== previewRequest) {
            return // a newer request (type changed again) is on its way
        }
        numberPreview.value = preview
        if (!preview) {
            numberPreviewError.value = t('sfxonitam', 'No number range is available. Please enter the identifier manually or set up a default number range.')
        }
    } catch (e) {
        if (requestId === previewRequest) {
            numberPreview.value = null
            numberPreviewError.value = t('sfxonitam', 'The next number could not be determined.')
        }
        console.error('Number preview failed:', e)
    } finally {
        if (requestId === previewRequest) {
            numberPreviewLoading.value = false
        }
    }
}

/** Switch to manual input; the preview is taken over as a starting point. */
function enterNumberManually(): void {
    if (numberMode.value === 'auto' && numberPreview.value && !name.value) {
        name.value = numberPreview.value.number
    }
    numberMode.value = 'manual'
    clearFieldError('name')
}

function useAutomaticNumber(): void {
    numberMode.value = 'auto'
    clearFieldError('name')
    refreshNumberPreview()
}

/** Saved devices without identifier (e.g. old data) can still get one from the number range. */
const canAssignNumber = computed(() => isEditMode.value && numberMode.value === 'manual' && !name.value.trim())
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        label: t('sfxonitam', 'Device Management'),
        link: generateUrl('/apps/sfxonitam/'),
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

// Related entities: options and search come from the same generalized list endpoint as in the list views.
const entityMeta = loadState<Record<string, RelationMeta>>('sfxonitam', 'entityMeta', {})
const {
    data: relatedEntityData,
    applyRelations,
    searchFns: relatedEntitySearchFns,
} = useRelatedEntities(entityMeta)
const deviceImage = reactive(useSfxonFileUploadField({ folder: 'ITAM-Images', accept: ['image/*'] }))

function onDeviceImageLocalFileChange(event: Event) {
    const files = Array.from((event.target as HTMLInputElement).files ?? [])
    deviceImage.onLocalFileSelected(files)
}

async function onDeviceImageFilePicker(): Promise<void> {
    await deviceImage.openNextcloudFilePicker(t('sfxonitam', 'Select device image'))
}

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
    deviceStatus: {
        selectTarget: selectedDeviceStatus,
        optionsTarget: computed(() => relatedEntityData.deviceStatus),
        labelFields: { fields: ['name'] },
    },
    deviceType: {
        selectTarget: selectedDeviceType,
        optionsTarget: computed(() => relatedEntityData.deviceType),
        labelFields: { fields: ['name'] },
    },
    quantityUnit: {
        selectTarget: selectedQuantityUnit,
        optionsTarget: computed(() => relatedEntityData.quantityUnit),
        labelFields: { fields: ['name'] },
    },
    itamUser: {
        selectTarget: selectedItamUser,
        optionsTarget: computed(() => relatedEntityData.itamUser),
        labelFields: { fields: ['firstname', 'lastname'], technique: 'concat', separator: ' ' },
    },
    position: {
        selectTarget: selectedPosition,
        optionsTarget: computed(() => relatedEntityData.position),
        labelFields: { fields: ['name'] },
    },
}
const relations = reactive(buildRelations(props.entityDefinitions, entityConfig))
/* End: relation definition */

// Changing the device type changes the number range, so the preview follows. Manual input is never overwritten.
watch(() => selectedDeviceType.value?.id, () => refreshNumberPreview())

const foreignEntitySearchConfig = reactive({
    location: {
        searchFn: relatedEntitySearchFns.location,
        optionsTarget: computed(() => relatedEntityData.location),
        labelFields: { fields: ['name'] },
    },
})

function addItem() {
    window.location.href = generateUrl('/apps/sfxonitam/device/detail')
}

async function loadDevice(id: number): Promise<void> {
    try {
        deviceLoading.value = true
        const data = await DeviceService.fetchDevice(id)

        applyRelations(data.relations)

        /* Load main data. */
        const d = data.mainData;

        assetNumber.value = d.assetNumber ?? ''
        description.value = d.description ?? ''
        name.value = d.name ?? ''
        purchaseId.value = d.purchaseId ?? null
        quantity.value = d.quantity ? String(parseFloat(d.quantity)) : ''
        selectedDeviceStatus.value = relatedEntityData.deviceStatus.find(s => s.id === d.deviceStatusId) ?? null
        selectedDeviceType.value = relatedEntityData.deviceType.find(s => s.id === d.deviceTypeId) ?? null
        selectedItamUser.value = relatedEntityData.itamUser.find(u => u.id === d.itamUserId) ?? null
        selectedPosition.value = relatedEntityData.position.find(s => s.id === d.positionId) ?? null
        selectedQuantityUnit.value = relatedEntityData.quantityUnit.find(s => s.id === d.quantityUnitId) ?? null
        serialNumber.value = d.serialNumber ?? ''
        serialNumber2.value = d.serialNumber2 ?? ''
        deviceImage.setFromExisting(d.imageFileId ?? null)
        customFieldInitialValues.value = d.customFields ?? {}
        numberMode.value = 'manual'
    } catch (e: any) {
        generalError.value = t('sfxonitam', 'Could not load device.')
        console.error('Error while loading device:', e)
    } finally {
        deviceLoading.value = false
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

function onPurchaseChanged(newPurchaseId: number | null) {
    purchaseId.value = newPurchaseId
}

async function save() {
    const usedAutoNumber = numberMode.value === 'auto'
    const id = await submitForm()

    if (id === false) {
        return
    }

    if (!isEditMode.value) {
        deviceId.value = id

        const url = new URL(window.location.href)
        url.searchParams.set('deviceId', String(id))
        url.searchParams.delete('deviceTypeId')
        window.history.replaceState(window.history.state, '', url)
    }

    // Reload, so the identifier generated on the server is shown (and barcode/QR code appear).
    if (usedAutoNumber) {
        await loadDevice(id)
    }
}

async function saveAndBack() {
    const submitSuccess = await submitForm()
    
    if (submitSuccess !== false) {
        window.location.href = generateUrl('/apps/sfxonitam')
    }
}

async function saveAndNew() {
    const submitSuccess = await submitForm()
    
    if (submitSuccess !== false) {
        // Keep the device type, so a series of devices (e.g. 10 laptops) can be entered quickly.
        const typeId = selectedDeviceType.value?.id
        window.location.href = generateUrl('/apps/sfxonitam/device/detail')
            + (typeId ? `?deviceTypeId=${encodeURIComponent(String(typeId))}` : '')
    }
}

function onBackButton() {
    window.location.href = generateUrl('/apps/sfxonitam')
}

async function submitForm() {
    clearErrors()
    isSaving.value = true

    try {
        await deviceImage.uploadIfNeeded()
        await customFieldsRef.value?.uploadPendingFiles()
    } catch (e) {
        console.error('Image upload failed:', e)
        generalError.value = t('sfxonitam', 'Image upload failed.')
        isSaving.value = false
        return false
    }

    const payload = {
        assetNumber: assetNumber.value,
        deviceStatusId: selectedDeviceStatus.value?.id ?? null,
        deviceTypeId: selectedDeviceType.value?.id ?? null,
        description: description.value,
        imageFileId: deviceImage.fileId,
        itamUserId: selectedItamUser.value?.id ?? null,
        // In auto mode the server draws the identifier from the device type's number range.
        autoNumber: numberMode.value === 'auto',
        name: numberMode.value === 'auto' ? null : name.value,
        positionId: selectedPosition.value?.id ?? null,
        quantity: quantity.value,
        quantityUnitId: selectedQuantityUnit.value?.id ?? null,
        purchaseId: purchaseId.value,
        serialNumber: serialNumber.value,
        serialNumber2: serialNumber2.value,
        customFields: customFieldValues.value,
    }

    try {
        const data = isEditMode.value
            ? await DeviceService.updateDevice(deviceId.value!, payload)
            : await DeviceService.createDevice(payload)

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

/** "Save & New" passes the previous device type along. */
async function preselectDeviceTypeFromUrl(): Promise<void> {
    const typeId = new URLSearchParams(window.location.search).get('deviceTypeId')

    if (!typeId || !isEntityReadable('deviceType')) {
        return
    }

    try {
        const data = await fetchDeviceType(parseInt(typeId, 10))
        selectedDeviceType.value = {
            id: data.mainData.id ?? typeId,
            label: data.mainData.name ?? '',
        }
    } catch (e) {
        console.error('Could not preselect device type:', e)
    }
}

onMounted(async () => {
    if (deviceId.value) {
        await loadDevice(deviceId.value)
        return
    }

    await preselectDeviceTypeFromUrl()
    // The watcher handles the preview when a type was preselected; otherwise show the default range.
    if (!selectedDeviceType.value) {
        await refreshNumberPreview()
    }
})
</script>

<template>
    <NcContent app-name="sfxonitamdeviceeditor">
        <NcAppNavigation>
            <NcAppNavigationList>
                <NcAppNavigationNew v-if="canWrite"
                    :text="t('sfxonitam', 'Add Device')"
                    @click="addItem"
                >
                    <template #icon>
                        <NcIconSvgWrapper :path="mdiPlus" :size="20" />
                    </template>
                </NcAppNavigationNew>
            </NcAppNavigationList>
            <SfxonMainNavigation :currentPage="'devices'" />
        </NcAppNavigation>

        <NcAppContent>
            <SfxonItamHeaderBc
                :titleLabel="''"
                :breadcrumbs="breadcrumbs"
            />

            <div :class="SfxonEditorStyles.form">
                <NcNoteCard v-if="!canWrite" type="info">
                    {{ t('sfxonitam', 'You have read-only access. Changes cannot be saved.') }}
                </NcNoteCard>
                <div
                    v-if="generalError"
                    :class="SfxonEditorStyles.myfavNotificationContainer"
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

                <div :class="$style.sfxonFormGrid">
                    <div :class="[SfxonEditorStyles.sfxonFormRow, $style.sfxonFormRow1]">

                        <section
                            :class="[SfxonEditorStyles.sfxonFormSection, $style.sfxonFormSection1]"
                        >
                            <div :class="$style.sfxonFormSection1Content">

                                <!-- General device fields -->
                                <div :class="$style.sfxonFormSection1Fields">
                                    <!-- Device type first: it determines the number range for the identifier. -->
                                    <SfxonEditorFormEntitySelect
                                        :addRecordFn="() => openAddEntityDialog({ entity: 'deviceType' })"
                                        field="deviceTypeId"
                                        :fieldError="fieldErrors.deviceTypeId"
                                        id="device-type-select"
                                        @input="clearFieldError('deviceTypeId')"
                                        :label="t('sfxonitam', 'Device Type') + ':'"
                                        :options="relatedEntityData.deviceType"
                                        :searchFn="relatedEntitySearchFns.deviceType"
                                        trackBy="id"
                                        v-model="selectedDeviceType"
                                    />

                                    <!-- Identifier: automatic (preview) or manual -->
                                    <div v-if="numberMode === 'auto'" :class="$style.autoNumber">
                                        <span :class="$style.autoNumberLabel">
                                            {{ t('sfxonitam', 'Device Identifier') }}:
                                        </span>
                                        <div
                                            :class="[$style.autoNumberBox, { [$style.autoNumberBoxError]: numberPreviewError || fieldErrors.name }]"
                                            aria-live="polite"
                                        >
                                            <div :class="$style.autoNumberText">
                                                <span :class="[$style.autoNumberValue, { [$style.autoNumberLoading]: numberPreviewLoading }]">
                                                    {{ numberPreview?.number ?? '�' }}
                                                </span>
                                                <span v-if="numberPreview" :class="$style.autoNumberMeta">
                                                    {{ t('sfxonitam', 'Assigned when saving from number range "{range}"', { range: numberPreview.rangeName }) }}
                                                </span>
                                            </div>
                                            <NcButton v-if="canWrite" variant="tertiary" @click="enterNumberManually">
                                                <template #icon>
                                                    <NcIconSvgWrapper :path="mdiPencil" :size="20" />
                                                </template>
                                                {{ t('sfxonitam', 'Enter manually') }}
                                            </NcButton>
                                        </div>
                                        <p v-if="numberPreviewError || fieldErrors.name" :class="$style.autoNumberError">
                                            {{ numberPreviewError || fieldErrors.name }}
                                        </p>
                                    </div>

                                    <template v-else>
                                        <SfxonEditorFormInput
                                            field="name"
                                            id="name"
                                            v-model="name"
                                            :label="t('sfxonitam', 'Device Identifier') + ':'"
                                            type="text"
                                            :placeholder="t('sfxonitam', 'e.g. JP001')"
                                            @input="clearFieldError('name')"
                                            :fieldError="fieldErrors.name"
                                        />
                                        <div v-if="canWrite && (!isEditMode || canAssignNumber)" :class="$style.autoNumberSwitch">
                                            <NcButton v-if="canWrite" variant="tertiary" @click="useAutomaticNumber">
                                                <template #icon>
                                                    <NcIconSvgWrapper :path="mdiAutorenew" :size="20" />
                                                </template>
                                                {{ isEditMode
                                                    ? t('sfxonitam', 'Assign number from number range')
                                                    : t('sfxonitam', 'Use automatic number') }}
                                            </NcButton>
                                        </div>
                                    </template>

                                    <SfxonEditorFormInput
                                        field="quantity"
                                        id="quantity"
                                        v-model="quantity"
                                        :label="t('sfxonitam', 'Quantity') + ':'"
                                        type="number"
                                        @input="clearFieldError('quantity')"
                                        :fieldError="fieldErrors.quantity"
                                    />

                                    <SfxonEditorFormEntitySelect
                                        :addRecordFn="() => openAddEntityDialog({ entity: 'quantityUnit' })"
                                        field="quantityUnitId"
                                        :fieldError="fieldErrors.quantityUnitId"
                                        id="quantity-unit-select"
                                        @input="clearFieldError('quantityUnitId')"
                                        :label="t('sfxonitam', 'Quantity Unit') + ':'"
                                        :options="relatedEntityData.quantityUnit"
                                        :searchFn="relatedEntitySearchFns.quantityUnit"
                                        trackBy="id"
                                        v-model="selectedQuantityUnit"
                                    />

                                    <SfxonEditorFormEntitySelect
                                        :addRecordFn="() => openAddEntityDialog({ entity: 'itamUser' })"
                                        field="itamUserId"
                                        :fieldError="fieldErrors.itamUserId"
                                        id="itam-user-select"
                                        @input="clearFieldError('itamUserId')"
                                        :label="t('sfxonitam', 'User') + ':'"
                                        :options="relatedEntityData.itamUser"
                                        :searchFn="relatedEntitySearchFns.itamUser"
                                        trackBy="id"
                                        v-model="selectedItamUser"
                                    />

                                    <SfxonEditorFormEntitySelect
                                        :addRecordFn="() => openAddEntityDialog({ entity: 'position' })"
                                        field="positionId"
                                        :fieldError="fieldErrors.positionId"
                                        id="position-select"
                                        @input="clearFieldError('positionId')"
                                        :label="t('sfxonitam', 'Position') + ':'"
                                        :options="relatedEntityData.position"
                                        :searchFn="relatedEntitySearchFns.position"
                                        trackBy="id"
                                        v-model="selectedPosition"
                                    />

                                    <SfxonEditorFormInput
                                        field="serialNumber"
                                        id="serialNumber"
                                        v-model="serialNumber"
                                        :label="t('sfxonitam', 'Serial Number') + ':'"
                                        type="text"
                                        @input="clearFieldError('serialNumber')"
                                        :fieldError="fieldErrors.serialNumber"
                                    />

                                    <SfxonEditorFormInput
                                        field="serialNumber2"
                                        id="serialNumber2"
                                        v-model="serialNumber2"
                                        :label="t('sfxonitam', 'Serial Number 2') + ':'"
                                        type="text"
                                        @input="clearFieldError('serialNumber2')"
                                        :fieldError="fieldErrors.serialNumber2"
                                    />

                                    <SfxonEditorFormInput
                                        field="assetNumber"
                                        id="assetNumber"
                                        v-model="assetNumber"
                                        :label="t('sfxonitam', 'Asset Number') + ':'"
                                        type="text"
                                        @input="clearFieldError('assetNumber')"
                                        :fieldError="fieldErrors.assetNumber"
                                    />
                                </div>

                                <div :class="$style.sfxonFormSection1Media">
                                    <div :class="$style.sfxonFormSection1Image">
                                        <SfxonEditorFormImageSelector
                                            field="image"
                                            :field-error="fieldErrors.image || deviceImage.validationError"
                                            id="device-image"
                                            :image-preview-url="deviceImage.previewUrl"
                                            :is-image="deviceImage.isImage"
                                            :download-url="deviceImage.downloadUrl"
                                            :accept="deviceImage.acceptAttr"
                                            @input="clearFieldError('image')"
                                            :label="t('sfxonitam', 'Device Image')"
                                            @local-file-change="onDeviceImageLocalFileChange"
                                            @nextcloud-file-picker="onDeviceImageFilePicker"
                                            @preview-error="deviceImage.onPreviewError"
                                            :selected-image-label="deviceImage.selectedLabel"
                                        />
                                    </div>

                                    <div :class="$style.sfxonFormSection1Codes">
                                        <SfxonQrCodeView
                                            v-if="isEditMode"
                                            :deviceId="deviceId"
                                            customStyle="width: 100%; max-width: 150px; height: auto;"
                                        />

                                        <SfxonBarcode
                                            v-if="isEditMode && name"
                                            :name="name"
                                            prefix="DEV"
                                            customStyle="width: 100%; max-width: 150px; height: auto;"
                                        />
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section
                            :class="[SfxonEditorStyles.sfxonFormSection, $style.sfxonFormSection2]"
                        >
                            <SfxonEditorFormEntitySelect
                                :addRecordFn="() => openAddEntityDialog({ entity: 'deviceStatus' })"
                                field="deviceStatusId"
                                :fieldError="fieldErrors.deviceStatusId"
                                id="device-status-select"
                                @input="clearFieldError('deviceStatusId')"
                                :label="t('sfxonitam', 'Device Status') + ':'"
                                :options="relatedEntityData.deviceStatus"
                                :searchFn="relatedEntitySearchFns.deviceStatus"
                                trackBy="id"
                                v-model="selectedDeviceStatus"
                            />

                            <div :class="$style.sfxonFormColumnDescription">
                                <SfxonEditorFormTextarea
                                    field="description"
                                    :fieldError="fieldErrors.description"
                                    id="description"
                                    @input="clearFieldError('description')"
                                    :label="t('sfxonitam', 'Description') + ':'"
                                    v-model="description"
                                />
                            </div>
                        </section>

                        <section
                            :class="[SfxonEditorStyles.sfxonFormSection, $style.sfxonFormSection3]"
                        >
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
                        </section>

                        <section
                            :class="[SfxonEditorStyles.sfxonFormSection, $style.sfxonFormSection4]"
                        >
                            <SfxonPurchasePanel
                                :device-id="deviceId"
                                :purchase-id="purchaseId"
                                @purchase-changed="onPurchaseChanged"
                            />
                        </section>
                    </div>
                </div>

                <!-- Bottom Action Bar -->
                <div v-if="canWrite"
                    :class="[
                        SfxonEditorStyles.sfxonFormRow,
                        SfxonEditorStyles.sfxonFormRowActionBar,
                        $style.sfxonFormRowActionBar,
                    ]"
                >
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
                                    @click="save"
                                >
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
        :foreign-entity-config="foreignEntitySearchConfig"
        @close="addEntityEntryDialogEntityName = ''"
        @saved="onEntitySaved"
    />
</template>

<style module>
.sfxonFormGrid {
    container-type: inline-size;
    width: 100%;
    min-width: 0;
    --sfxon-grid-gap: 15px;
    --sfxon-section-pad-x: calc(var(--app-navigation-padding, 8px) * 2);
}

.sfxonFormRow1 {
    display: grid !important;
    grid-template-columns: minmax(0, 1fr);
    grid-template-areas:
        "main"
        "status"
        "custom"
        "lifecycle";
    gap: var(--sfxon-grid-gap);
}

.sfxonFormGrid > .sfxonFormRow1 {
    gap: var(--sfxon-grid-gap);
}

.sfxonFormRow1 > * {
    min-width: 0;
}

.sfxonFormRow1 > section {
    display: flex;
    flex-direction: column;
    align-items: stretch;
}

.sfxonFormSection1 {
    grid-area: main;
    min-width: 0;
}

.sfxonFormSection1Content {
    width: 100%;
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 2rem;
    min-width: 0;
}

.sfxonFormSection1Fields {
    min-width: 0;
}

.sfxonFormSection1Media {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-evenly;
    align-items: flex-start;
    gap: 1.5rem;
    width: 100%;
    min-width: 0;
}

.sfxonFormSection1Image {
    flex: 0 1 200px;
    min-width: 160px;
}

.sfxonFormSection1Codes {
    display: flex;
    flex: 0 0 150px;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    gap: 1rem;
    width: 150px;
}

.sfxonFormSection2 {
    grid-area: status;
    min-width: 0;
    height: auto;
    align-self: stretch;
    justify-self: stretch;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    align-items: stretch;
    gap: 1rem;
}

.sfxonFormSection3 {
    grid-area: custom;
    min-width: 0;
    height: auto;
    align-self: stretch;
    justify-self: stretch;
}

.sfxonFormSection4 {
    grid-area: lifecycle;
    min-width: 0;
    height: auto;
    align-self: start;
    justify-self: stretch;
}

.sfxonFormColumnDescription {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    width: 100%;
    min-height: 0;
    max-height: 500px;
    margin-top: 0;
}

.sfxonFormColumnDescription > *,
.sfxonFormColumnDescription :global(.textarea),
.sfxonFormColumnDescription :global(.textarea__main-wrapper) {
    flex: 1 1 auto;
    min-height: 0;
    height: 100% !important;
}

.sfxonFormColumnDescription :global(textarea) {
    height: 100% !important;
    max-height: none;
    resize: none;
}

.sfxonFormSection3 :global(.sfxonFormColumn) {
    width: 100%;
    min-width: 0;
}

@container (min-width: 700px) {
    .sfxonFormRow1 {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        grid-template-areas:
            "main main"
            "status custom"
            "lifecycle lifecycle";
    }

    .sfxonFormSection1Content {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        column-gap: calc(var(--sfxon-grid-gap) + 2 * var(--sfxon-section-pad-x));
    }
}

@container (min-width: 1250px) {
    .sfxonFormRow1 {
        grid-template-columns:
            minmax(0, 1fr)
            minmax(0, 1fr)
            minmax(340px, 0.8fr);
        grid-template-rows: auto 1fr;
        grid-template-areas:
            "main main lifecycle"
            "status custom lifecycle";
    }

    .sfxonFormSection4 {
        align-self: stretch;
    }
}

.sfxonModalDialogErrorMsg {
    margin-top: 0 !important;
}

.sfxonModalDialogErrorMsg :global(span.icon-vue) {
    align-self: start;
    padding-top: 3px;
}

/* Identifier from number range */
.autoNumber {
    margin-bottom: 1rem;
}

.autoNumberLabel {
    display: block;
    margin-bottom: 0.25rem;
}

.autoNumberBox {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.5rem 0.5rem 0.5rem 0.75rem;
    border: 2px dashed var(--color-border-maxcontrast);
    border-radius: var(--border-radius-large);
    background: var(--color-background-hover);
}

.autoNumberBoxError {
    border-color: var(--color-error);
}

.autoNumberText {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.autoNumberValue {
    font-size: 1.25em;
    font-weight: 600;
    letter-spacing: 0.03em;
    font-variant-numeric: tabular-nums;
    color: var(--color-text-maxcontrast);
    transition: opacity 0.15s ease;
}

.autoNumberLoading {
    opacity: 0.4;
}

.autoNumberMeta {
    font-size: 0.85em;
    color: var(--color-text-maxcontrast);
}

.autoNumberError {
    margin-top: 0.25rem;
    color: var(--color-error-text);
    font-size: 0.9em;
}

.autoNumberSwitch {
    margin: -0.5rem 0 1rem;
}

@media (prefers-reduced-motion: reduce) {
    .autoNumberValue {
        transition: none;
    }
}
</style>