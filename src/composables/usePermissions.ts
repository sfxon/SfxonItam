import { loadState } from '@nextcloud/initial-state'

export interface ModulePermissions {
    read: boolean
    write: boolean
    delete: boolean
}

interface PermissionState {
    isSuperadmin: boolean
    canManage: boolean
    modules: Record<string, ModulePermissions>
    /** URL route of an entity (EntityDefinition::$route) => permission module key */
    moduleByRoute: Record<string, string>
    /** module key => label, for texts like "No read permission for ..." */
    moduleLabels: Record<string, string>
    /** foreign key property => module key it points to. Comes from the field definitions on the server. */
    fieldTargets: Record<string, string>
    /** Only on list/editor pages, from the controller of the page's entity. */
    entity?: { key: string, lockedFilters: string[] } | null
}

const state = loadState<PermissionState>('sfxonitam', 'permissions', {
    isSuperadmin: false,
    canManage: false,
    modules: {},
    moduleByRoute: {},
    moduleLabels: {},
    fieldTargets: {},
    entity: null,
})

const ALL: ModulePermissions = { read: true, write: true, delete: true }

/**
 * Everything here only shows or hides UI elements. The server checks every request on its own,
 * so an unknown module/route is NOT hidden (hiding would only hurt, protection comes from the server).
 */
export function canManagePermissions(): boolean {
    return state.canManage
}

export function canReadModule(module: string): boolean {
    return (state.modules[module] ?? ALL).read
}

export function canReadRoute(route: string): boolean {
    const module = state.moduleByRoute[route]
    return module === undefined ? true : canReadModule(module)
}

/** Rights of the current user for a module key (e.g. 'custom_field'). */
export function usePermissions(module: string) {
    return toApi(state.modules[module] ?? ALL)
}

/** Rights of the current user for an entity, addressed by its URL route (e.g. 'location', 'device'). */
export function usePermissionsByRoute(route: string) {
    const module = state.moduleByRoute[route]
    return toApi(module === undefined ? ALL : (state.modules[module] ?? ALL))
}

function toApi(perms: ModulePermissions) {
    return {
        canRead: perms.read,
        canWrite: perms.write,
        canDelete: perms.delete,
        isSuperadmin: state.isSuperadmin,
        canManagePermissions: state.canManage,
    }
}

/**
 * Foreign keys: the server tells which module a property points to (fieldTargets, from the field definitions),
 * the frontend does not derive it from names. Unknown properties (e.g. imageFileId) are no module and stay readable.
 * A target without read right is shown as locked (SfxonNoAccess) and never loaded.
 */
export function relationTargetOf(property: string): string | undefined {
    return state.fieldTargets?.[property]
}

export function isEntityReadable(entity: string): boolean {
    const perms = state.modules[entity]
    return perms === undefined ? true : perms.read
}

/** entity: the module the list view names for this column (relatedEntityOf); otherwise the server's field target. */
/** Write right on a module; used e.g. to offer "add new record" next to a select only if the user may create it. */
export function isEntityWritable(entity: string): boolean {
    const perms = state.modules[entity]
    return perms === undefined ? true : perms.write
}

export function isRelationLocked(property: string, entity?: string): boolean {
    const target = entity ?? relationTargetOf(property)
    return target !== undefined && !isEntityReadable(target)
}

export function entityLabel(entity: string): string {
    return state.moduleLabels?.[entity] ?? entity
}

/**
 * Filters of the list that are locked for this user (the controller decides: filters by locked foreign keys, filters
 * that work through a table of an unreadable module, custom foreign key fields). Keys like 'deviceStatusId',
 * 'purchaseDate' or 'custom.owner'.
 */
export function isFilterLocked(key: string): boolean {
    return state.entity?.lockedFilters?.includes(key) ?? false
}
