import { mount, flushPromises } from '@vue/test-utils';
import { describe, expect, test, vi } from 'vitest';

globalThis.__ = (key) => key;

import RelationshipInput from '@/components/inputs/relationship/RelationshipInput.vue';

const stubs = {
    RelationshipSelectField: true,
    ItemSelector: true,
    CreateButton: true,
    RelatedItem: true,
    Button: true,
    Icon: true,
    Stack: true,
};

function deferred() {
    let resolve, reject;
    const promise = new Promise((res, rej) => {
        resolve = res;
        reject = rej;
    });
    return { promise, resolve, reject };
}

function signalAwareDeferred() {
    const d = deferred();
    return {
        promise: d.promise,
        resolve: d.resolve,
        reject: d.reject,
        attach(signal) {
            if (!signal) return;
            signal.addEventListener('abort', () => {
                const err = new Error('canceled');
                err.__CANCEL__ = true;
                d.reject(err);
            });
        },
    };
}

function mountInput({ axiosPost, itemDataUrl, site = 'default' }) {
    return mount(RelationshipInput, {
        props: {
            value: [],
            data: [],
            config: { type: 'entries' },
            itemDataUrl,
            site,
            selectionsUrl: '/api/selections',
            filtersUrl: '/api/filters',
            mode: 'default',
        },
        global: {
            mocks: {
                $axios: { post: axiosPost },
                $progress: { loading: () => {} },
            },
            stubs,
        },
    });
}

describe('RelationshipInput in-flight request deduplication', () => {
    test('shares a single request across instances with the same selections', async () => {
        const d = deferred();
        const post = vi.fn(() => d.promise);

        const a = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-same' });
        const b = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-same' });

        a.vm.getDataForSelections(['1', '2']);
        b.vm.getDataForSelections(['1', '2']);

        await flushPromises();
        expect(post).toHaveBeenCalledTimes(1);

        d.resolve({ data: { data: [{ id: '1' }, { id: '2' }] } });
        await flushPromises();

        expect(a.emitted('item-data-updated')).toBeTruthy();
        expect(b.emitted('item-data-updated')).toBeTruthy();

        a.unmount();
        b.unmount();
    });

    test('cache key is order-insensitive across instances', async () => {
        const d = deferred();
        const post = vi.fn(() => d.promise);

        const a = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-order' });
        const b = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-order' });

        a.vm.getDataForSelections(['1', '2']);
        b.vm.getDataForSelections(['2', '1']);

        await flushPromises();
        expect(post).toHaveBeenCalledTimes(1);

        d.resolve({ data: { data: [] } });
        await flushPromises();

        a.unmount();
        b.unmount();
    });

    test('different selections each fire their own request', async () => {
        const d1 = deferred();
        const d2 = deferred();
        const post = vi.fn().mockReturnValueOnce(d1.promise).mockReturnValueOnce(d2.promise);

        const a = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-different' });
        const b = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-different' });

        a.vm.getDataForSelections(['1']);
        b.vm.getDataForSelections(['2']);

        await flushPromises();
        expect(post).toHaveBeenCalledTimes(2);

        d1.resolve({ data: { data: [] } });
        d2.resolve({ data: { data: [] } });
        await flushPromises();

        a.unmount();
        b.unmount();
    });

    test('different sites with the same selections each fire their own request', async () => {
        const d1 = deferred();
        const d2 = deferred();
        const post = vi.fn().mockReturnValueOnce(d1.promise).mockReturnValueOnce(d2.promise);

        const a = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-sites', site: 'en' });
        const b = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-sites', site: 'fr' });

        a.vm.getDataForSelections(['1']);
        b.vm.getDataForSelections(['1']);

        await flushPromises();
        expect(post).toHaveBeenCalledTimes(2);

        d1.resolve({ data: { data: [] } });
        d2.resolve({ data: { data: [] } });
        await flushPromises();

        a.unmount();
        b.unmount();
    });

    test('leader changing selections mid-flight does not abort the shared request for followers', async () => {
        const d1 = signalAwareDeferred();
        const d2 = signalAwareDeferred();
        const post = vi.fn((url, body, config) => {
            const next = post.mock.calls.length === 1 ? d1 : d2;
            next.attach(config?.signal);
            return next.promise;
        });

        const a = mountInput({ axiosPost: post, itemDataUrl: '/test/leader-changes' });
        const b = mountInput({ axiosPost: post, itemDataUrl: '/test/leader-changes' });

        a.vm.getDataForSelections(['1']);
        b.vm.getDataForSelections(['1']);
        await flushPromises();
        expect(post).toHaveBeenCalledTimes(1);

        a.vm.getDataForSelections(['2']);
        await flushPromises();
        expect(post).toHaveBeenCalledTimes(2);

        d1.resolve({ data: { data: [{ id: '1' }] } });
        await flushPromises();
        expect(b.emitted('item-data-updated')).toBeTruthy();
        expect(b.emitted('item-data-updated')[0]).toEqual([[{ id: '1' }]]);

        d2.resolve({ data: { data: [{ id: '2' }] } });
        await flushPromises();
        expect(a.emitted('item-data-updated')).toBeTruthy();
        expect(a.emitted('item-data-updated').at(-1)).toEqual([[{ id: '2' }]]);

        a.unmount();
        b.unmount();
    });

    test('aborts the shared request when the last subscriber detaches', async () => {
        const d = signalAwareDeferred();
        const post = vi.fn((url, body, config) => {
            d.attach(config?.signal);
            return d.promise;
        });

        const a = mountInput({ axiosPost: post, itemDataUrl: '/test/abort-last' });
        const b = mountInput({ axiosPost: post, itemDataUrl: '/test/abort-last' });

        a.vm.getDataForSelections(['1']);
        b.vm.getDataForSelections(['1']);
        await flushPromises();
        expect(post).toHaveBeenCalledTimes(1);

        a.unmount();
        await flushPromises();

        b.unmount();
        await flushPromises();

        await expect(d.promise).rejects.toMatchObject({ __CANCEL__: true });
    });

    test('cache entry clears after settle so a later identical request fires fresh', async () => {
        const d1 = deferred();
        const d2 = deferred();
        const post = vi.fn().mockReturnValueOnce(d1.promise).mockReturnValueOnce(d2.promise);

        const a = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-cleanup' });
        a.vm.getDataForSelections(['1']);
        await flushPromises();
        expect(post).toHaveBeenCalledTimes(1);

        d1.resolve({ data: { data: [] } });
        await flushPromises();

        const b = mountInput({ axiosPost: post, itemDataUrl: '/test/dedup-cleanup' });
        b.vm.getDataForSelections(['1']);
        await flushPromises();
        expect(post).toHaveBeenCalledTimes(2);

        d2.resolve({ data: { data: [] } });
        await flushPromises();

        a.unmount();
        b.unmount();
    });

    /** @see https://github.com/statamic/cms/issues/16270 */
    test('still loads item data when a navigation is cancelled', async () => {
        const d = signalAwareDeferred();
        const post = vi.fn((url, body, config) => {
            d.attach(config?.signal);
            return d.promise;
        });

        const input = mountInput({ axiosPost: post, itemDataUrl: '/test/cancelled-navigation' });
        input.vm.getDataForSelections(['1']);
        document.dispatchEvent(new CustomEvent('inertia:before', { cancelable: true }));
        d.resolve({ data: { data: [{ id: '1' }] } });
        await flushPromises();

        expect(input.emitted('item-data-updated')).toEqual([[[{ id: '1' }]]]);

        input.unmount();
    });
});

describe('RelationshipInput refetches item data for unresolved values', () => {
    test('fetches item data when the value prop changes to include an id with no matching data', async () => {
        const d = deferred();
        const post = vi.fn(() => d.promise);

        const wrapper = mountInput({ axiosPost: post, itemDataUrl: '/test/stale-value' });
        await flushPromises();

        await wrapper.setProps({ value: ['taxonomy::bob'] });
        await flushPromises();

        expect(post).toHaveBeenCalledWith(
            '/test/stale-value',
            { site: 'default', selections: ['taxonomy::bob'] },
            expect.anything(),
        );

        d.resolve({ data: { data: [] } });
        await flushPromises();

        wrapper.unmount();
    });

    test('does not refetch when the new value is already covered by existing data', async () => {
        const post = vi.fn(() => Promise.resolve({ data: { data: [] } }));

        const wrapper = mountInput({ axiosPost: post, itemDataUrl: '/test/stale-value-known' });
        await flushPromises();

        await wrapper.setProps({ data: [{ id: '1', title: 'One' }], value: ['1'] });
        await flushPromises();

        expect(post).not.toHaveBeenCalled();

        wrapper.unmount();
    });
});
