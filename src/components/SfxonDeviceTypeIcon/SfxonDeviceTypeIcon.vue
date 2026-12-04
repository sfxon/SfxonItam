<script setup lang="ts">
import { computed } from 'vue'
import { deviceTypeIconUrl, isDeviceTypeIconKey } from '@/utils/deviceTypeIcons'

const props = withDefaults(defineProps<{
    iconKey: string | null | undefined,
    size?: number,
}>(), {
    size: 24,
})

const url = computed(() => isDeviceTypeIconKey(props.iconKey)
    ? deviceTypeIconUrl(props.iconKey)
    : null)
</script>

<template>
    <img
        v-if="url"
        :class="$style.icon"
        :src="url"
        :width="size"
        :height="size"
        alt=""
        aria-hidden="true"
        draggable="false"
    >
</template>

<style module>
.icon {
    display: inline-block;
    flex: 0 0 auto;
    object-fit: contain;
}

/* Nextcloud: explicit dark themes */
:global(body[data-theme-dark]) .icon,
:global(body[data-theme-dark-highcontrast]) .icon {
    filter: invert(1);
}

/* Nextcloud: default theme follows the OS setting */
@media (prefers-color-scheme: dark) {
    :global(body[data-theme-default]) .icon {
        filter: invert(1);
    }
}
</style>
