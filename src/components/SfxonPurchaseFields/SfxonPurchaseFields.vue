<script setup lang="ts">
import { onMounted, watch } from 'vue'
import { loadState } from '@nextcloud/initial-state'
import { translate as t } from '@nextcloud/l10n'
import SfxonEditorFormDatePicker from '@/components/SfxonEditorFormDatePicker'
import SfxonEditorFormEntitySelect from '@/components/SfxonEditorFormEntitySelect'
import SfxonEditorFormInput from '@/components/SfxonEditorFormInput'
import { useRelatedEntities } from '@/composables/useRelatedEntities'
import type { RelationMeta } from '@/composables/useRelatedEntities'
import type { PurchaseFormState } from '@/utils/purchaseForm'

/**
 * Input fields of a purchase (name, purchase date, merchant, guarantee).
 * The form object belongs to the parent and is changed in place by the inputs.
 */
const props = defineProps<{
    form: PurchaseFormState
    fieldErrors: Record<string, string | undefined>
    idPrefix: string
}>()
const emit = defineEmits<{
    (e: 'clear-error', field: string): void
}>()

const entityMeta = loadState<Record<string, RelationMeta>>('sfxonitam', 'entityMeta', {})
const { data: relatedEntityData, searchFns: relatedEntitySearchFns } = useRelatedEntities(entityMeta)

// The selected merchant has to be part of the options, otherwise the select cannot show it.
watch(() => props.form.merchant, (merchant) => {
    if (merchant && !relatedEntityData.merchant.some((option: any) => option.id === merchant.id)) {
        relatedEntityData.merchant.push(merchant as any)
    }
}, { immediate: true })

onMounted(async () => {
    try {
        await relatedEntitySearchFns.merchant?.('')
    } catch (error) {
        console.error('Could not preload merchants:', error)
    }
})
</script>

<template>
    <div :class="$style.fields">
        <SfxonEditorFormInput
            field="name"
            :id="`${idPrefix}-name`"
            v-model="form.name"
            :label="t('sfxonitam', 'Number') + ':'"
            type="text"
            :fieldError="fieldErrors.name"
            @input="emit('clear-error', 'name')"
        />

        <SfxonEditorFormDatePicker
            field="purchaseDate"
            :id="`${idPrefix}-purchase-date`"
            v-model="form.purchaseDate"
            :label="t('sfxonitam', 'Purchase Date') + ':'"
            :fieldError="fieldErrors.purchaseDate"
            @input="emit('clear-error', 'purchaseDate')"
        />

        <SfxonEditorFormEntitySelect
            field="merchantId"
            :id="`${idPrefix}-merchant`"
            v-model="form.merchant"
            :label="t('sfxonitam', 'Merchant') + ':'"
            :options="relatedEntityData.merchant"
            :searchFn="relatedEntitySearchFns.merchant"
            trackBy="id"
            :fieldError="fieldErrors.merchantId"
            @input="emit('clear-error', 'merchantId')"
        />

        <SfxonEditorFormDatePicker
            field="lastDayOfGuarantee"
            :id="`${idPrefix}-last-day-of-guarantee`"
            v-model="form.lastDayOfGuarantee"
            :label="t('sfxonitam', 'Last day of guarantee') + ':'"
            :fieldError="fieldErrors.lastDayOfGuarantee"
            @input="emit('clear-error', 'lastDayOfGuarantee')"
        />
    </div>
</template>

<style module>
.fields {
    padding-top: 8px;
}
</style>