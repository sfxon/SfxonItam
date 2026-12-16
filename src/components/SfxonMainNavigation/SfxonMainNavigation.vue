<script setup lang="ts">
import { computed } from 'vue'
import NcAppNavigationCaption from '@nextcloud/vue/components/NcAppNavigationCaption'
import NcAppNavigationItem from '@nextcloud/vue/components/NcAppNavigationItem'
import NcAppNavigationList from '@nextcloud/vue/components/NcAppNavigationList'
import { translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import { canManagePermissions, canReadModule, canReadRoute } from '@/composables/usePermissions'

const props = defineProps({
    currentPage: {
        type: String,
        default: 'devices',
    },
})

interface NavItem {
    page: string
    label: string
    url: string
    /** URL route of the entity (EntityDefinition::$route). Items without read right are hidden. */
    route?: string
    /** Permission module for areas that are not an entity of the registry. */
    module?: string
    /** Further pages on which the item is shown as active. */
    alsoActiveOn?: string[]
}

const BASE = '/apps/sfxonitam/'

const areaItems: NavItem[] = [
    { page: 'devices', label: t('sfxonitam', 'Device Management'), url: BASE, route: 'device' },
]

const masterDataItems: NavItem[] = [
    { page: 'deviceStatis', label: t('sfxonitam', 'Device Status'), url: `${BASE}device-status`, route: 'device-status' },
    { page: 'deviceTypes', label: t('sfxonitam', 'Device Types'), url: `${BASE}device-type`, route: 'device-type' },
    { page: 'numberRanges', label: t('sfxonitam', 'Number Ranges'), url: `${BASE}number-range`, route: 'number-range' },
    { page: 'merchants', label: t('sfxonitam', 'Merchants'), url: `${BASE}merchant`, route: 'merchant' },
    { page: 'manufacturers', label: t('sfxonitam', 'Manufacturers'), url: `${BASE}manufacturer`, route: 'manufacturer' },
    { page: 'quantityUnits', label: t('sfxonitam', 'Quantity Units'), url: `${BASE}quantity-unit`, route: 'quantity-unit' },
    { page: 'itamUsers', label: t('sfxonitam', 'Users'), url: `${BASE}itam-user`, route: 'itam-user' },
    { page: 'positions', label: t('sfxonitam', 'Positions'), url: `${BASE}position`, route: 'position' },
    { page: 'locations', label: t('sfxonitam', 'Locations'), url: `${BASE}location`, route: 'location' },
    {
        page: 'customFieldGroups',
        label: t('sfxonitam', 'Custom Fields'),
        url: `${BASE}custom-field-group`,
        module: 'custom_field',
        alsoActiveOn: ['customFields'],
    },
]

const isVisible = (item: NavItem) => item.module ? canReadModule(item.module) : canReadRoute(item.route ?? '')
const visibleAreaItems = computed(() => areaItems.filter(isVisible))
const visibleMasterDataItems = computed(() => masterDataItems.filter(isVisible))
const isActive = (item: NavItem) => props.currentPage === item.page || (item.alsoActiveOn ?? []).includes(props.currentPage)

function navigate(url: string) {
    window.location.href = generateUrl(url)
}
</script>

<template>
    <template v-if="visibleAreaItems.length > 0">
        <NcAppNavigationCaption heading-id="bereiche-heading" is-heading :name="t('sfxonitam', 'Areas')" />
        <NcAppNavigationList aria-labelledby="bereiche-heading">
            <NcAppNavigationItem
                v-for="item in visibleAreaItems"
                :key="item.page"
                :name="item.label"
                :active="isActive(item)"
                @click="navigate(item.url)"
            />
        </NcAppNavigationList>
    </template>

    <template v-if="visibleMasterDataItems.length > 0">
        <NcAppNavigationCaption heading-id="stammdaten-heading" is-heading :name="t('sfxonitam', 'Master Data')" />
        <NcAppNavigationList aria-labelledby="stammdaten-heading">
            <NcAppNavigationItem
                v-for="item in visibleMasterDataItems"
                :key="item.page"
                :name="item.label"
                :active="isActive(item)"
                @click="navigate(item.url)"
            />
        </NcAppNavigationList>
    </template>

    <template v-if="canManagePermissions()">
        <NcAppNavigationCaption heading-id="administration-heading" is-heading :name="t('sfxonitam', 'Administration')" />
        <NcAppNavigationList aria-labelledby="administration-heading">
            <NcAppNavigationItem
                :name="t('sfxonitam', 'Rights management')"
                :active="currentPage === 'permissions'"
                @click="navigate(`${BASE}permission`)"
            />
        </NcAppNavigationList>
    </template>
</template>