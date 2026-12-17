<script setup lang="ts">
import { computed } from 'vue'
import { mdiLock } from '@mdi/js'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import { translate as t } from '@nextcloud/l10n'
import { entityLabel } from '@/composables/usePermissions'

/**
 * Placeholder for a value the user may not read (foreign key whose target module is locked for him).
 * It never shows a value, not even "empty", so it does not reveal whether a value is set.
 * inline: list cells. box: filters (placeholder in the size of a field). field: form field in an editor, with a hint.
 */
const props = withDefaults(defineProps<{
    variant?: 'inline' | 'field' | 'box'
    /** Registry key of the locked module, used for the explanation. */
    entity?: string
}>(), {
    variant: 'inline',
})

const reason = computed(() => props.entity
    ? t('sfxonitam', 'No read permission for “{module}”', { module: entityLabel(props.entity) })
    : t('sfxonitam', 'No read permission'))
</script>

<template>
    <span v-if="variant === 'inline'" :class="$style.inline" :title="reason">
        <NcIconSvgWrapper :path="mdiLock" :size="16" />
        {{ t('sfxonitam', 'No access') }}
    </span>

    <div v-else-if="variant === 'box'" :class="$style.box" role="note">
        <NcIconSvgWrapper :path="mdiLock" :size="18" />
        <span>{{ t('sfxonitam', 'No access') }}</span>
    </div>

    <div v-else :class="$style.field" role="note">
        <div :class="$style.box">
            <NcIconSvgWrapper :path="mdiLock" :size="18" />
            <span>{{ reason }}</span>
        </div>
        <p :class="$style.hint">{{ t('sfxonitam', 'The stored value remains unchanged when saving.') }}</p>
    </div>
</template>

<style module>
.inline {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-style: italic;
    color: var(--color-text-maxcontrast);
}

.field {
    width: 100%;
}

.box {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: var(--default-clickable-area, 44px);
    padding: 0 12px;
    border: 1px dashed var(--color-border-maxcontrast);
    border-radius: var(--border-radius-element, 8px);
    background: repeating-linear-gradient(135deg, transparent 0 6px, var(--color-background-dark) 6px 12px);
    color: var(--color-text-maxcontrast);
}

.hint {
    margin: 4px 0 0;
    font-size: 12px;
    color: var(--color-text-maxcontrast);
}
</style>
