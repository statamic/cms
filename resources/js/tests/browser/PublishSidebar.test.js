import { afterEach, expect, test } from 'vitest';
import { mount } from '@vue/test-utils';
import { h } from 'vue';
import * as Globals from '@/bootstrap/globals';
import Text from '@/components/fieldtypes/TextFieldtype.vue';
import Container from '@/components/ui/Publish/Container.vue';
import Tabs from '@/components/ui/Publish/Tabs.vue';
import { Button, InputGroup, InputGroupAppend, InputGroupPrepend } from '@ui';
import '../../../css/app.css';

Object.assign(window, Globals);
window.__ = key => key ?? '';
window.Statamic = {
    $app: { component: name => (name === 'text-fieldtype' ? Text : undefined) },
    $config: { get: key => key === 'sites' ? [{ handle: 'default', direction: 'ltr' }] : undefined },
    $dirty: { has: () => false, add: () => {}, remove: () => {} },
    $events: { $emit: () => {} },
    $fieldActions: { get: () => [] },
};

let wrapper;
let host;
afterEach(() => {
    wrapper?.unmount();
    host?.remove();
});

const tab = (handle, fields) => ({
    handle,
    display: handle,
    sections: [{ fields: fields.map(field => ({ handle: field, display: field, type: 'text' })) }],
});

function render(width, { sidebarFields = ['slug'], style = '' } = {}) {
    host = document.createElement('div');
    host.style.cssText = `width: ${width}px; ${style}`;
    document.body.append(host);
    wrapper = mount(Container, {
        attachTo: host,
        props: {
            name: 'test',
            blueprint: { tabs: [tab('main', ['title']), tab('sidebar', sidebarFields)] },
            modelValue: {},
            meta: {},
            site: 'default',
        },
        global: {
            components: {
                'text-fieldtype': Text,
                'ui-button': Button,
                'ui-input-group': InputGroup,
                'ui-input-group-append': InputGroupAppend,
                'ui-input-group-prepend': InputGroupPrepend,
            },
            directives: { tooltip: () => {} },
            mocks: { __: window.__ },
        },
        slots: { default: () => h(Tabs) },
    });
}

const sidebarShowing = () => !!host.querySelector('aside');

// Waits past ElementContainer's resize throttle and the frame the width is applied on
const settle = () => new Promise(resolve => setTimeout(resolve, 400));

async function resizeTo(width, showing) {
    host.style.width = `${width}px`;
    await expect.poll(sidebarShowing).toBe(showing);
    await settle();
    expect(sidebarShowing()).toBe(showing);
}

test('the sidebar only hides again once the width is well below where it appears', async () => {
    render(1000);
    await expect.poll(sidebarShowing).toBe(true);

    // Narrowing by a classic scrollbar, even a zoomed out one, must not hide the sidebar it was caused by
    await resizeTo(895, true);
    await resizeTo(870, false);

    // Nor must the scrollbar going away bring it straight back
    await resizeTo(905, false);
    await resizeTo(930, true);
});

test('the sidebar settles when showing it adds a scrollbar', async () => {
    const errors = [];
    const onError = event => errors.push(event.message);
    window.addEventListener('error', onError);

    const scrollbar = document.createElement('style');
    scrollbar.textContent = '.scroll-host::-webkit-scrollbar { width: 17px; }';
    document.head.append(scrollbar);

    // Without the sidebar everything fits. With it, the sidebar is taller than the scroller and its scrollbar
    // takes the form below 920px.
    render(930, {
        sidebarFields: ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'],
        style: 'height: 700px; overflow-y: auto;',
    });
    host.classList.add('scroll-host');

    await expect.poll(sidebarShowing).toBe(true);
    await settle();
    expect(host.scrollHeight).toBeGreaterThan(host.clientHeight);
    expect(sidebarShowing()).toBe(true);
    expect(errors).toEqual([]);

    window.removeEventListener('error', onError);
    scrollbar.remove();
});
