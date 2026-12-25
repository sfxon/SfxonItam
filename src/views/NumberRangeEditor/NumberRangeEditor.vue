<script setup lang="ts">

import { computed, onMounted, ref, watch } from 'vue'
import { generateUrl } from '@nextcloud/router'
import { mdiPlus, mdiStar, mdiLock } from '@mdi/js'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcAppNavigationList from '@nextcloud/vue/components/NcAppNavigationList'
import NcAppNavigationNew from '@nextcloud/vue/components/NcAppNavigationNew'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcContent from '@nextcloud/vue/components/NcContent'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import SfxonEditorFormInput from '@/components/SfxonEditorFormInput'
import SfxonEditorStyles from '@/components/SfxonEditor/SfxonEditor.module.css'
import SfxonItamHeaderBc, { type BreadcrumbItem } from '@/components/SfxonItamHeaderBc'
import SfxonMainNavigation from '@/components/SfxonMainNavigation'
import SfxonNoAccess from '@/components/SfxonNoAccess'
import SfxonSaveBadge from '@/components/SfxonSaveBadge'
import { translate as t } from '@nextcloud/l10n'
import { useSaveBadge } from '@/composables/useSaveBadge'
import {
    PREFIX_PATTERN,
    checkPrefix,
    createNumberRange,
    fetchUsage,
    makeDefault,
    updateNumberRange,
    type NumberRangeUsage,
} from '@/services/NumberRangeService'
import { isEntityReadable, usePermissionsByRoute } from '@/composables/usePermissions'
import { provideEditorReadonly } from '@/composables/useEditorReadonly'

defineProps({
    entityDefinitions: { type: Object, default: () => ({}) },
    customFields: { type: Array, default: () => [] },
})

const name = ref('')
const prefix = ref('')
const digits = ref('5')
const startValue = ref('1')
const isDefault = ref(false)
const hasIssuedNumbers = ref(false)
const usage = ref<NumberRangeUsage | null>(null)

const errors = ref<Record<string, string>>({})
const generalError = ref('')
const isSaving = ref(false)
const { visible: saveVisible, isReflash: saveIsReflash, flashKey: saveFlashKey, trigger: triggerSaveSuccess } = useSaveBadge()

const initialId = new URLSearchParams(window.location.search).get('numberRangeId')
const numberRangeId = ref<number | undefined>(initialId ? parseInt(initialId, 10) : undefined)
const isEditMode = computed(() => !!numberRangeId.value)
const { canWrite } = usePermissionsByRoute('number-range')
// Locks all form components of this editor (inputs, selects, date, image, custom fields) without write right.
provideEditorReadonly(!canWrite)
// The usage list names device types: without read right on them it is shown as locked.
const canSeeDeviceTypes = isEntityReadable('deviceType')

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        label: t('sfxonitam', 'Number Ranges'),
        link: generateUrl('/apps/sfxonitam/number-range/'),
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

/** Example of the next number, built live from the form values. */
const examplePreview = computed(() => {
    if (hasIssuedNumbers.value && usage.value) {
        return usage.value.nextNumber
    }
    const d = Math.min(Math.max(parseInt(digits.value, 10) || 1, 1), 12)
    const s = Math.max(parseInt(startValue.value, 10) || 0, 0)
    return prefix.value ? prefix.value + String(s).padStart(d, '0') : ''
})

/** Existing devices already use this prefix: suggest a start value behind them. */
const suggestedStart = computed(() => {
    const highest = usage.value?.highestExisting
    if (hasIssuedNumbers.value || highest == null) {
        return null
    }
    return highest >= (parseInt(startValue.value, 10) || 0) ? highest + 1 : null
})

/* Prefix: normalize to upper case, check rules locally, then uniqueness on the server. */
let prefixCheckTimer: ReturnType<typeof setTimeout> | undefined

function localPrefixError(value: string): string {
    if (value === '') {
        return ''
    }
    if (/^\d/.test(value) || /\d$/.test(value)) {
        return t('sfxonitam', 'The prefix must not start or end with a digit, otherwise numbers of different ranges could overlap.')
    }
    if (!PREFIX_PATTERN.test(value)) {
        return t('sfxonitam', 'The prefix may only contain letters A–Z, digits, "-" and "_".')
    }
    return ''
}

watch(prefix, (value) => {
    const upper = value.toUpperCase()
    if (upper !== value) {
        prefix.value = upper
        return
    }

    clearTimeout(prefixCheckTimer)
    const localError = localPrefixError(upper)
    errors.value = { ...errors.value, prefix: localError }

    if (localError || upper === '' || hasIssuedNumbers.value) {
        return
    }

    prefixCheckTimer = setTimeout(async () => {
        try {
            const result = await checkPrefix(upper, numberRangeId.value)
            if (prefix.value === upper) {
                errors.value = { ...errors.value, prefix: result.valid ? '' : (result.message ?? '') }
            }
        } catch (e) {
            console.error('Prefix check failed:', e)
        }
    }, 300)
})

function clearError(field: string) {
    errors.value = { ...errors.value, [field]: '' }
}

async function load(id: number) {
    try {
        const data = await fetchUsage(id)
        usage.value = data
        name.value = data.range.name
        prefix.value = data.range.prefix
        digits.value = String(data.range.digits)
        startValue.value = String(data.range.startValue)
        isDefault.value = data.range.isDefault
        hasIssuedNumbers.value = data.range.hasIssuedNumbers
        errors.value = {}
    } catch (e) {
        generalError.value = t('sfxonitam', 'Could not load number range.')
        console.error('Error while loading number range:', e)
    }
}

async function submitForm(): Promise<number | false> {
    generalError.value = ''
    isSaving.value = true

    const payload = {
        name: name.value,
        prefix: prefix.value,
        digits: digits.value,
        startValue: startValue.value,
    }

    try {
        const data = isEditMode.value
            ? await updateNumberRange(numberRangeId.value!, payload)
            : await createNumberRange(payload)

        triggerSaveSuccess()
        return data.id
    } catch (error: any) {
        // Validation errors come back as HTTP 422 with { status: 'error', errors: { field: message } }.
        const data = error?.response?.data
        if (data?.status === 'error' && data.errors) {
            errors.value = data.errors
            generalError.value = t('sfxonitam', 'Please correct the highlighted fields.')
        } else {
            generalError.value = t('sfxonitam', 'Unknown error while saving.')
            console.error(error)
        }
        return false
    } finally {
        isSaving.value = false
    }
}

async function save() {
    const id = await submitForm()
    if (id === false) {
        return
    }
    if (!isEditMode.value) {
        numberRangeId.value = id
        const url = new URL(window.location.href)
        url.searchParams.set('numberRangeId', String(id))
        window.history.replaceState(window.history.state, '', url)
    }
    await load(id)
}

async function saveAndBack() {
    if (await submitForm() !== false) {
        window.location.href = generateUrl('/apps/sfxonitam/number-range/')
    }
}

async function onMakeDefault() {
    if (!numberRangeId.value) {
        return
    }
    try {
        await makeDefault(numberRangeId.value)
        await load(numberRangeId.value)
        triggerSaveSuccess()
    } catch (e) {
        generalError.value = t('sfxonitam', 'Could not set the default number range.')
        console.error(e)
    }
}

function addItem() {
    window.location.href = generateUrl('/apps/sfxonitam/number-range/detail')
}

function deviceTypeLink(id: number) {
    return generateUrl(`/apps/sfxonitam/device-type/detail?deviceTypeId=${id}`)
}

onMounted(async () => {
    if (numberRangeId.value) {
        await load(numberRangeId.value)
    }
})
</script>

<template>
    <NcContent app-name="sfxonitamnumberrangeeditor">
        <NcAppNavigation>
            <NcAppNavigationList>
                <NcAppNavigationNew v-if="canWrite" :text="t('sfxonitam', 'Add Number Range')" @click="addItem">
                    <template #icon>
                        <NcIconSvgWrapper :path="mdiPlus" :size="20" />
                    </template>
                </NcAppNavigationNew>
            </NcAppNavigationList>
            <SfxonMainNavigation :currentPage="'numberRanges'" />
        </NcAppNavigation>

        <NcAppContent>
            <SfxonItamHeaderBc :breadcrumbs="breadcrumbs" />

            <div :class="SfxonEditorStyles.form">
                <NcNoteCard v-if="!canWrite" type="info">
                    {{ t('sfxonitam', 'You have read-only access. Changes cannot be saved.') }}
                </NcNoteCard>
                <div v-if="generalError" :class="SfxonEditorStyles.myfavNotificationContainer">
                    <NcNoteCard type="error">{{ generalError }}</NcNoteCard>
                </div>

                <SfxonSaveBadge :visible="saveVisible" :is-reflash="saveIsReflash" :flash-key="saveFlashKey" />

                <div :class="SfxonEditorStyles.sfxonFormRow">
                    <div :class="[SfxonEditorStyles.sfxonFormSection, $style.section]">
                        <div :class="SfxonEditorStyles.sfxonFormColumn">

                            <div v-if="isEditMode" :class="$style.defaultRow">
                                <span v-if="isDefault" :class="$style.defaultBadge">
                                    <NcIconSvgWrapper :path="mdiStar" :size="16" />
                                    {{ t('sfxonitam', 'Default number range') }}
                                </span>
                                <NcButton v-else-if="canWrite" variant="tertiary" @click="onMakeDefault">
                                    <template #icon>
                                        <NcIconSvgWrapper :path="mdiStar" :size="20" />
                                    </template>
                                    {{ t('sfxonitam', 'Make default') }}
                                </NcButton>
                                <span :class="$style.hint">
                                    {{ t('sfxonitam', 'Device types without an assigned number range use the default range.') }}
                                </span>
                            </div>

                            <SfxonEditorFormInput
                                field="name"
                                id="name"
                                v-model="name"
                                :label="t('sfxonitam', 'Name') + ':'"
                                type="text"
                                :placeholder="t('sfxonitam', 'e.g. Computers')"
                                @input="clearError('name')"
                                :fieldError="errors.name"
                            />

                            <template v-if="!hasIssuedNumbers">
                                <SfxonEditorFormInput
                                    field="prefix"
                                    id="prefix"
                                    v-model="prefix"
                                    :label="t('sfxonitam', 'Prefix') + ':'"
                                    type="text"
                                    :placeholder="t('sfxonitam', 'e.g. PC-')"
                                    :fieldError="errors.prefix"
                                />
                                <SfxonEditorFormInput
                                    field="digits"
                                    id="digits"
                                    v-model="digits"
                                    :label="t('sfxonitam', 'Digits') + ':'"
                                    type="number"
                                    @input="clearError('digits')"
                                    :fieldError="errors.digits"
                                />
                                <SfxonEditorFormInput
                                    field="startValue"
                                    id="startValue"
                                    v-model="startValue"
                                    :label="t('sfxonitam', 'Start value') + ':'"
                                    type="number"
                                    @input="clearError('startValue')"
                                    :fieldError="errors.startValue"
                                />
                                <p v-if="canWrite && suggestedStart !== null" :class="$style.hint">
                                    {{ t('sfxonitam', 'Devices with this prefix already exist up to number {n}.', { n: suggestedStart - 1 }) }}
                                    <NcButton variant="tertiary" @click="startValue = String(suggestedStart)">
                                        {{ t('sfxonitam', 'Start at {n}', { n: suggestedStart }) }}
                                    </NcButton>
                                </p>
                            </template>

                            <div v-else :class="$style.locked">
                                <NcIconSvgWrapper :path="mdiLock" :size="18" />
                                <div>
                                    <dl :class="$style.lockedValues">
                                        <dt>{{ t('sfxonitam', 'Prefix') }}</dt><dd>{{ prefix }}</dd>
                                        <dt>{{ t('sfxonitam', 'Digits') }}</dt><dd>{{ digits }}</dd>
                                        <dt>{{ t('sfxonitam', 'Start value') }}</dt><dd>{{ startValue }}</dd>
                                    </dl>
                                    <p :class="$style.hint">
                                        {{ t('sfxonitam', 'Numbers have already been issued from this range. Prefix, digits and start value can no longer be changed, so that existing numbers stay unique.') }}
                                    </p>
                                </div>
                            </div>

                            <div v-if="examplePreview" :class="$style.preview">
                                <span :class="$style.hint">{{ t('sfxonitam', 'Next number') }}</span>
                                <span :class="$style.previewNumber">{{ examplePreview }}</span>
                            </div>
                        </div>
                    </div>

                    <div v-if="isEditMode && usage" :class="[SfxonEditorStyles.sfxonFormSection, $style.section]">
                        <div :class="SfxonEditorStyles.sfxonFormColumn">
                            <h3 :class="$style.subheading">{{ t('sfxonitam', 'Used by device types') }}</h3>
                            <SfxonNoAccess v-if="!canSeeDeviceTypes" variant="box" entity="deviceType" />
                            <p v-else-if="usage.deviceTypes.length === 0" :class="$style.hint">
                                {{ t('sfxonitam', 'No device type uses this number range yet. Assign it in the device type editor.') }}
                            </p>
                            <ul v-else :class="$style.typeList">
                                <li v-for="type in usage.deviceTypes" :key="type.id">
                                    <a :href="deviceTypeLink(type.id)">{{ type.name }}</a>
                                    <span v-if="type.implicit" :class="$style.hint">
                                        {{ t('sfxonitam', '(via default)') }}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div v-if="canWrite" :class="[SfxonEditorStyles.sfxonFormRow, SfxonEditorStyles.sfxonFormRowActionBar]">
                    <div :class="[SfxonEditorStyles.sfxonFormSection, SfxonEditorStyles.sfxonFormSectionSave]">
                        <div :class="SfxonEditorStyles.sfxonFormColumn">
                            <div :class="SfxonEditorStyles.actions">
                                <NcButton :disabled="isSaving" variant="secondary" @click="saveAndBack">
                                    {{ t('sfxonitam', 'Save & Back') }}
                                </NcButton>
                                <NcButton :disabled="isSaving" variant="primary" @click="save">
                                    {{ t('sfxonitam', 'Save') }}
                                </NcButton>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </NcAppContent>
    </NcContent>
</template>

<style module>
.section {
    min-width: 0;
}

.defaultRow {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem 1rem;
    margin-bottom: 1rem;
}

.defaultBadge {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.2rem 0.7rem;
    border-radius: var(--border-radius-pill);
    background: var(--color-primary-element-light);
    color: var(--color-primary-element-light-text);
    font-weight: 600;
}

.hint {
    color: var(--color-text-maxcontrast);
    font-size: 0.9em;
}

.locked {
    display: flex;
    gap: 0.75rem;
    align-items: flex-start;
    padding: 0.75rem 1rem;
    margin: 0.5rem 0;
    border-radius: var(--border-radius-large);
    background: var(--color-background-dark);
}

.lockedValues {
    display: grid;
    grid-template-columns: max-content 1fr;
    gap: 0.25rem 1rem;
    margin: 0 0 0.5rem;
}

.lockedValues dt {
    color: var(--color-text-maxcontrast);
}

.lockedValues dd {
    margin: 0;
    font-weight: 600;
}

.preview {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    margin-top: 1rem;
}

.previewNumber {
    font-size: 1.6em;
    font-weight: 600;
    letter-spacing: 0.04em;
    font-variant-numeric: tabular-nums;
}

.subheading {
    margin: 0 0 0.5rem;
    font-size: 1.1em;
}

.typeList {
    margin: 0;
    padding-left: 1.2rem;
    list-style: disc;
}
</style>
