import { expect, test, vi } from 'vitest';
import { nextTick, ref } from 'vue';
import { watchEdits } from '@/composables/forms/watch-edits';

test('runs when the inspected item changes, but not when switching to another item', async () => {
    const first = { _id: 'first', display: 'One', rules: [] };
    const second = { _id: 'second', display: 'Two', rules: [] };
    const item = ref(first);
    const callback = vi.fn();

    watchEdits(item, () => item.value.display, callback);

    item.value = second;
    await nextTick();
    expect(callback).not.toHaveBeenCalled();

    item.value.display = 'Two, renamed';
    await nextTick();
    expect(callback).toHaveBeenCalledTimes(1);
});

test('can watch nested values deeply', async () => {
    const item = ref({ _id: 'page', rules: [] });
    const callback = vi.fn();

    watchEdits(item, () => item.value.rules, callback, { deep: true });

    item.value.rules.push({ destination: 'next' });
    await nextTick();
    expect(callback).toHaveBeenCalledTimes(1);
});
