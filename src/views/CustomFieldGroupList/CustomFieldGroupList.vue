<script setup lang="ts">
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcAppNavigationList from '@nextcloud/vue/components/NcAppNavigationList'
import NcBreadcrumbs from '@nextcloud/vue/components/NcBreadcrumbs'
import NcBreadcrumb from '@nextcloud/vue/components/NcBreadcrumb'
import NcContent from '@nextcloud/vue/components/NcContent'
import NcListItem from '@nextcloud/vue/components/NcListItem'
import { generateUrl } from '@nextcloud/router'
import { translate as t } from '@nextcloud/l10n'
import SfxonMainNavigation from '@/components/SfxonMainNavigation'
import type { CustomFieldGroup } from '@/services/CustomFieldGroupService'
import { entityLabel } from '@/services/EntityLabels'
import { mdiChevronRight } from '@mdi/js'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'


const props = defineProps<{
    customFieldGroups: CustomFieldGroup[]
}>()

const title = t('sfxonitam', 'Custom Field Sets')

function editUrl(customFieldGroup: CustomFieldGroup) {
    return generateUrl(`/apps/sfxonitam/custom-field/?customFieldGroupId=${customFieldGroup.id}`)
}

</script>

<template>
    <NcContent app-name="sfxonitam">
        <NcAppNavigation>
            <NcAppNavigationList>
            </NcAppNavigationList>
            <SfxonMainNavigation :currentPage="'customFieldGroups'" />
        </NcAppNavigation>

        <NcAppContent>
            <div :class="$style.sfxonItamHeader">
                <NcBreadcrumbs root-icon="">
                    <NcBreadcrumb
                        :disable-drop="true"
                        :force-icon-text="true"
                        href="#"
                        :name="title"
                        :title="title" />
                </NcBreadcrumbs>
            </div>

            <div :class="$style.sfxonItamContent">
                <ul :class="$style.sfxonItamList">
                    <NcListItem
                        v-for="customFieldGroup in props.customFieldGroups.mainData"
                        :key="customFieldGroup.id"
                        :name="entityLabel(customFieldGroup.entityName, customFieldGroup.name)"
                        :href="editUrl(customFieldGroup)"
                        target="_self">
                        <template #details>
                            <NcIconSvgWrapper :path="mdiChevronRight" :size="20" />
                        </template>
                    </NcListItem>
                </ul>
            </div>
        </NcAppContent>
    </NcContent>
</template>

<style module>
    .sfxonItamHeader {
        align-items: start;
        display: flex;
        flex: 0 0;
        font-weight: bold;
        gap: var(--default-grid-baseline);
        margin-block: var(--app-navigation-padding, 4px);
        margin-inline: calc(var(--default-clickable-area) + 2*var(--app-navigation-padding, 4px)) var(--app-navigation-padding, 4px);
        max-width: 100%;
        min-height: 32px;
    }

    .sfxonItamHeader :global(.breadcrumb) {
        align-items: start!important;
    }

    .sfxonItamList {
        border: 1px solid var(--color-border);
        border-radius: var(--border-radius-large);
        list-style: none;
        margin: 12px auto;
        max-width: 900px;
        overflow: hidden;
        padding: 0;
    }

    .sfxonItamList > :global(li) + :global(li) {
        border-top: 1px solid var(--color-border);
    }
</style>
