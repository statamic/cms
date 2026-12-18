import { afterEach, expect, test, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { h, nextTick } from 'vue';
import * as Globals from '@/bootstrap/globals';
import Text from '@/components/fieldtypes/TextFieldtype.vue';
import Slug from '@/components/fieldtypes/SlugFieldtype.vue';
import Slugify from '@/components/slugs/Slugify.vue';
import Container from '@/components/ui/Publish/Container.vue';
import PublishTabs from '@/components/ui/Publish/Tabs.vue';
import { Button, InputGroup, InputGroupAppend, InputGroupPrepend } from '@ui';
import { preferences, reveal } from '@api';
import '../../../css/app.css';

Object.assign(window, Globals);
window.__ = (key) => key ?? '';
const stub = { template: '<div />' };
const components = { 'text-fieldtype': Text, 'slug-fieldtype': Slug, 'date-fieldtype': stub, Slugify };
window.Statamic = {
    $app: { component: (name) => components[name] },
    $config: { get: (key) => (key === 'sites' ? [{ handle: 'default', direction: 'ltr' }] : undefined) },
    $dirty: { has: () => false, add: () => {}, remove: () => {} },
    $events: { $emit: () => {}, $on: () => {}, $off: () => {} },
    $fieldActions: { get: () => [] },
    $keys: { bind: () => ({ destroy: () => {} }) },
    $preferences: { get: () => null },
};

preferences.initialize({}, {});
const savePreference = vi.spyOn(preferences, 'set').mockResolvedValue();

let wrapper;
let host;
afterEach(() => {
    wrapper?.unmount();
    host?.remove();
});

const field = (handle, type) => ({ handle, display: handle, type, width: 100 });

function blueprint(sidebarFields) {
    return {
        tabs: [
            { handle: 'main', display: 'Main', sections: [{ fields: [field('title', 'text')] }] },
            { handle: 'sidebar', display: 'Sidebar', sections: [{ fields: sidebarFields }] },
        ],
    };
}

async function layoutAt(width, sidebarFields, schema = blueprint(sidebarFields)) {
    host = document.createElement('div');
    host.style.width = `${width}px`;
    document.body.append(host);
    wrapper = mount(Container, {
        attachTo: host,
        props: { name: 'test', blueprint: schema, modelValue: {}, site: 'default' },
        global: {
            components: { ...components, UiButton: Button, UiInputGroup: InputGroup, UiInputGroupAppend: InputGroupAppend, UiInputGroupPrepend: InputGroupPrepend },
            directives: { tooltip: () => {} },
            mocks: {
                __: window.__,
                $events: window.Statamic.$events,
                $slug: { in: () => ({ separatedBy: () => ({ create: (value) => value.toLowerCase() }) }) },
            },
        },
        slots: {
            default: () =>
                h(PublishTabs, { compactSidebar: true }, {
                    actions: ({ hideSidebar }) =>
                        hideSidebar ? h('button', { 'aria-label': 'Collapse Metadata', onClick: hideSidebar }) : null,
                }),
        },
    });
    return currentLayout();
}

async function currentLayout() {
    // ElementContainer reports its width through a throttled ResizeObserver.
    await new Promise((resolve) => setTimeout(resolve, 300));
    await nextTick();

    if (host.querySelector('[data-publish-compact-sidebar]')) return 'compact';
    if (host.querySelector('aside')) return 'docked';
    return 'stacked';
}

const slugAndDate = [{ ...field('slug', 'slug'), generate: true, async: false }, field('date', 'date')];
const withExtras = [...slugAndDate, field('author_name', 'text')];

test.each([
    // A 1280px window leaves the form about 980px.
    [980, slugAndDate, 'compact'],
    [1112, slugAndDate, 'docked'],
    [980, withExtras, 'compact'],
    [1112, withExtras, 'docked'],
    [400, withExtras, 'compact'],
])('a %ipx form lays out its sidebar as expected', async (width, fields, expected) => {
    expect(await layoutAt(width, fields)).toBe(expected);
});

test('hiding the sidebar keeps it hidden at that width, and showing it docks it from the current width up', async () => {
    expect(await layoutAt(1200, slugAndDate)).toBe('docked');

    host.querySelector('[aria-label="Collapse Metadata"]').click();
    await vi.waitFor(() => expect(host.querySelector('[data-publish-compact-sidebar]')).toBeTruthy());
    expect(savePreference).toHaveBeenLastCalledWith('publish.sidebar_dock_width', 1201);

    host.style.width = '1000px';
    expect(await currentLayout()).toBe('compact');
    host.querySelector('[aria-label="Expand Metadata"]').click();
    await vi.waitFor(() => expect(host.querySelector('aside')).toBeTruthy());
    expect(savePreference).toHaveBeenLastCalledWith('publish.sidebar_dock_width', 1000);
});

test('resizing preserves automatic slugs and manual edits', async () => {
    await layoutAt(1200, slugAndDate);
    const title = () => wrapper.get('#field_test_title');
    const slug = () => wrapper.get('#field_test_slug');
    await title().setValue('First');
    await vi.waitFor(() => expect(slug().element.value).toBe('first'));
    host.style.width = '800px';
    expect(await currentLayout()).toBe('compact');
    await title().setValue('Second');
    await vi.waitFor(() => expect(slug().element.value).toBe('second'));
    await slug().setValue('custom');
    await vi.waitFor(() => expect(wrapper.emitted('update:modelValue').at(-1)[0].slug).toBe('custom'));
    host.style.width = '1200px';
    expect(await currentLayout()).toBe('docked');
    await title().setValue('Third');
    await vi.waitFor(() => expect(wrapper.emitted('update:modelValue').at(-1)[0].title).toBe('Third'));
    expect(slug().element.value).toBe('custom');
});

test('metadata remains accessible without a visible main tab', async () => {
    const schema = blueprint(withExtras);
    schema.tabs[0].sections[0].fields = [];
    await layoutAt(800, withExtras, schema);
    expect(wrapper.get('#field_test_author_name').isVisible()).toBe(true);
    expect(wrapper.get('#field_test_slug').isVisible()).toBe(true);
});

test('validation focuses toolbar fields in place and reveals extra fields on the first tab', async () => {
    const schema = blueprint(withExtras);
    schema.tabs.push({ handle: 'seo', display: 'SEO', sections: [{ fields: [field('description', 'text')] }] });
    await layoutAt(800, withExtras, schema);
    const seo = wrapper.findAll('[role="tab"]').at(-1);
    await seo.trigger('mousedown', { button: 0 });
    await seo.trigger('click');
    expect(wrapper.get('#field_test_author_name').isVisible()).toBe(false);

    for (const handle of ['slug', 'author_name']) {
        await wrapper.setProps({ errors: { [handle]: ['Invalid value'] } });
        reveal.invalid();
        await vi.waitFor(() => expect(document.activeElement.id).toBe(`field_test_${handle}`));
        expect(document.activeElement.getAttribute('aria-invalid')).toBe('true');
        expect(wrapper.get('#field_test_author_name').isVisible()).toBe(handle === 'author_name');
    }
});
