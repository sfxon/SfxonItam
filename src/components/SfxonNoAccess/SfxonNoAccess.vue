<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { mdiInformationOutline, mdiLock } from '@mdi/js'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import { translate as t } from '@nextcloud/l10n'
import { entityLabel } from '@/composables/usePermissions'

/**
 * Placeholder for a value the user may not read (foreign key whose target module is locked for him).
 * It never shows a value, not even "empty", so it does not reveal whether a value is set.
 * inline: list cells. box: filters (placeholder in the size of a field).
 * field: form field in an editor, with a small info icon (hover, focus or click) that explains that the stored
 * value is not changed on save.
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

const hint = t('sfxonitam', 'The stored value remains unchanged when saving.')

// The hint shows on hover and focus; a click keeps it open (touch devices), until the next click elsewhere or Escape.
const hovered = ref(false)
const pinned = ref(false)
const visible = computed(() => hovered.value || pinned.value)
const infoRoot = ref<HTMLElement | null>(null)

function onDocumentClick(event: MouseEvent) {
    if (pinned.value && infoRoot.value && !infoRoot.value.contains(event.target as Node)) {
        pinned.value = false
    }
}

onMounted(() => document.addEventListener('click', onDocumentClick))
onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick))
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
            <!-- The label next to the field already names the module; the details are in the info bubble. -->
            <span :class="$style.text">{{ t('sfxonitam', 'No read permission') }}</span>

            <span
                ref="infoRoot"
                :class="$style.info"
                @mouseenter="hovered = true"
                @mouseleave="hovered = false"
            >
                <!-- A span with role="button" instead of <button>: Nextcloud styles every <button> globally
                     (44px, tinted background), which cannot be overridden reliably. -->
                <span
                    role="button"
                    tabindex="0"
                    :class="$style.infoButton"
                    :aria-label="`${reason}. ${hint}`"
                    :aria-expanded="visible"
                    @click.stop="pinned = !pinned"
                    @keydown.enter.prevent="pinned = !pinned"
                    @keydown.space.prevent="pinned = !pinned"
                    @focus="hovered = true"
                    @blur="hovered = false"
                    @keydown.esc="pinned = false; hovered = false"
                >
                    <NcIconSvgWrapper :path="mdiInformationOutline" :size="18" />
                </span>
                <span v-show="visible" role="tooltip" :class="$style.bubble">
                    <span :class="$style.bubbleReason">{{ reason }}</span>
                    {{ hint }}
                </span>
            </span>
        </div>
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

.info {
    position: relative;
    display: inline-flex;
    margin-left: auto;
}

.text {
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.infoButton {
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    color: inherit;
    cursor: help;
}

.infoButton:hover {
    background: var(--color-background-hover);
    color: var(--color-main-text);
}

.infoButton:focus-visible {
    outline: 2px solid var(--color-main-text);
    outline-offset: 1px;
    color: var(--color-main-text);
}

.bubble {
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    z-index: 100;
    width: max-content;
    max-width: 280px;
    padding: 8px 12px;
    border: 1px solid var(--color-border);
    border-radius: var(--border-radius-element, 8px);
    background: var(--color-main-background);
    box-shadow: 0 2px 8px var(--color-box-shadow);
    color: var(--color-main-text);
    font-style: normal;
    font-size: 13px;
    line-height: 1.4;
}

.bubbleReason {
    display: block;
    margin-bottom: 4px;
    font-weight: bold;
}
</style>
