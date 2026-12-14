import { mount } from '@vue/test-utils';
import { expect, test } from 'vitest';
import { nextTick } from 'vue';
import CodeEditor from '@/components/ui/CodeEditor.vue';

window.__ = (key) => key;
// CodeMirror's fullscreen addon scrolls the window, and focus() focuses it; jsdom has neither
window.scrollTo = () => {};
window.focus = () => {};
Range.prototype.getBoundingClientRect = () => ({ top: 0, left: 0, right: 0, bottom: 0, width: 0, height: 0 });
Range.prototype.getClientRects = () => [];
window.IntersectionObserver = class {
    observe() {}
    disconnect() {}
};

async function mountEditor(props = {}) {
    const wrapper = mount(CodeEditor, {
        props: { modelValue: 'one\ntwo', mode: 'javascript', ...props },
        attachTo: document.body,
        global: { stubs: { portal: { template: '<div><slot /></div>' }, 'publish-field-fullscreen-header': true } },
    });
    await nextTick();
    return { wrapper, codemirror: wrapper.get('.CodeMirror').element.CodeMirror };
}

test('emits keys pressed in the editor, Escape included', async () => {
    const { wrapper, codemirror } = await mountEditor();

    codemirror.getInputField().dispatchEvent(new KeyboardEvent('keydown', { key: 'a', bubbles: true }));
    codemirror.getInputField().dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', keyCode: 27, bubbles: true }));

    expect(wrapper.emitted('keydown').map(([e]) => e.key)).toEqual(['a', 'Escape']);
    wrapper.unmount();
});

test('opening fullscreen focuses the editor, keeping the cursor', async () => {
    const { wrapper, codemirror } = await mountEditor();
    codemirror.setCursor({ line: 1, ch: 2 });
    document.body.focus();

    wrapper.vm.toggleFullscreen();
    await nextTick();
    await nextTick();

    expect(wrapper.get('.CodeMirror').element.contains(document.activeElement)).toBe(true);
    expect(codemirror.getCursor()).toMatchObject({ line: 1, ch: 2 });
    wrapper.unmount();
});

test('opening fullscreen leaves focus alone when the editor is read-only', async () => {
    const button = document.body.appendChild(document.createElement('button'));
    const { wrapper } = await mountEditor({ readOnly: true });
    button.focus();

    wrapper.vm.toggleFullscreen();
    await nextTick();
    await nextTick();

    expect(document.activeElement).toBe(button);
    wrapper.unmount();
    button.remove();
});
