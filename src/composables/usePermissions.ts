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
}

const state = loadState<PermissionState>('sfxonitam', 'permissions', {
    isSuperadmin: false,
    canManage: false,
    modules: {},
    moduleByRoute: {},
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
