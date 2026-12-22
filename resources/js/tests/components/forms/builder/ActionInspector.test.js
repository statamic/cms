import { mount } from '@vue/test-utils';
import { expect, test, vi } from 'vitest';
import { ref } from 'vue';
import ActionInspector from '@/components/forms/builder/ActionInspector.vue';

const fieldsets = {
    details: {
        handle: 'details',
        fields: [{ handle: 'company', type: 'inline', fieldtype: 'text', icon: 'text', config: { type: 'text', display: 'Company' } }],
    },
};

vi.mock('@inertiajs/vue3', async (importOriginal) => ({ ...(await importOriginal()), usePage: () => ({ props: { fieldsets } }) }));

const context = {};
vi.mock('@/pages/forms/Builder.vue', () => ({ injectBuilderContext: () => context }));

globalThis.__ = (key) => key;

test('fields from linked fieldsets are suggested for page rules with their prefix', () => {
    const page = {
        _id: 'first',
        rules: [],
        sections: [
            {
                fields: [
                    { _id: 'name-id', handle: 'name', type: 'inline', fieldtype: 'text', icon: 'text', config: { type: 'text', display: 'Name' } },
                    { _id: 'import-id', type: 'import', fieldset: 'details', prefix: 'work_' },
                    { _id: 'placeholder-id', type: 'link_fields' },
                ],
            },
        ],
    };

    Object.assign(context, {
        dirty: vi.fn(),
        fieldtypes: [],
        inspecting: ref(page),
        pages: ref([page, { _id: 'second', rules: [], sections: [] }]),
    });

    const wrapper = mount(ActionInspector, { shallow: true });

    expect(wrapper.vm.suggestableConditionFields.map((f) => f.handle)).toEqual(['name', 'work_company']);
});

test('opens on the default tab, falling back to Settings on the last page', () => {
    const first = { _id: 'first', rules: [], sections: [] };
    const last = { _id: 'last', rules: [], sections: [] };
    const mountFor = (page) => {
        Object.assign(context, { dirty: vi.fn(), fieldtypes: [], inspecting: ref(page), pages: ref([first, last]) });

        return mount(ActionInspector, { shallow: true, props: { defaultTab: 'logic' } });
    };

    expect(mountFor(first).vm.activeTab).toBe('logic');
    expect(mountFor(last).vm.activeTab).toBe('settings');
});
