<script setup lang="ts">

import NcTextArea from '@nextcloud/vue/components/NcTextArea'
import SfxonEditorStyles from '@/components/SfxonEditor/SfxonEditor.module.css'
import { useEditorReadonly } from '@/composables/useEditorReadonly'

const props = defineProps<{
    field: string,
    fieldError: string,
    id: string,
    label: string,
    modelValue: string,
    placeholder: string,
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void
  (e: 'input', field: string): void
}>()
const editorLocked = useEditorReadonly()

function onInput(value: string | Event) {
    const v =
        typeof value === 'string'
            ? value
            : (value.target as HTMLInputElement).value

    emit('update:modelValue', v)
    emit('input', props.field)
}

</script>
<template>
    <div :class="[SfxonEditorStyles.sfxonFormColumnRow, SfxonEditorStyles.sfxonFormColumnRowDescription]">
        <div :class="[SfxonEditorStyles.sfxonFormColumnInput, SfxonEditorStyles.sfxonFormColumnInputDescription, SfxonEditorStyles.sfxonFormColumnInputDescriptionInnerLabel]">
            <div :class="SfxonEditorStyles.field">
                <NcTextArea
                    :id="id"
                    :disabled="editorLocked"
                    :model-value="modelValue"
                    :label="label"
                    :class="[fieldError ? SfxonEditorStyles.fieldError : '', SfxonEditorStyles.sfxonDescriptionInput, SfxonEditorStyles.sfxonDescriptionInputFullHeight]"
                    @update:modelValue="onInput"
                >
                </NcTextArea>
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
</style>