<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import { translate as t } from '@nextcloud/l10n'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcContent from '@nextcloud/vue/components/NcContent'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import SfxonItamHeaderBc, { type BreadcrumbItem } from '@/components/SfxonItamHeaderBc'
import SfxonMainNavigation from '@/components/SfxonMainNavigation'

type PrincipalType = 'user' | 'group'

interface UserRef { uid: string, displayName: string }
interface GroupRef { id: string, displayName: string }
interface Principal { type: PrincipalType, id: string, displayName: string }
interface ModuleInfo { key: string, label: string }
interface Entry {
    principalType: PrincipalType
    principalId: string
    module: string
    canRead: boolean
    canWrite: boolean
    canDelete: boolean
}
interface StateResponse {
    configured: boolean
    currentUser: UserRef
    superadmins: UserRef[]
    principals: Principal[]
    entries: Entry[]
    modules: ModuleInfo[]
}
interface SelectOption { key: string, label: string, type: PrincipalType, id: string, displayName: string }

const BASE = '/apps/sfxonitam/permission'
const breadcrumbs = computed<BreadcrumbItem[]>(() => [{
    label: t('sfxonitam', 'Rights management'),
    link: generateUrl(BASE),
    forceIconText: true,
    disableDrop: true,
}])

const loading = ref(true)
const saving = ref(false)
const saved = ref(false)
const configured = ref(false)
const generalError = ref('')
const fieldErrors = ref<Record<string, string>>({})

const currentUser = ref<UserRef>({ uid: '', displayName: '' })
const superadmins = ref<UserRef[]>([])
const principals = ref<Principal[]>([])
const entries = ref<Entry[]>([])
const modules = ref<ModuleInfo[]>([])
const selectedKey = ref<string | null>(null)

const foundUsers = ref<UserRef[]>([])
const foundGroups = ref<GroupRef[]>([])
const searching = ref(false)
let searchTimer: number | undefined

const principalKey = (type: PrincipalType, id: string) => `${type}:${id}`
const selectedPrincipal = computed(() => principals.value.find((p) => principalKey(p.type, p.id) === selectedKey.value) ?? null)

const superadminOptions = computed<SelectOption[]>(() => foundUsers.value
    .filter((u) => !superadmins.value.some((s) => s.uid === u.uid))
    .map((u) => ({ key: principalKey('user', u.uid), label: u.displayName, type: 'user', id: u.uid, displayName: u.displayName })))

const principalOptions = computed<SelectOption[]>(() => [
    ...foundUsers.value.map((u): SelectOption => ({
        key: principalKey('user', u.uid), label: `${u.displayName} (${t('sfxonitam', 'User')})`, type: 'user', id: u.uid, displayName: u.displayName,
    })),
    ...foundGroups.value.map((g): SelectOption => ({
        key: principalKey('group', g.id), label: `${g.displayName} (${t('sfxonitam', 'Group')})`, type: 'group', id: g.id, displayName: g.displayName,
    })),
].filter((o) => !principals.value.some((p) => principalKey(p.type, p.id) === o.key)))

async function load() {
    loading.value = true
    try {
        const { data } = await axios.get<StateResponse>(generateUrl(`${BASE}/state`))
        configured.value = data.configured
        currentUser.value = data.currentUser
        superadmins.value = data.superadmins
        principals.value = data.principals
        entries.value = data.entries
        modules.value = data.modules
        selectedKey.value = data.principals[0] ? principalKey(data.principals[0].type, data.principals[0].id) : null
    } catch {
        generalError.value = t('sfxonitam', 'Error on loading the rights.')
    } finally {
        loading.value = false
    }
}

function onSearch(query: string) {
    window.clearTimeout(searchTimer)
    searchTimer = window.setTimeout(() => runSearch(query), 250)
}

async function runSearch(query: string) {
    searching.value = true
    try {
        const { data } = await axios.get<{ users: UserRef[], groups: GroupRef[] }>(
            generateUrl(`${BASE}/principals`),
            { params: { search: query } },
        )
        foundUsers.value = data.users
        foundGroups.value = data.groups
    } finally {
        searching.value = false
    }
}

function addSuperadmin(option: SelectOption | null) {
    if (option) {
        superadmins.value.push({ uid: option.id, displayName: option.displayName })
    }
}

function removeSuperadmin(uid: string) {
    // Self-protection (the server checks this as well).
    if (uid !== currentUser.value.uid) {
        superadmins.value = superadmins.value.filter((s) => s.uid !== uid)
    }
}

function addPrincipal(option: SelectOption | null) {
    if (option) {
        principals.value.push({ type: option.type, id: option.id, displayName: option.displayName })
        selectedKey.value = option.key
    }
}

function removePrincipal(principal: Principal) {
    entries.value = entries.value.filter((e) => !(e.principalType === principal.type && e.principalId === principal.id))
    principals.value = principals.value.filter((p) => p !== principal)
    if (selectedKey.value === principalKey(principal.type, principal.id)) {
        selectedKey.value = principals.value[0] ? principalKey(principals.value[0].type, principals.value[0].id) : null
    }
}

function entryOf(module: string): Entry | undefined {
    const p = selectedPrincipal.value
    return p ? entries.value.find((e) => e.principalType === p.type && e.principalId === p.id && e.module === module) : undefined
}

type Flag = 'canRead' | 'canWrite' | 'canDelete'

function setFlag(module: string, flag: Flag, value: boolean) {
    const p = selectedPrincipal.value
    if (!p) {
        return
    }
    let entry = entryOf(module)
    if (!entry) {
        entry = { principalType: p.type, principalId: p.id, module, canRead: false, canWrite: false, canDelete: false }
        entries.value.push(entry)
    }
    entry[flag] = value
    // write and delete imply read; without read there is neither write nor delete.
    if (value && flag !== 'canRead') {
        entry.canRead = true
    }
    if (!value && flag === 'canRead') {
        entry.canWrite = false
        entry.canDelete = false
    }
}

function onToggle(module: string, flag: Flag, event: Event) {
    setFlag(module, flag, (event.target as HTMLInputElement).checked)
}

async function save() {
    saving.value = true
    saved.value = false
    generalError.value = ''
    fieldErrors.value = {}
    try {
        await axios.post(generateUrl(`${BASE}/save`), {
            superadmins: superadmins.value.map((s) => s.uid),
            entries: entries.value.filter((e) => e.canRead),
        })
        configured.value = true
        saved.value = true
        window.setTimeout(() => { saved.value = false }, 4000)
    } catch (error: any) {
        const errors = error?.response?.data?.errors
        if (errors && typeof errors === 'object') {
            fieldErrors.value = errors
        } else {
            generalError.value = error?.response?.data?.message ?? t('sfxonitam', 'Error on saving the rights.')
        }
    } finally {
        saving.value = false
    }
}

onMounted(load)
</script>

<template>
    <NcContent app-name="sfxonitampermission">
        <NcAppNavigation>
            <SfxonMainNavigation :currentPage="'permissions'" />
        </NcAppNavigation>

        <NcAppContent>
            <SfxonItamHeaderBc :breadcrumbs="breadcrumbs" />

            <div class="sfxon-perm">
                <NcLoadingIcon v-if="loading" :size="32" />

                <template v-else>
                    <NcNoteCard v-if="generalError" type="error">{{ generalError }}</NcNoteCard>
                    <NcNoteCard v-if="saved" type="success">{{ t('sfxonitam', 'The rights have been saved.') }}</NcNoteCard>
                    <NcNoteCard v-if="!configured" type="info">
                        {{ t('sfxonitam', 'The rights system has not been set up yet. Until you save for the first time, only Nextcloud administrators can use IT Assets. Please define at least one superadmin; you are already suggested.') }}
                    </NcNoteCard>

                    <section class="sfxon-perm__section">
                        <h3>{{ t('sfxonitam', 'Superadmins') }}</h3>
                        <p class="sfxon-perm__hint">
                            {{ t('sfxonitam', 'Superadmins can use all functions and manage the rights. You cannot remove yourself.') }}
                        </p>
                        <NcNoteCard v-if="fieldErrors.superadmins" type="error">{{ fieldErrors.superadmins }}</NcNoteCard>

                        <ul class="sfxon-perm__list">
                            <li v-for="admin in superadmins" :key="admin.uid">
                                <span>
                                    {{ admin.displayName }}
                                    <em v-if="admin.uid === currentUser.uid">({{ t('sfxonitam', 'You') }})</em>
                                </span>
                                <NcButton
                                    variant="tertiary"
                                    :disabled="admin.uid === currentUser.uid"
                                    :aria-label="t('sfxonitam', 'Remove {name}', { name: admin.displayName })"
                                    @click="removeSuperadmin(admin.uid)"
                                >
                                    {{ t('sfxonitam', 'Remove') }}
                                </NcButton>
                            </li>
                        </ul>

                        <NcSelect
                            class="sfxon-perm__select"
                            :model-value="null"
                            :options="superadminOptions"
                            :filterable="false"
                            :loading="searching"
                            :input-label="t('sfxonitam', 'Add superadmin')"
                            @open="runSearch('')"
                            @search="onSearch"
                            @update:model-value="addSuperadmin"
                        />
                    </section>

                    <section class="sfxon-perm__section">
                        <h3>{{ t('sfxonitam', 'Rights') }}</h3>
                        <p class="sfxon-perm__hint">
                            {{ t('sfxonitam', 'Once the rights system is set up, Nextcloud administrators get no special treatment: they only have the rights granted to them or their groups.') }}
                        </p>
                        <NcNoteCard v-if="fieldErrors.entries" type="error">{{ fieldErrors.entries }}</NcNoteCard>

                        <NcSelect
                            class="sfxon-perm__select"
                            :model-value="null"
                            :options="principalOptions"
                            :filterable="false"
                            :loading="searching"
                            :input-label="t('sfxonitam', 'Add user or group')"
                            @open="runSearch('')"
                            @search="onSearch"
                            @update:model-value="addPrincipal"
                        />

                        <p v-if="principals.length === 0" class="sfxon-perm__hint">
                            {{ t('sfxonitam', 'No users or groups have rights yet.') }}
                        </p>

                        <div v-else class="sfxon-perm__columns">
                            <ul class="sfxon-perm__principals">
                                <li
                                    v-for="principal in principals"
                                    :key="principalKey(principal.type, principal.id)"
                                    :class="{ 'is-selected': principalKey(principal.type, principal.id) === selectedKey }"
                                >
                                    <button type="button" class="sfxon-perm__principal" @click="selectedKey = principalKey(principal.type, principal.id)">
                                        {{ principal.displayName }}
                                        <small>{{ principal.type === 'group' ? t('sfxonitam', 'Group') : t('sfxonitam', 'User') }}</small>
                                    </button>
                                    <NcButton
                                        variant="tertiary"
                                        :aria-label="t('sfxonitam', 'Remove {name}', { name: principal.displayName })"
                                        @click="removePrincipal(principal)"
                                    >
                                        {{ t('sfxonitam', 'Remove') }}
                                    </NcButton>
                                </li>
                            </ul>

                            <table v-if="selectedPrincipal" class="sfxon-perm__matrix">
                                <caption>{{ t('sfxonitam', 'Rights of {name}', { name: selectedPrincipal.displayName }) }}</caption>
                                <thead>
                                    <tr>
                                        <th>{{ t('sfxonitam', 'Module') }}</th>
                                        <th>{{ t('sfxonitam', 'Read') }}</th>
                                        <th>{{ t('sfxonitam', 'Create/Edit') }}</th>
                                        <th>{{ t('sfxonitam', 'Delete') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="module in modules" :key="module.key">
                                        <td>{{ module.label }}</td>
                                        <td>
                                            <input type="checkbox" :aria-label="`${module.label}: ${t('sfxonitam', 'Read')}`"
                                                :checked="entryOf(module.key)?.canRead ?? false"
                                                @change="onToggle(module.key, 'canRead', $event)">
                                        </td>
                                        <td>
                                            <input type="checkbox" :aria-label="`${module.label}: ${t('sfxonitam', 'Create/Edit')}`"
                                                :checked="entryOf(module.key)?.canWrite ?? false"
                                                @change="onToggle(module.key, 'canWrite', $event)">
                                        </td>
                                        <td>
                                            <input type="checkbox" :aria-label="`${module.label}: ${t('sfxonitam', 'Delete')}`"
                                                :checked="entryOf(module.key)?.canDelete ?? false"
                                                @change="onToggle(module.key, 'canDelete', $event)">
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <NcButton variant="primary" :disabled="saving" @click="save">
                        {{ t('sfxonitam', 'Save') }}
                    </NcButton>
                </template>
            </div>
        </NcAppContent>
    </NcContent>
</template>

<style scoped>
.sfxon-perm {
    max-width: 960px;
    padding: 16px 24px 48px;
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.sfxon-perm__hint {
    color: var(--color-text-maxcontrast);
    margin-bottom: 8px;
}
.sfxon-perm__list,
.sfxon-perm__principals {
    list-style: none;
    padding: 0;
    margin: 0 0 12px;
}
.sfxon-perm__list li,
.sfxon-perm__principals li {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.sfxon-perm__select {
    max-width: 420px;
    margin-bottom: 12px;
}
.sfxon-perm__columns {
    display: flex;
    gap: 32px;
    align-items: flex-start;
    flex-wrap: wrap;
}
.sfxon-perm__principals {
    min-width: 260px;
}
.sfxon-perm__principals li.is-selected {
    background: var(--color-background-hover);
    border-radius: var(--border-radius-element, 8px);
}
.sfxon-perm__principal {
    flex: 1;
    text-align: left;
    background: none;
    border: none;
    padding: 8px 12px;
    cursor: pointer;
    color: inherit;
}
.sfxon-perm__principal small {
    display: block;
    color: var(--color-text-maxcontrast);
}
.sfxon-perm__matrix {
    border-collapse: collapse;
    flex: 1;
    min-width: 340px;
}
.sfxon-perm__matrix caption {
    text-align: left;
    font-weight: bold;
    padding-bottom: 8px;
}
.sfxon-perm__matrix th,
.sfxon-perm__matrix td {
    padding: 6px 12px;
    text-align: center;
    border-bottom: 1px solid var(--color-border);
}
.sfxon-perm__matrix th:first-child,
.sfxon-perm__matrix td:first-child {
    text-align: left;
}
</style>
