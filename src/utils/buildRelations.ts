import { translate as t } from '@nextcloud/l10n'
import * as services from '@/services/EntityServices'

/**
 * One field of an entity definition as delivered by the backend.
 * The property key is delivered as `propertyName` (newer) or `name` (older).
 */
export interface FieldDefinition {
    propertyName?: string
    name?: string
    label: string
    type: string
    requiredOnCreate?: boolean
    foreignEntity?: unknown
}

export type EntityDefinitions = Record<string, FieldDefinition[]>

/**
 * Optional binding of an entity to a dropdown in the editor.
 */
export interface DropdownBinding {
    selectTarget?: any
    optionsTarget?: any
    labelFields?: { fields: string[]; technique?: string; separator?: string }
}

export type DropdownBindings = Record<string, DropdownBinding>

/**
 * Headings of the add-record modals, keyed by entity name.
 *
 * t() has to be called with a string literal, otherwise the translationtool cannot find the text.
 * The functions make sure t() is evaluated when the modal is built and not at import time.
 * Entities that are not listed here fall back to the untranslated "Add <entityName>".
 */
const addEntityHeadings: Record<string, () => string> = {
    device: () => t('sfxonitam', 'Add Device'),
    deviceStatus: () => t('sfxonitam', 'Add Device Status'),
    deviceType: () => t('sfxonitam', 'Add Device Type'),
    itamUser: () => t('sfxonitam', 'Add User'),
    location: () => t('sfxonitam', 'Add Location'),
    manufacturer: () => t('sfxonitam', 'Add Manufacturer'),
    merchant: () => t('sfxonitam', 'Add Merchant'),
    position: () => t('sfxonitam', 'Add Position'),
    quantityUnit: () => t('sfxonitam', 'Add Quantity Unit'),
}

/** Heading of the add-record modal of an entity. Entities without an entry fall back to the untranslated "Add <entityName>". */
export function addEntityHeading(entityName: string): string {
    return addEntityHeadings[entityName]?.() ?? ('Add ' + entityName)
}

/**
 * Builds the relation configuration (add-record modal + dropdown binding) for every
 * entity in the given definitions.
 *
 * The save function of each add-record modal is resolved dynamically via
 * `<EntityName>Service.create<EntityName>` from `@/services/EntityServices`.
 * Entities without a registered service are skipped with a console warning.
 */
export function buildRelations(
    entityDefinitions: EntityDefinitions,
    dropdownBindings: DropdownBindings = {},
): Record<string, any> {
    const retval: Record<string, any> = {}

    for (const [entityName, entityDefinition] of Object.entries(entityDefinitions)) {
        const capitalizedEntityName = entityName.charAt(0).toUpperCase() + entityName.slice(1)
        const service = (services as Record<string, any>)[`${capitalizedEntityName}Service`]

        if (!service) {
            console.warn(
                `No service registered for entity "${entityName}" `
                + `(expected "${capitalizedEntityName}Service" in @/services/EntityServices)`,
            )
            continue
        }

        const fields = []

        for (const fieldDefinition of entityDefinition) {
            if (!fieldDefinition.requiredOnCreate && !fieldDefinition.foreignEntity) {
                continue
            }

            fields.push({
                fieldName: fieldDefinition.propertyName ?? fieldDefinition.name,
                // The label comes from the backend, so the translationtool cannot extract it.
                // It is only translated if the same text exists in the .po file (e.g. "Name").
                label: t('sfxonitam', fieldDefinition.label) + ':',
                sfxonType: fieldDefinition.type,
                type: fieldDefinition.foreignEntity ? null : fieldDefinition.type,
                value: fieldDefinition.foreignEntity ? null : '',
                foreignEntity: fieldDefinition.foreignEntity || null,
            })
        }

        const binding = dropdownBindings[entityName] ?? {}

        retval[entityName] = {
            addRecordModal: {
                heading: addEntityHeading(entityName),
                fields,
                saveFunction: service[`create${capitalizedEntityName}`],
            },
            selectTarget: binding.selectTarget ?? null,
            optionsTarget: binding.optionsTarget ?? null,
            labelFields: binding.labelFields ?? { fields: ['name'] },
        }
    }

    return retval
}