import { inject, provide } from 'vue'
import type { InjectionKey } from 'vue'

const READONLY_KEY: InjectionKey<boolean> = Symbol('sfxonEditorReadonly')

/**
 * Called once in an editor view: every Sfxon form component below it (inputs, selects, date picker, image and icon
 * selectors, custom fields) is then locked, without having to pass a prop to each single field.
 */
export function provideEditorReadonly(readonly: boolean): void {
    provide(READONLY_KEY, readonly)
}

/** Used by the form components: true if the surrounding editor is read-only. Defaults to false outside an editor. */
export function useEditorReadonly(): boolean {
    return inject(READONLY_KEY, false)
}
