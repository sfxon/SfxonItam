<script setup lang="ts">
import { computed } from 'vue'

/**
 * The one place that draws a document symbol: a small label with the file type (e.g. "PDF"),
 * optionally followed by a count. Used in the collapsed transaction header and in every document row.
 *
 * The label is the file extension if all given file names share it, otherwise "DOC"
 * (also while the file names are still loading). PDFs are drawn in the error color.
 */
const GENERIC_LABEL = 'DOC'
const PDF_LABEL = 'PDF'

const props = defineProps<{
    /** Names of the files the symbol stands for (null/undefined = name not known (yet)). */
    fileNames: Array<string | null | undefined>
    /** Number shown next to the symbol. */
    count?: number
}>()

function extensionOf(fileName: string | null | undefined): string | null {
    const match = /\.([A-Za-z0-9]{1,4})$/.exec(fileName ?? '')

    return match ? match[1].toUpperCase() : null
}

const label = computed(() => {
    const extensions = props.fileNames.map(extensionOf)
    const first = extensions[0]

    return first && extensions.every((extension) => extension === first) ? first : GENERIC_LABEL
})
</script>

<template>
    <span :class="$style.wrapper">
        <span :class="[$style.badge, label === PDF_LABEL && $style.badgePdf]">{{ label }}</span>
        <span v-if="count !== undefined" :class="$style.count">{{ count }}</span>
    </span>
</template>

<style module>
.wrapper {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    flex: none;
}

.badge {
    padding: 0 4px;
    border: 1px solid var(--color-text-maxcontrast);
    border-radius: 3px;
    color: var(--color-text-maxcontrast);
    font-size: 11px;
    font-weight: 700;
    line-height: 16px;
}

.badgePdf {
    border-color: var(--color-error-text, var(--color-error));
    color: var(--color-error-text, var(--color-error));
}

.count {
    color: var(--color-text-maxcontrast);
}
</style>
