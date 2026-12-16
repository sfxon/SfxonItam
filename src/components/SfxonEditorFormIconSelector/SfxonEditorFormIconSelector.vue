<script setup lang="ts">
/**
 * Grid for choosing one of the bundled standard icons. Clicking the selected icon again deselects it.
 */
import SfxonDeviceTypeIcon from '@/components/SfxonDeviceTypeIcon'
import SfxonEditorStyles from '@/components/SfxonEditor/SfxonEditor.module.css'
import { useEditorReadonly } from '@/composables/useEditorReadonly'
import { deviceTypeIcons, deviceTypeIconLabel } from '@/utils/deviceTypeIcons'

const props = withDefaults(defineProps<{
    field: string,
    fieldError?: string,
    id: string,
    label: string,
    modelValue: string | null,
    showLabel?: boolean,
}>(), {
    fieldError: '',
    showLabel: false,
})

const emit = defineEmits<{
    (e: 'update:modelValue', value: string | null): void
    (e: 'input', field: string): void
}>()
const editorLocked = useEditorReadonly()

function select(key: string) {
    if (editorLocked) {
        return
    }

    emit('update:modelValue', props.modelValue === key ? null : key)
    emit('input', props.field)
}
</script>

<template>
    <div :class="SfxonEditorStyles.sfxonFormColumnRow">
        <div
            v-if="showLabel"
            :class="[SfxonEditorStyles.sfxonFormColumnLabel, $style.formFieldLabel]"
        >
            <label :for="id" :class="SfxonEditorStyles.label">{{ label }}</label>
        </div>
        <div :class="SfxonEditorStyles.sfxonFormColumnInput">
            <div :class="SfxonEditorStyles.field">
                <div
                    :id="id"
                    :class="$style.grid"
                    role="group"
                    :aria-label="label"
                >
                    <button
                        v-for="icon in deviceTypeIcons"
                        :key="icon.key"
                        type="button"
                        :disabled="editorLocked"
                        :class="[$style.item, modelValue === icon.key ? $style.itemSelected : '']"
                        :aria-pressed="modelValue === icon.key"
                        :title="deviceTypeIconLabel(icon)"
                        @click="select(icon.key)"
                    >
                        <SfxonDeviceTypeIcon :icon-key="icon.key" :size="28" />
                        <span class="hidden-visually">{{ deviceTypeIconLabel(icon) }}</span>
                    </button>
                </div>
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

<style module>
.grid {
    display: grid;
    gap: 6px;
    grid-template-columns: repeat(auto-fill, minmax(48px, 1fr));
    max-width: 420px;
}

.item {
    align-items: center;
    aspect-ratio: 1 / 1;
    background-color: var(--color-main-background);
    border: 1px solid var(--color-border);
    border-radius: var(--border-radius-element, 8px);
    color: var(--color-main-text);
    cursor: pointer;
    display: flex;
    justify-content: center;
    padding: 0;
}

.item:hover {
    background-color: var(--color-background-hover);
}

.item:focus-visible {
    outline: 2px solid var(--color-main-text);
    outline-offset: 1px;
}

.itemSelected,
.itemSelected:hover {
    background-color: var(--color-main-background);
    border-color: var(--color-primary-element);
    box-shadow: 0 0 0 2px var(--color-primary-element);
}

.formFieldLabel {
    justify-content: start!important;
}

.formFieldLabel label {
    padding-top: 11px;
}
</style>
