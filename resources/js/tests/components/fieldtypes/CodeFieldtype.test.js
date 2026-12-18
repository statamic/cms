import { mount } from '@vue/test-utils';
import { expect, onTestFinished, test, vi } from 'vitest';
import CodeFieldtype from '@/components/fieldtypes/CodeFieldtype.vue';
import { CodeEditor, publishContextKey } from '@/components/ui';

window.Statamic = { $fieldActions: { get: () => [] } };
window.__ = (key) => key;
// CodeMirror's fullscreen addon scrolls the window, and focus() focuses it; jsdom has neither
window.scrollTo = () => {};
window.focus = () => {};
// CodeMirror measures text ranges to place the cursor
Range.prototype.getBoundingClientRect = () => ({ top: 0, left: 0, right: 0, bottom: 0, width: 0, height: 0 });
Range.prototype.getClientRects = () => [];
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
            mocks: { $keys: { bindGlobal: () => ({ destroy: () => {} }) } },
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

async function openFullscreen(wrapper, opener) {
    opener.focus();
    wrapper.getComponent(CodeEditor).vm.toggleFullscreen();
    await wrapper.vm.$nextTick();
}

async function closeFullscreen(wrapper) {
    wrapper.getComponent(CodeEditor).vm.toggleFullscreen();
    await wrapper.vm.$nextTick();
    await wrapper.vm.$nextTick();
}

test('closing fullscreen puts focus back in the editor, with the cursor where it was', async () => {
    const button = document.body.appendChild(document.createElement('button'));
    const wrapper = mountField('one\ntwo', {}, 'javascript', { attachTo: document.body });
    await wrapper.vm.$nextTick();
    const codemirror = wrapper.get('.CodeMirror').element.CodeMirror;

    await openFullscreen(wrapper, button);
    codemirror.focus();
    codemirror.setCursor({ line: 1, ch: 2 });
    button.focus();
    await closeFullscreen(wrapper);

    expect(wrapper.get('.CodeMirror').element.contains(document.activeElement)).toBe(true);
    expect(codemirror.getCursor()).toMatchObject({ line: 1, ch: 2 });
    wrapper.unmount();
    button.remove();
});

test('closing fullscreen on a read-only field returns focus to what opened it', async () => {
    const button = document.body.appendChild(document.createElement('button'));
    const wrapper = mountField('', { visibility: 'read_only' }, 'javascript', { attachTo: document.body });
    await wrapper.vm.$nextTick();

    await openFullscreen(wrapper, button);
    button.blur();
    await closeFullscreen(wrapper);

    expect(document.activeElement).toBe(button);
    wrapper.unmount();
    button.remove();
});

function pressFullscreenShortcut(target) {
    // CodeMirror reads the key code, as browsers send it
    target.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', keyCode: 13, ctrlKey: true, shiftKey: true, bubbles: true, cancelable: true }));
}

test('the fullscreen shortcut opens and closes fullscreen, keeping focus and the cursor', async () => {
    const wrapper = mountField('one\ntwo', { fullscreen: true }, 'javascript', { attachTo: document.body });
    await wrapper.vm.$nextTick();
    const editor = wrapper.getComponent(CodeEditor);
    const codemirror = wrapper.get('.CodeMirror').element.CodeMirror;
    codemirror.focus();
    codemirror.setCursor({ line: 1, ch: 2 });

    pressFullscreenShortcut(codemirror.getInputField());
    await wrapper.vm.$nextTick();
    await wrapper.vm.$nextTick();
    expect(editor.vm.fullScreenMode).toBe(true);
    expect(wrapper.get('.CodeMirror').element.contains(document.activeElement)).toBe(true);
    expect(codemirror.getCursor()).toMatchObject({ line: 1, ch: 2 });
    expect(codemirror.getValue()).toBe('one\ntwo');

    pressFullscreenShortcut(codemirror.getInputField());
    await wrapper.vm.$nextTick();
    expect(editor.vm.fullScreenMode).toBe(false);
    wrapper.unmount();
});

test('with fullscreen turned off, the shortcut is left to a field around the editor', async () => {
    const wrapper = mountField('one', { fullscreen: false }, 'javascript', { attachTo: document.body });
    onTestFinished(() => wrapper.unmount());
    await wrapper.vm.$nextTick();
    const codemirror = wrapper.get('.CodeMirror').element.CodeMirror;
    const outer = vi.fn();
    document.body.addEventListener('keydown', outer);
    onTestFinished(() => document.body.removeEventListener('keydown', outer));

    pressFullscreenShortcut(codemirror.getInputField());

    expect(wrapper.getComponent(CodeEditor).vm.fullScreenMode).toBe(false);
    expect(codemirror.getValue()).toBe('one');
    expect(outer).toHaveBeenCalled();
});
