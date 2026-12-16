/**
 * Whether a drag event carries files from outside the browser, rather than an asset or folder being moved.
 */
export function isFileDrag(event) {
    return Array.from(event.dataTransfer?.types ?? []).includes('Files');
}
