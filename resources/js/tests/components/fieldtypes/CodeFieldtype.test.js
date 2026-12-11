import { mount } from '@vue/test-utils';
import { expect, test, vi } from 'vitest';
import CodeFieldtype from '@/components/fieldtypes/CodeFieldtype.vue';
import { CodeEditor, publishContextKey } from '@/components/ui';

window.Statamic = { $fieldActions: { get: () => [] } };
window.__ = (key) => key;
// CodeMirror's fullscreen addon scrolls the window, and focus() focuses it; jsdom has neither
window.scrollTo = () => {};
window.focus = () => {};
window.IntersectionObserver = class {
    observe() {}
    disconnect() {}
};

function mountField(code, config = {}, mode = 'javascript', options = {}) {
    return mount(CodeFieldtype, {
        ...options,
        props: {
            value: { code, mode },
            handle: 'code',
            config: { type: 'code', placeholder: 'Enter your code here', ...config },
        },
        global: {
            provide: { [publishContextKey]: {} },
            stubs: {
                portal: { template: '<div><slot /></div>' },
                'publish-field-fullscreen-header': true,
            },
        },
    });
}

test('shows the configured placeholder when the editor is empty', async () => {
    const wrapper = mountField('');
    await wrapper.vm.$nextTick();

    expect(wrapper.get('.CodeMirror-placeholder').text()).toBe('Enter your code here');
});

test('does not show the placeholder when the editor has code', async () => {
    const wrapper = mountField('const answer = 42;');
    await wrapper.vm.$nextTick();

    expect(wrapper.find('.CodeMirror-placeholder').exists()).toBe(false);
    expect(wrapper.getComponent(CodeEditor).props('modelValue')).toBe('const answer = 42;');
});

test('emits edited code with the current language', async () => {
    const wrapper = mountField('');
    await wrapper.vm.$nextTick();

    vi.useFakeTimers();
    try {
        wrapper.get('.CodeMirror').element.CodeMirror.setValue('const answer = 42;');

        expect(wrapper.emitted('update:value')).toBeUndefined();
        vi.advanceTimersByTime(150);
        expect(wrapper.emitted('update:value')).toEqual([[{ code: 'const answer = 42;', mode: 'javascript' }]]);
    } finally {
        vi.useRealTimers();
        wrapper.unmount();
    }
});

test('uses the configured language unless the value specifies one', () => {
    const configured = mountField('', { mode: 'php' }, null);
    const selected = mountField('', { mode: 'php' }, 'javascript');

    expect(configured.getComponent(CodeEditor).props('mode')).toBe('php');
    expect(selected.getComponent(CodeEditor).props('mode')).toBe('javascript');
});

test('uses the configured color mode for the editor theme', async () => {
    const wrapper = mountField('', { color_mode: 'dark' });
    await wrapper.vm.$nextTick();

    expect(wrapper.get('.theme-dark').exists()).toBe(true);
    expect(wrapper.get('.CodeMirror').classes()).toContain('cm-s-material');
});

// Opens fullscreen, moves focus into the editor as typing would, then closes it
async function openAndCloseFullscreen(wrapper) {
    const editor = wrapper.getComponent(CodeEditor).vm;
    editor.toggleFullscreen();
    await wrapper.vm.$nextTick();
    wrapper.get('.CodeMirror').element.CodeMirror.getInputField().focus();
    editor.toggleFullscreen();
    await wrapper.vm.$nextTick();
    await wrapper.vm.$nextTick();
}

test('closing fullscreen returns focus to what opened it', async () => {
    const button = document.body.appendChild(document.createElement('button'));
    const wrapper = mountField('', {}, 'javascript', { attachTo: document.body });
    await wrapper.vm.$nextTick();
    button.focus();

    await openAndCloseFullscreen(wrapper);

    expect(document.activeElement).toBe(button);
    wrapper.unmount();
    button.remove();
});

test('closing fullscreen focuses the editor when the opener has gone', async () => {
    const button = document.body.appendChild(document.createElement('button'));
    const wrapper = mountField('', {}, 'javascript', { attachTo: document.body });
    await wrapper.vm.$nextTick();
    button.focus();

    const editor = wrapper.getComponent(CodeEditor).vm;
    editor.toggleFullscreen();
    await wrapper.vm.$nextTick();
    button.remove();
    editor.toggleFullscreen();
    await wrapper.vm.$nextTick();
    await wrapper.vm.$nextTick();

    expect(wrapper.get('.CodeMirror').element.contains(document.activeElement)).toBe(true);
    wrapper.unmount();
});
