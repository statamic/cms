import { mount } from '@vue/test-utils';
import { expect, test } from 'vitest';
import { h } from 'vue';
import * as Globals from '@/bootstrap/globals';
import RevealerFieldtype from '@/components/fieldtypes/RevealerFieldtype.vue';
import Container from '@/components/ui/Publish/Container.vue';
import Fields from '@/components/ui/Publish/Fields.vue';
import FieldsProvider from '@/components/ui/Publish/FieldsProvider.vue';

Object.keys(Globals).forEach((fn) => (window[fn] = Globals[fn]));
window.__ = (key) => key;

const TextFieldtype = {
    props: ['handle'],
    template: '<div :data-field="handle" />',
};

const fieldtypes = {
    'text-fieldtype': TextFieldtype,
    'revealer-fieldtype': RevealerFieldtype,
};

window.Statamic = {
    $app: { component: (name) => fieldtypes[name] },
    $config: {
        get: (key) => (key === 'sites' ? [{ handle: 'default', direction: 'ltr' }] : undefined),
    },
    $dirty: { has: () => false, add: () => {}, remove: () => {} },
    $events: { $emit: () => {} },
};

const settle = () => new Promise((resolve) => setTimeout(resolve));

async function mountFields(fields, values, fieldPathPrefix) {
    const wrapper = mount(Container, {
        attachTo: document.body,
        props: {
            blueprint: { tabs: [] },
            modelValue: values,
            site: 'default',
        },
        global: {
            components: fieldtypes,
            mocks: { __: window.__ },
        },
        slots: {
            default: () => h(FieldsProvider, { fields, fieldPathPrefix }, () => h(Fields)),
        },
    });

    await settle();

    return wrapper;
}

async function setValues(wrapper, values) {
    await wrapper.setProps({ modelValue: values });
    await settle();
}

const visibleFields = (wrapper) =>
    wrapper
        .findAll('[data-field]')
        .filter((field) => field.isVisible())
        .map((field) => field.attributes('data-field'));

const chain = [
    { handle: 'one', type: 'text' },
    { handle: 'two', type: 'text', if: { one: 'equals true' } },
    { handle: 'three', type: 'text', if: { two: 'not empty' } },
    { handle: 'four', type: 'text', if: { three: 'not empty' } },
];

test('hiding a field hides the fields that depend on it', async () => {
    const wrapper = await mountFields(chain, { one: true, two: 'a', three: 'b', four: 'c' });

    expect(visibleFields(wrapper)).toEqual(['one', 'two', 'three', 'four']);

    await setValues(wrapper, { one: false, two: 'a', three: 'b', four: 'c' });

    expect(visibleFields(wrapper)).toEqual(['one']);
    expect(wrapper.vm.visibleValues).toEqual({ one: false });

    await setValues(wrapper, { one: true, two: 'a', three: 'b', four: 'c' });

    expect(visibleFields(wrapper)).toEqual(['one', 'two', 'three', 'four']);
    expect(wrapper.vm.visibleValues).toEqual({ one: true, two: 'a', three: 'b', four: 'c' });
});

test('hiding a nested field hides the fields that depend on it', async () => {
    const wrapper = await mountFields(chain, { group: { one: true, two: 'a', three: 'b' } }, 'group');

    expect(visibleFields(wrapper)).toEqual(['one', 'two', 'three', 'four']);

    await setValues(wrapper, { group: { one: false, two: 'a', three: 'b' } });

    expect(visibleFields(wrapper)).toEqual(['one']);
    expect(wrapper.vm.visibleValues).toEqual({ group: { one: false } });
});

test('a field stays visible when the field it depends on is hidden but always saved', async () => {
    const wrapper = await mountFields(
        [chain[0], { ...chain[1], always_save: true }, chain[2]],
        { one: false, two: 'a', three: 'b' },
    );

    expect(visibleFields(wrapper)).toEqual(['one', 'three']);
    expect(wrapper.vm.visibleValues).toEqual({ one: false, two: 'a', three: 'b' });
});

test.each([undefined, 'group'])('values of fields hidden by a revealer are kept (prefix: %s)', async (prefix) => {
    const fields = [
        { handle: 'revealer', type: 'revealer', mode: 'toggle' },
        { handle: 'two', type: 'text', if: { revealer: 'equals true' } },
        { handle: 'three', type: 'text', if: { revealer: 'equals true', two: 'not empty' } },
    ];
    const nest = (values) => (prefix ? { [prefix]: values } : values);
    const wrapper = await mountFields(fields, nest({ revealer: true, two: 'a', three: 'b' }), prefix);

    expect(visibleFields(wrapper)).toEqual(['two', 'three']);
    expect(wrapper.vm.visibleValues).toEqual(nest({ two: 'a', three: 'b' }));

    await setValues(wrapper, nest({ revealer: false, two: 'a', three: 'b' }));

    expect(visibleFields(wrapper)).toEqual([]);
    expect(wrapper.vm.visibleValues).toEqual(nest({ two: 'a', three: 'b' }));
});

test('circular conditions settle', async () => {
    const wrapper = await mountFields(
        [
            { handle: 'one', type: 'text', if: { two: 'empty' } },
            { handle: 'two', type: 'text', if: { one: 'empty' } },
            { handle: 'three', type: 'text', if: { three: 'empty' } },
        ],
        { one: 'a', two: 'b', three: 'c' },
    );

    expect(visibleFields(wrapper)).toEqual([]);

    await setValues(wrapper, { one: 'a', two: null, three: null });

    expect(visibleFields(wrapper)).toEqual(['one', 'three']);
});
