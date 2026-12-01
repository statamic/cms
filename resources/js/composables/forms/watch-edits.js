import { watch } from 'vue';

/**
 * Runs the callback when a value on the item being inspected changes.
 *
 * Switching the inspector to a different item (another page, section or fieldset)
 * changes the value too, but that isn't an edit, so it's ignored. Otherwise just
 * clicking between items would mark the form as having unsaved changes.
 */
export function watchEdits(item, value, callback, options = {}) {
    return watch(
        () => [item.value?._id, value()],
        ([id], [previousId] = []) => {
            if (id === previousId) callback();
        },
        options,
    );
}
