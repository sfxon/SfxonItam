/** Characters that are not allowed in a file name: control characters and / \ : * ? " < > | */
const FORBIDDEN_CHARACTERS = /[\u0000-\u001F\u007F\/\\:*?"<>|]/

export const MAX_FILE_NAME_LENGTH = 255

export type FileNameProblem = 'forbidden' | 'tooLong' | null

/** Extension including the dot ('.pdf'), or '' if the file name has none. */
export function extensionOf(fileName: string): string {
    const dot = fileName.lastIndexOf('.')

    return dot > 0 ? fileName.slice(dot) : ''
}

/**
 * Makes a document name usable as file name: forbidden characters become spaces, whitespace is collapsed,
 * spaces and dots at both ends are removed. Used while the file name still follows the document name.
 */
export function toSafeFileName(name: string): string {
    return name
        .replace(new RegExp(FORBIDDEN_CHARACTERS.source, 'g'), ' ')
        .replace(/\s+/g, ' ')
        .replace(/^[ .]+|[ .]+$/g, '')
}

/** Checks a name typed by the user. The length counts the extension, which is appended on the server. */
export function checkFileName(baseName: string, extension: string): FileNameProblem {
    if (FORBIDDEN_CHARACTERS.test(baseName)) {
        return 'forbidden'
    }

    if ((baseName + extension).length > MAX_FILE_NAME_LENGTH) {
        return 'tooLong'
    }

    return null
}
