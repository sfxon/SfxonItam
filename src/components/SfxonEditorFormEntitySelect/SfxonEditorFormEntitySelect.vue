<script setup lang="ts">

import { computed } from 'vue'
import { mdiPlus } from '@mdi/js'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import SfxonEditorStyles from '@/components/SfxonEditor/SfxonEditor.module.css'
import { useEditorReadonly } from '@/composables/useEditorReadonly'
import { isEntityReadable, isEntityWritable, relationTargetOf } from '@/composables/usePermissions'
import SfxonNoAccess from '@/components/SfxonNoAccess'
import { translate as t } from '@nextcloud/l10n'
import { useSfxonEntitySearch } from '@/composables/useSfxonEntitySearch'

const props = withDefaults(defineProps<{
    addRecordFn?: () => void,
    disabled?: boolean,
    entity?: string,
    field: string,
    fieldError: string,
    id: string,
    label: string,
    modelValue: Record<string, unknown> | null,
    options: [],
    placeholder?: string,
    readonly?: boolean,
    searchFn?: (query: string, signal: AbortSignal) => Promise<void>,
    trackBy: string
}>(), {
    disabled: false,
    readonly: false,
})

const emit = defineEmits<{
  (e: 'update:modelValue', value: Record<string, unknown> | null): void
  (e: 'input', field: string): void
}>()

// Locked by the prop, or because the whole editor is read-only (no write right).
const editorLocked = useEditorReadonly()
// No read right on the referenced module: show a lock instead of the select (no value, no search).
const targetEntity = computed(() => props.entity ?? relationTargetOf(props.field))
const noAccess = computed(() => targetEntity.value !== undefined && !isEntityReadable(targetEntity.value))
// Creating a record from here needs the write right on the referenced module.
const canAddRecord = computed(() => targetEntity.value === undefined || isEntityWritable(targetEntity.value))
const isLocked = computed(() => props.disabled || props.readonly || editorLocked || noAccess.value)

function onInput(value: Record<string, unknown> | null) {
    if (isLocked.value) {
        return
    }

    emit('update:modelValue', value)
    emit('input', props.field)
}

const {
    isSearching,
    onSearch: baseOnSearch,
    onMouseEnter: baseOnMouseEnter,
    onMouseLeave,
    triggerPreload: baseTriggerPreload,
} = useSfxonEntitySearch(props.searchFn)

async function onSearch(query: string) {
    if (isLocked.value) {
        return
    }

    baseOnSearch(query)
}

function onMouseEnter() {
    if (isLocked.value) {
        return
    }

    baseOnMouseEnter()
}

function triggerPreload() {
    if (isLocked.value) {
        return
    }

    baseTriggerPreload()
}

</script>
<template>
    <div :class="SfxonEditorStyles.sfxonFormColumnRow">
        <div :class="SfxonEditorStyles.sfxonFormColumnLabel">
            <label :for="id" :class="SfxonEditorStyles.label">
                {{ label }}

                <span
                    v-if="!isLocked && canAddRecord && addRecordFn !== null && typeof(addRecordFn) === 'function'"
                    :class="$style.addNewEntityButton"
                    @click="addRecordFn?.()"
                >
                    <NcIconSvgWrapper :path="mdiPlus" :size="16" />
                </span>
            </label>
        </div>
        <div :class="SfxonEditorStyles.sfxonFormColumnInput">
            <SfxonNoAccess v-if="noAccess" variant="field" :entity="targetEntity" />
            <div v-else :class="SfxonEditorStyles.field">
                <NcSelect
                    :class="fieldError ? SfxonEditorStyles.fieldError : ''"
                    @focusin="triggerPreload"
                    :clearable="!isLocked"
                    :disabled="isLocked"
                    :id="id"
                    @keydown.alt.n.prevent="!isLocked && canAddRecord ? addRecordFn?.() : null"
                    :loading="isSearching"
                    :min-input-length="2"
                    :model-value="modelValue"
                    @mouseenter="onMouseEnter"
                    @mouseleave="onMouseLeave"
                    :open="readonly || editorLocked ? false : undefined"
                    :options="options"
                    :title="t('sfxonitam', 'Add new entry (Alt+N)')"
                    :track-by="trackBy"
                    v-on="searchFn && !isLocked ? { search: onSearch } : {}"
                    @update:modelValue="onInput" />
            </div>
        </div>
    </div>
    <div :class="[SfxonEditorStyles.sfxonFormColumnRow, SfxonEditorStyles.sfxonFormColumnRowError]" v-if="fieldError">
        <div :class="SfxonEditorStyles.sfxonFormColumnLabel">&nbsp;</div>
        <div :class="SfxonEditorStyles.sfxonFormColumnInput">
            <span :class="SfxonEditorStyles.errorText">
                {{ fieldError }}
            </span>
        </div>
    </div>
</template>

<style>
/* Change the border-radius of the select dropdown */
.vs__dropdown-menu--floating {
    border-bottom-left-radius: 3px !important;
    border-bottom-right-radius: 3px !important;
}


.vs__dropdown-toggle {
    min-width: 0;
    display: flex;
}

.vs__selected-options {
    min-width: 0;
    flex-wrap: nowrap;
    overflow: hidden;
}

.vs__selected {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
    min-width: 0;
}

.vs__search {
    min-width: 0 !important;
}
</style>

<style module>
.addNewEntityButton {
    color: var(--color-primary-element);
    display: inline-block;
}

.addNewEntityButton :global(.icon-vue) {
    cursor: pointer!important;
}
</style>