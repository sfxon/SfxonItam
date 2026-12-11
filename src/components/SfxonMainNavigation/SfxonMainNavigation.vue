<script setup lang="ts">

import NcAppNavigationCaption from '@nextcloud/vue/components/NcAppNavigationCaption'
import NcAppNavigationItem from '@nextcloud/vue/components/NcAppNavigationItem'
import NcAppNavigationList from '@nextcloud/vue/components/NcAppNavigationList'
import { translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'

defineProps({
    currentPage: {
        type: String,
        default: 'devices'
    }
})

function navigateToPage(pageName: String) {
    console.log('navigate to page: ', pageName);

    switch(pageName) {
        case 'customFields':
        case 'customFieldGroups':
            window.location.href = generateUrl(`/apps/sfxonitam/custom-field-group`)
            break
        case 'devices':
            window.location.href = generateUrl(`/apps/sfxonitam/`)
            break
        case 'deviceStatis':
            window.location.href = generateUrl(`/apps/sfxonitam/device-status`)
            break
        case 'deviceTypes':
            window.location.href = generateUrl(`/apps/sfxonitam/device-type`)
            break
        case 'itamUsers':
            window.location.href = generateUrl(`/apps/sfxonitam/itam-user`)
            break
        case 'locations':
            window.location.href = generateUrl(`/apps/sfxonitam/location`)
            break
        case 'manufacturers':
            window.location.href = generateUrl(`/apps/sfxonitam/manufacturer`)
            break
        case 'numberRanges':
            window.location.href = generateUrl(`/apps/sfxonitam/number-range`)
            break
        case 'merchants':
            window.location.href = generateUrl(`/apps/sfxonitam/merchant`)
            break
        case 'positions':
            window.location.href = generateUrl(`/apps/sfxonitam/position`)
            break
        case 'quantityUnits':
            window.location.href = generateUrl(`/apps/sfxonitam/quantity-unit`)
            break
    }
}

</script>
<template>
    <NcAppNavigationCaption heading-id="bereiche-heading" is-heading :name="t('sfxonitam', 'Areas')" />
    <NcAppNavigationList aria-labelledby="bereiche-heading">
        <NcAppNavigationItem :name="t('sfxonitam', 'Device Management')" @click="navigateToPage('devices')" :active="currentPage == 'devices'" />
    </NcAppNavigationList>

    <NcAppNavigationCaption heading-id="stammdaten-heading" is-heading :name="t('sfxonitam', 'Master Data')" />
    <NcAppNavigationList aria-labelledby="stammdaten-heading">
        <NcAppNavigationItem :name="t('sfxonitam', 'Device Status')" @click="navigateToPage('deviceStatis')" :active="currentPage == 'deviceStatis'" />
        <NcAppNavigationItem :name="t('sfxonitam', 'Device Types')" @click="navigateToPage('deviceTypes')" :active="currentPage == 'deviceTypes'" />
        <NcAppNavigationItem :name="t('sfxonitam', 'Number Ranges')" @click="navigateToPage('numberRanges')" :active="currentPage == 'numberRanges'" />
        <NcAppNavigationItem :name="t('sfxonitam', 'Merchants')" @click="navigateToPage('merchants')" :active="currentPage == 'merchants'" />
        <NcAppNavigationItem :name="t('sfxonitam', 'Manufacturers')" @click="navigateToPage('manufacturers')" :active="currentPage == 'manufacturers'" />
        <NcAppNavigationItem :name="t('sfxonitam', 'Quantity Units')" @click="navigateToPage('quantityUnits')" :active="currentPage == 'quantityUnits'" />
        <NcAppNavigationItem :name="t('sfxonitam', 'Users')" @click="navigateToPage('itamUsers')" :active="currentPage == 'itamUsers'" />
        <NcAppNavigationItem :name="t('sfxonitam', 'Positions')" @click="navigateToPage('positions')" :active="currentPage == 'positions'" />
        <NcAppNavigationItem :name="t('sfxonitam', 'Locations')" @click="navigateToPage('locations')" :active="currentPage == 'locations'" />
        <NcAppNavigationItem
            :name="t('sfxonitam', 'Custom Fields')"
            @click="navigateToPage('customFieldGroups')"
            :active="currentPage == 'customFieldGroups' || currentPage == 'customFields'" />
    </NcAppNavigationList>
</template>