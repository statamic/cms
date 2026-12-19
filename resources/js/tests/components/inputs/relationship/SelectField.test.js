import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, test, vi } from 'vitest';

globalThis.__ = (key) => key;

import { data_get } from '@/bootstrap/globals.js';
globalThis.data_get = data_get;

import SelectField from '@/components/inputs/relationship/SelectField.vue';

const stubs = {
    Combobox: true,
    StatusIndicator: true,
};

function mountSelectField({ items = [], config = {} } = {}) {
    return mount(SelectField, {
        props: {
            items,
            url: '/test/select-field',
            config,
        },
        global: {
            mocks: {
                $axios: { get: () => Promise.resolve({ data: { data: [] } }) },
            },
            stubs,
        },
    });
}

describe('SelectField comboboxOptions', () => {
    test('includes a selected item missing from the fetched options list', () => {
        const wrapper = mountSelectField({ items: [{ id: 'tags::bob', title: 'Bob' }] });

        expect(wrapper.vm.comboboxOptions).toContainEqual({ id: 'tags::bob', title: 'Bob' });

        wrapper.unmount();
    });

    test('does not duplicate an item already present in the fetched options list', async () => {
        const wrapper = mountSelectField({ items: [{ id: '1', title: 'One' }] });
        await wrapper.setData({ options: [{ id: '1', title: 'One' }] });

        expect(wrapper.vm.comboboxOptions).toEqual([{ id: '1', title: 'One' }]);

        wrapper.unmount();
    });
});

describe('SelectField options', () => {
    const options = [{ id: '1', title: 'One' }];

    function mountWithAxios(url, get, props = {}) {
        return mount(SelectField, {
            props: { items: [], url, config: {}, ...props },
            global: { mocks: { $axios: { get } }, stubs },
        });
    }

    function respondAfterAbortCheck() {
        return vi.fn((url, { signal }) => {
            return new Promise((resolve, reject) => {
                setTimeout(() => {
                    if (signal.aborted) return reject(Object.assign(new Error('canceled'), { __CANCEL__: true }));
                    resolve({ data: { data: options } });
                });
            });
        });
    }

    test('reuses options fetched by an earlier field with the same config', async () => {
        const get = vi.fn(() => Promise.resolve({ data: { data: options } }));

        const first = mountWithAxios('/test/reuse', get);
        await flushPromises();
        const second = mountWithAxios('/test/reuse', get);
        await flushPromises();

        expect(get).toHaveBeenCalledTimes(1);
        expect(second.vm.options).toEqual(options);

        first.unmount();
        second.unmount();
    });

    test('still loads options when the field that started the request unmounts', async () => {
        const get = respondAfterAbortCheck();

        const first = mountWithAxios('/test/unmount', get);
        const second = mountWithAxios('/test/unmount', get);
        first.unmount();
        await new Promise((resolve) => setTimeout(resolve));
        await flushPromises();

        expect(get).toHaveBeenCalledTimes(1);
        expect(second.vm.options).toEqual(options);

        second.unmount();
    });

    /** @see https://github.com/statamic/cms/issues/16270 */
    test('still loads options when a navigation is cancelled', async () => {
        const get = respondAfterAbortCheck();

        const wrapper = mountWithAxios('/test/cancelled-navigation', get);
        document.dispatchEvent(new CustomEvent('inertia:before', { cancelable: true }));
        await new Promise((resolve) => setTimeout(resolve));
        await flushPromises();

        expect(wrapper.vm.options).toEqual(options);

        wrapper.unmount();
    });

    async function mountAndSettle(url, get, props = {}) {
        const wrapper = mountWithAxios(url, get, props);
        await flushPromises();
        return wrapper;
    }

    test('fetches options again after navigating', async () => {
        const get = vi.fn(() => Promise.resolve({ data: { data: options } }));

        (await mountAndSettle('/test/navigation', get)).unmount();
        (await mountAndSettle('/test/navigation', get)).unmount();
        expect(get).toHaveBeenCalledTimes(1);

        document.dispatchEvent(new CustomEvent('inertia:start'));
        (await mountAndSettle('/test/navigation', get)).unmount();
        expect(get).toHaveBeenCalledTimes(2);
    });

    test('fetches options again after going back or forward', async () => {
        const get = vi.fn(() => Promise.resolve({ data: { data: options } }));

        (await mountAndSettle('/test/history', get)).unmount();
        window.dispatchEvent(new PopStateEvent('popstate'));
        (await mountAndSettle('/test/history', get)).unmount();

        expect(get).toHaveBeenCalledTimes(2);
    });

    test('fetches options again once a selected item is missing from them', async () => {
        const get = vi.fn(() => Promise.resolve({ data: { data: options } }));

        const first = await mountAndSettle('/test/new-item', get);
        await first.setProps({ items: [{ id: 'tags::foo', title: 'foo' }] });
        (await mountAndSettle('/test/new-item', get)).unmount();

        expect(get).toHaveBeenCalledTimes(2);

        first.unmount();
    });

    test('fetches options again after switching sites and back', async () => {
        const get = vi.fn(() => Promise.resolve({ data: { data: options } }));

        const wrapper = await mountAndSettle('/test/sites', get, { site: 'en' });
        await wrapper.setProps({ site: 'fr' });
        await flushPromises();
        await wrapper.setProps({ site: 'en' });
        await flushPromises();

        expect(get).toHaveBeenCalledTimes(3);

        wrapper.unmount();
    });
});

describe('SelectField searchKeys', () => {
    test('searches by title and email for the users fieldtype', () => {
        const wrapper = mountSelectField({ config: { type: 'users' } });

        expect(wrapper.vm.searchKeys).toEqual(['title', 'email']);

        wrapper.unmount();
    });

    test('is null for other relationship fieldtypes', () => {
        const wrapper = mountSelectField({ config: { type: 'entries' } });

        expect(wrapper.vm.searchKeys).toBeNull();

        wrapper.unmount();
    });
});
