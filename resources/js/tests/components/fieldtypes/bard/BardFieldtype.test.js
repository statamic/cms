import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, expect, test, vi } from 'vitest';
import { nextTick, ref } from 'vue';
import { Editor } from '@tiptap/vue-3';
import { closeHistory } from '@tiptap/pm/history';
import { NodeSelection } from '@tiptap/pm/state';
import { hideOthers } from 'aria-hidden';
import * as Globals from '@/bootstrap/globals';
import BardFieldtype from '@/components/fieldtypes/bard/BardFieldtype.vue';
import { availableButtons } from '@/components/fieldtypes/bard/buttons.js';
import { getIconSet } from '@/components/ui/Icon/registry.js';
import Provider from '@/components/portals/Provider.vue';
import { containerContextKey } from '@/components/ui/Publish/Container.vue';
import importTiptap from '@/util/tiptap.js';
import { UPDATE_DEBOUNCE_MS } from '@/components/fieldtypes/constants.js';

Object.keys(Globals).forEach((fn) => (window[fn] = Globals[fn]));
window.cp_url = (url) => url;
window.__ = (key, replacements = {}) =>
    Object.entries(replacements).reduce((string, [key, value]) => string.replace(`:${key}`, value), key);
window.__n = (key, count) => key.split('|')[count === 1 ? 0 : 1].replace(/:count/g, count);

// ProseMirror measures text ranges to scroll the cursor into view, which jsdom can't
Range.prototype.getBoundingClientRect ??= () => ({ top: 0, left: 0, right: 0, bottom: 0, width: 0, height: 0 });
Range.prototype.getClientRects ??= () => [];

// Five words, twenty four characters.
const value = [{ type: 'paragraph', content: [{ type: 'text', text: 'One two three four five.' }] }];

const sets = [{ handle: 'main', sets: [{ handle: 'card', display: 'Card', fields: [] }] }];

function set(id, label) {
    return { type: 'set', attrs: { id, enabled: true, values: { type: 'card', label } } };
}

function listItem(text) {
    return { type: 'listItem', content: [{ type: 'paragraph', ...(text && { content: [{ type: 'text', text }] }) }] };
}

async function mountField(config = {}, initialValue = value, container = {}) {
    const wrapper = mountFieldWithoutWaiting(config, initialValue, container);

    await vi.waitUntil(() => wrapper.vm.editor);
    await wrapper.vm.$nextTick();

    return wrapper;
}

function mountFieldWithoutWaiting(config = {}, initialValue = value, container = {}) {
    return mount(BardFieldtype, {
        props: {
            value: initialValue,
            handle: 'content',
            config: { sets: [], buttons: ['bold'], ...config },
            meta: { existing: {}, collapsed: [], defaults: {}, new: {} },
        },
        global: {
            stubs: {
                portal: {
                    components: { Provider },
                    props: ['provide'],
                    template: '<provider :variables="provide"><slot /></provider>',
                },
                'publish-field-fullscreen-header': true,
                'ui-icon': true,
                'set-picker': true,
            },
            mocks: {
                $bard: { extensionCallbacks: [], extensionReplacementCallbacks: [], buttonCallbacks: [] },
                $events: { $on: () => {}, $off: () => {} },
                $keys: { bindGlobal: () => ({ destroy: () => {} }) },
            },
            provide: {
                [containerContextKey]: {
                    values: { value: {} },
                    previews: { value: {} },
                    errors: { value: {} },
                    setFieldValue: vi.fn(),
                    setFieldMeta: vi.fn(),
                    ...container,
                },
            },
        },
    });
}

async function mountFieldInContainer(config, initialValue) {
    const values = ref({ content: initialValue });
    const wrapper = await mountField(config, initialValue, { values });

    await wrapper.setProps({
        'onUpdate:value': (value) => {
            data_set(values.value, 'content', value);
            wrapper.setProps({ value });
        },
    });

    return { wrapper, values };
}

function waitForDebounce() {
    return new Promise((resolve) => setTimeout(resolve, UPDATE_DEBOUNCE_MS + 50));
}

async function type(wrapper, text) {
    wrapper.vm.editor.commands.insertContent(text);
    await wrapper.vm.$nextTick();
}

function focusEditor(wrapper) {
    vi.spyOn(document, 'activeElement', 'get').mockReturnValue(wrapper.vm.editor.view.dom);
}

let intersect;

beforeEach(() => {
    window.Statamic = {
        $components: { has: () => true, register: () => {} },
        $fieldActions: { get: () => [] },
        $commandPalette: { preventIf: () => {}, add: () => {} },
        $config: { get: () => null },
    };

    window.IntersectionObserver = class {
        constructor(callback) {
            intersect = () => callback([{ isIntersecting: true }]);
        }
        observe() {}
        disconnect() {}
    };
});

afterEach(() => vi.restoreAllMocks());

test('every toolbar button icon is preloaded', () => {
    const preloaded = Object.keys(getIconSet('default').preloaded);
    const icons = availableButtons().map((button) => button.svg);

    expect(preloaded.toSorted()).toEqual(icons.toSorted());
});

test('a loading indicator is shown in place of the editor and toolbar until the editor has been created', async () => {
    const wrapper = mountFieldWithoutWaiting({ toolbar_mode: 'fixed' });

    expect(wrapper.find('.bard-loading').exists()).toBe(true);
    expect(wrapper.find('.bard-fixed-toolbar').exists()).toBe(false);

    await vi.waitUntil(() => wrapper.vm.editor);
    await nextTick();

    expect(wrapper.find('.bard-loading').exists()).toBe(false);
    expect(wrapper.find('.bard-fixed-toolbar').exists()).toBe(true);
});

test('nothing is set up when the field is unmounted before tiptap has loaded', async () => {
    const wrapper = mountFieldWithoutWaiting();
    const vm = wrapper.vm;

    wrapper.unmount();
    await importTiptap();
    await flushPromises();

    expect(vm.editor).toBe(null);
    expect(vm.toolbarObserver).toBe(null);
});

test('toolbar buttons are rendered once the editor is near the viewport', async () => {
    const wrapper = await mountField({ toolbar_mode: 'fixed' });

    expect(wrapper.find('.bard-fixed-toolbar').exists()).toBe(true);
    expect(wrapper.find('.bard-fixed-toolbar button').exists()).toBe(false);

    intersect();
    await nextTick();

    expect(wrapper.find('.bard-fixed-toolbar button').exists()).toBe(true);
});

// Serializing the whole document is expensive, and the reading time is the only thing that needs it.
test('the document is not serialized to html on mount when reading time is disabled', async () => {
    const getHTML = vi.spyOn(Editor.prototype, 'getHTML');

    const wrapper = await mountField({ reading_time: false });

    expect(getHTML).not.toHaveBeenCalled();
    expect(wrapper.vm.html).toBe(null);
});

test('the document is serialized to html on mount when reading time is enabled', async () => {
    const wrapper = await mountField({ reading_time: true });

    expect(wrapper.vm.html).toContain('One two three four five.');
});

test('the document is not serialized to html on update when reading time is disabled', async () => {
    const wrapper = await mountField({ reading_time: false });
    const getHTML = vi.spyOn(wrapper.vm.editor, 'getHTML');

    await type(wrapper, ' six seven eight.');

    expect(getHTML).not.toHaveBeenCalled();
});

test('the document is serialized to html on update when reading time is enabled', async () => {
    const wrapper = await mountField({ reading_time: true });
    const getHTML = vi.spyOn(wrapper.vm.editor, 'getHTML');

    await type(wrapper, ' six seven eight.');

    expect(getHTML).toHaveBeenCalled();
    expect(wrapper.vm.html).toContain('six seven eight.');
});

test('reading time is rendered when enabled', async () => {
    const wrapper = await mountField({ reading_time: true });

    await type(wrapper, ' six seven eight.');

    expect(wrapper.vm.readingTime).toMatch(/^\d{2}:\d{2}$/);
    expect(wrapper.find('.bard-footer-toolbar').text()).toContain(wrapper.vm.readingTime);
});

// The counts come from the character count extension's storage rather than the serialized
// html, so they are rendered whether or not the html is being kept up to date.
test('word and character counts are rendered when reading time is disabled', async () => {
    const wrapper = await mountField({ reading_time: false, word_count: true, character_limit: 100 });

    expect(wrapper.find('.bard-footer-toolbar').text()).toBe('5 words, 24/100 characters');
});

// After saving with a keyboard shortcut the editor keeps focus, and the server may have
// removed empty nodes. The editor has to follow that, otherwise the sets it renders
// point at the wrong indexes in the saved value.
// @see https://github.com/statamic/cms/issues/15440
test('the editor is rebuilt when the value loses nodes while the editor is focused', async () => {
    const wrapper = await mountField({ sets }, [
        { type: 'paragraph' },
        set('set-a', 'A'),
        { type: 'paragraph' },
        set('set-b', 'B'),
    ]);
    focusEditor(wrapper);

    await wrapper.setProps({ value: [set('set-a', 'A'), set('set-b', 'B')] });

    expect(wrapper.vm.editor.getJSON().content).toEqual([set('set-a', 'A'), set('set-b', 'B')]);
});

// Sets sync their own values into the editor. Rebuilding for that would destroy their fields, whether
// the change came from typing in them or from a save response handing the values back. See #15687.
test('the editor is left alone when only set values change', async () => {
    const wrapper = await mountField({ sets }, [set('set-a', 'A'), { type: 'paragraph' }]);
    const element = wrapper.find('[data-type="card"]').element;

    await wrapper.setProps({ value: [set('set-a', 'Changed'), { type: 'paragraph' }] });

    expect(wrapper.find('[data-type="card"]').element).toBe(element);
});

test('the editor is left alone when only set values change and the value omits attribute defaults', async () => {
    const wrapper = await mountField({ sets }, [set('set-a', 'A'), { type: 'paragraph' }]);
    focusEditor(wrapper);
    const doc = wrapper.vm.editor.state.doc;

    await wrapper.setProps({
        value: [{ type: 'set', attrs: { id: 'set-a', values: { type: 'card', label: 'Changed' } } }, { type: 'paragraph' }],
    });

    expect(wrapper.vm.editor.state.doc).toBe(doc);
});

test('the editor is left alone when the value only differs by omitted attribute defaults', async () => {
    const wrapper = await mountField({ sets }, [set('set-a', 'A'), { type: 'paragraph' }]);
    const doc = wrapper.vm.editor.state.doc;

    await wrapper.setProps({
        value: [{ type: 'set', attrs: { id: 'set-a', values: { type: 'card', label: 'A' } } }, { type: 'paragraph' }],
    });

    expect(wrapper.vm.editor.state.doc).toBe(doc);
});

test('typing still waiting for the debounced update is kept when the same value arrives again', async () => {
    const wrapper = await mountField();

    await type(wrapper, 'Zero. ');
    await wrapper.setProps({ value: clone(value) });
    await waitForDebounce();

    expect(wrapper.vm.editor.getText()).toBe('Zero. One two three four five.');
    expect(wrapper.emitted('update:value')?.at(-1)).toEqual([wrapper.vm.editor.getJSON().content]);
});

// With remove_empty_nodes, a save strips empty nodes. Deleting them in place keeps the set fields alive.
test('empty nodes the value no longer has are deleted in place', async () => {
    const text = { type: 'paragraph', content: [{ type: 'text', text: 'Text' }] };
    const wrapper = await mountField({ sets, remove_empty_nodes: true }, [set('set-a', 'A'), { type: 'paragraph' }, text]);
    const element = wrapper.find('[data-type="card"]').element;

    await wrapper.setProps({ value: [set('set-a', 'A'), text] });

    expect(wrapper.find('[data-type="card"]').element).toBe(element);
    expect(wrapper.vm.editor.getJSON().content).toEqual([set('set-a', 'A'), text]);
});

test('with trim, only leading and trailing empty nodes are deleted in place', async () => {
    const text = { type: 'paragraph', content: [{ type: 'text', text: 'Text' }] };
    const wrapper = await mountField({ sets, remove_empty_nodes: 'trim' }, [
        { type: 'paragraph' },
        set('set-a', 'A'),
        { type: 'paragraph' },
        text,
        { type: 'paragraph' },
    ]);
    const element = wrapper.find('[data-type="card"]').element;

    await wrapper.setProps({ value: [set('set-a', 'A'), { type: 'paragraph' }, text] });

    expect(wrapper.find('[data-type="card"]').element).toBe(element);
    expect(wrapper.vm.editor.getJSON().content).toEqual([set('set-a', 'A'), { type: 'paragraph' }, text]);
});

test('the editor is rebuilt when every node was empty', async () => {
    const wrapper = await mountField({ sets, remove_empty_nodes: true }, [{ type: 'paragraph' }, { type: 'paragraph' }]);

    await wrapper.setProps({ value: [] });

    expect(wrapper.vm.editor.getJSON().content).toEqual([{ type: 'paragraph' }]);
});

test('the editor is rebuilt when the value changes structurally while the editor is not focused', async () => {
    const wrapper = await mountField({ sets }, [set('set-a', 'A'), { type: 'paragraph' }]);

    await wrapper.setProps({ value: [{ type: 'paragraph' }, set('set-a', 'A')] });

    expect(wrapper.vm.editor.getJSON().content).toEqual([{ type: 'paragraph' }, set('set-a', 'A')]);
});

async function editSetLabel(values, label) {
    data_set(values.value, 'content.1.attrs.values.label', label);
    await nextTick();
}

test('set field edits made while an update is debounced are kept', async () => {
    const { wrapper, values } = await mountFieldInContainer({ sets }, [
        { type: 'paragraph', content: [{ type: 'text', text: 'One' }] },
        set('set-a', 'A'),
    ]);

    await editSetLabel(values, 'AB');
    await editSetLabel(values, 'ABC');
    await waitForDebounce();

    expect(values.value.content[1].attrs.values.label).toBe('ABC');
    expect(wrapper.vm.editor.getJSON().content[1].attrs.values.label).toBe('ABC');
});

test('set field edits are not emitted back into the container', async () => {
    const { wrapper, values } = await mountFieldInContainer({ sets }, [
        { type: 'paragraph', content: [{ type: 'text', text: 'One' }] },
        // As saved, without attribute defaults.
        { type: 'set', attrs: { id: 'set-a', values: { type: 'card', label: 'A' } } },
    ]);

    await editSetLabel(values, 'AB');
    await waitForDebounce();

    expect(wrapper.vm.editor.getJSON().content[1].attrs.values.label).toBe('AB');
    expect(wrapper.emitted('update:value')).toBeUndefined();
});

test('set attributes changed in the editor are still emitted', async () => {
    const { wrapper, values } = await mountFieldInContainer({ sets }, [
        { type: 'paragraph', content: [{ type: 'text', text: 'One' }] },
        set('set-a', 'A'),
    ]);
    const editor = wrapper.vm.editor;

    editor.view.dispatch(editor.state.tr.setNodeAttribute(editor.state.doc.child(0).nodeSize, 'enabled', false));
    await waitForDebounce();

    expect(values.value.content[1].attrs.enabled).toBe(false);
});

test('set field edits made after the editor was rebuilt are kept', async () => {
    const { wrapper, values } = await mountFieldInContainer({ sets }, [
        { type: 'paragraph', content: [{ type: 'text', text: 'One' }] },
        set('set-a', 'A'),
    ]);

    data_set(values.value, 'content', [{ type: 'paragraph', content: [{ type: 'text', text: 'Two' }] }, set('set-a', 'A')]);
    await wrapper.setProps({ value: values.value.content });
    await waitForDebounce();

    wrapper.vm.editor.commands.insertContentAt(1, 'Then ');
    await nextTick();
    await editSetLabel(values, 'AB');
    await waitForDebounce();

    expect(values.value.content[0].content[0].text).toBe('Then Two');
    expect(values.value.content[1].attrs.values.label).toBe('AB');
});

test('each set field edit can be undone', async () => {
    const { wrapper, values } = await mountFieldInContainer({ sets }, [
        { type: 'paragraph', content: [{ type: 'text', text: 'One' }] },
        set('set-a', 'A'),
    ]);
    const editor = wrapper.vm.editor;

    for (const label of ['AB', 'ABC', 'ABCD']) {
        await editSetLabel(values, label);
        await waitForDebounce();
        editor.view.dispatch(closeHistory(editor.state.tr));
    }

    editor.commands.undo();
    await waitForDebounce();

    expect(editor.getJSON().content[1].attrs.values.label).toBe('ABC');
    expect(values.value.content[1].attrs.values.label).toBe('ABC');
});

test('the editor is rebuilt when the value omits attribute defaults but changes content', async () => {
    const wrapper = await mountField({ sets }, [set('set-a', 'A'), { type: 'paragraph' }]);

    const text = { type: 'paragraph', content: [{ type: 'text', text: 'Changed' }] };

    await wrapper.setProps({
        value: [{ type: 'set', attrs: { id: 'set-a', values: { type: 'card', label: 'A' } } }, text],
    });

    expect(wrapper.vm.editor.getJSON().content).toEqual([set('set-a', 'A'), text]);
});

test('the editor is cleared when an empty value arrives', async () => {
    const wrapper = await mountField({ sets }, [{ type: 'paragraph' }, { type: 'paragraph' }]);

    await wrapper.setProps({ value: [] });

    expect(wrapper.vm.editor.getJSON().content).toEqual([{ type: 'paragraph' }]);
});

test('sets keep their values when an edit moves them without changing the node count', async () => {
    const { wrapper, values } = await mountFieldInContainer({ sets, buttons: ['unorderedlist'] }, [
        { type: 'bulletList', content: [listItem('One'), listItem(), listItem('Two')] },
        set('set-a', 'A'),
        { type: 'paragraph', content: [{ type: 'text', text: 'Between' }] },
        set('set-b', 'B'),
    ]);
    const editor = wrapper.vm.editor;

    editor.state.doc.descendants((node, pos) => {
        if (node.type.name === 'paragraph' && node.childCount === 0) editor.commands.setTextSelection(pos + 1);
    });
    editor.commands.keyboardShortcut('Enter');
    await new Promise((resolve) => setTimeout(resolve, UPDATE_DEBOUNCE_MS + 50));

    const labels = (nodes) => nodes.filter((node) => node.type === 'set').map((node) => node.attrs.values.label);
    expect(editor.getJSON().content.map((node) => node.type)).toEqual(['bulletList', 'paragraph', 'bulletList', 'set', 'paragraph', 'set']);
    expect(labels(editor.getJSON().content)).toEqual(['A', 'B']);
    expect(labels(values.value.content)).toEqual(['A', 'B']);
});

test('typing is still debounced when it does not move any sets', async () => {
    const { wrapper, values } = await mountFieldInContainer({ sets }, [
        { type: 'paragraph', content: [{ type: 'text', text: 'One' }] },
        set('set-a', 'A'),
    ]);

    wrapper.vm.editor.commands.insertContentAt(4, ' two');
    await wrapper.vm.$nextTick();

    expect(values.value.content[0].content[0].text).toBe('One');

    await new Promise((resolve) => setTimeout(resolve, UPDATE_DEBOUNCE_MS + 50));

    expect(values.value.content[0].content[0].text).toBe('One two');
});

test('sets are left alone when a modal overlay hides the page around a live region inside one', async () => {
    const text = { type: 'paragraph', content: [{ type: 'text', text: 'Text' }] };
    const wrapper = await mountField({ sets }, [text, set('set-a', 'A'), text]);
    let root = wrapper.vm.editor.view.dom;
    while (root.parentElement) root = root.parentElement;
    document.body.append(root);
    const setElement = wrapper.find('[data-type="card"]').element;
    setElement.insertAdjacentHTML('beforeend', '<div aria-live="polite"></div>');
    const overlay = document.body.appendChild(document.createElement('div'));

    const reveal = hideOthers(overlay);
    await flushPromises();

    expect(wrapper.vm.editor.view.dom.firstElementChild.getAttribute('aria-hidden')).toBe('true');

    reveal();
    await flushPromises();

    expect(wrapper.find('[data-type="card"]').element).toBe(setElement);

    root.remove();
    overlay.remove();
});

test('closing fullscreen puts focus back in the editor, with the cursor where it was', async () => {
    const wrapper = await mountField({}, value);
    document.body.appendChild(wrapper.element);
    await toggleFullscreen(wrapper, true);
    wrapper.vm.editor.commands.setTextSelection(5);

    await toggleFullscreen(wrapper, false);

    expect(document.activeElement).toBe(wrapper.vm.editor.view.dom);
    expect(wrapper.vm.editor.state.selection.from).toBe(5);
    wrapper.unmount();
});

async function toggleFullscreen(wrapper, on) {
    wrapper.vm.fullScreenMode = on;
    await nextTick();
    await nextTick();
    await new Promise((resolve) => requestAnimationFrame(resolve));
}

test('closing fullscreen straight after typing keeps the text and the cursor', async () => {
    const { wrapper } = await mountFieldInContainer({}, value);
    document.body.appendChild(wrapper.element);
    await toggleFullscreen(wrapper, true);
    wrapper.vm.editor.commands.setTextSelection(25);
    await type(wrapper, ' Six');

    await toggleFullscreen(wrapper, false);

    expect(wrapper.vm.editor.getText()).toBe('One two three four five. Six');
    expect(wrapper.vm.editor.state.selection.from).toBe(29);
    await waitForDebounce();
    expect(wrapper.vm.editor.state.selection.from).toBe(29);
    wrapper.unmount();
});

test('opening fullscreen keeps the cursor where it was', async () => {
    const wrapper = await mountField({}, value);
    document.body.appendChild(wrapper.element);
    wrapper.vm.editor.commands.setTextSelection(10);

    await toggleFullscreen(wrapper, true);

    expect(document.activeElement).toBe(wrapper.vm.editor.view.dom);
    expect(wrapper.vm.editor.state.selection.from).toBe(10);
    wrapper.unmount();
});

test('closing fullscreen keeps a selected set selected', async () => {
    const wrapper = await mountField({ sets }, [{ type: 'paragraph' }, set('set-a', 'A')]);
    document.body.appendChild(wrapper.element);
    await toggleFullscreen(wrapper, true);
    const { state, view } = wrapper.vm.editor;
    view.dispatch(state.tr.setSelection(NodeSelection.create(state.doc, 2)));

    await toggleFullscreen(wrapper, false);

    expect(wrapper.vm.editor.state.selection).toBeInstanceOf(NodeSelection);
    expect(wrapper.vm.editor.state.selection.node.type.name).toBe('set');
    wrapper.unmount();
});

test('closing fullscreen on a read-only field returns focus to what opened it', () => {
    const button = document.body.appendChild(document.createElement('button'));
    const field = {
        fullScreenOpener: button,
        editor: { isEditable: false },
        $nextTick: (callback) => callback(),
    };

    BardFieldtype.methods.returnFocusFromFullscreen.call(field);

    expect(document.activeElement).toBe(button);
    expect(field.fullScreenOpener).toBe(null);
    button.remove();
});

test('opening fullscreen remembers what had focus', () => {
    const button = document.body.appendChild(document.createElement('button'));
    button.focus();
    const field = {
        editor: null,
        initEditor: vi.fn(),
        $keys: { bindGlobal: vi.fn() },
        $nextTick: () => {},
    };

    BardFieldtype.watch.fullScreenMode.call(field, true);

    expect(field.fullScreenOpener).toBe(button);
    button.remove();
});

test('closing fullscreen returns focus', () => {
    const field = {
        initEditor: vi.fn(),
        escBinding: { destroy: vi.fn() },
        returnFocusFromFullscreen: vi.fn(),
    };

    BardFieldtype.watch.fullScreenMode.call(field, false);

    expect(field.escBinding.destroy).toHaveBeenCalled();
    expect(field.returnFocusFromFullscreen).toHaveBeenCalled();
});

async function settle() {
    await nextTick();
    await nextTick();
    await new Promise((resolve) => requestAnimationFrame(resolve));
}

function pressFullscreenShortcut(target) {
    target.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', ctrlKey: true, shiftKey: true, bubbles: true }));
}

test('the fullscreen shortcut opens and closes fullscreen, keeping the cursor', async () => {
    const wrapper = await mountField({ fullscreen: true }, value);
    document.body.appendChild(wrapper.element);
    wrapper.vm.editor.commands.setTextSelection(10);

    pressFullscreenShortcut(wrapper.vm.editor.view.dom);
    await settle();
    expect(wrapper.vm.fullScreenMode).toBe(true);
    expect(document.activeElement).toBe(wrapper.vm.editor.view.dom);
    expect(wrapper.vm.editor.state.selection.from).toBe(10);

    pressFullscreenShortcut(wrapper.vm.editor.view.dom);
    await settle();
    expect(wrapper.vm.fullScreenMode).toBe(false);
    expect(document.activeElement).toBe(wrapper.vm.editor.view.dom);
    expect(wrapper.vm.editor.state.selection.from).toBe(10);
    wrapper.unmount();
});

test('the fullscreen shortcut does nothing when fullscreen is turned off', async () => {
    const wrapper = await mountField({ fullscreen: false }, value);

    pressFullscreenShortcut(wrapper.vm.editor.view.dom);
    await nextTick();

    expect(wrapper.vm.fullScreenMode).toBe(false);
    wrapper.unmount();
});

test('the fullscreen shortcut stops at the editor, so a field around it does not toggle too', async () => {
    const wrapper = await mountField({ fullscreen: true }, value);
    document.body.appendChild(wrapper.element);
    const outer = vi.fn();
    document.body.addEventListener('keydown', outer);

    pressFullscreenShortcut(wrapper.vm.editor.view.dom);

    expect(wrapper.vm.fullScreenMode).toBe(true);
    expect(outer).not.toHaveBeenCalled();
    document.body.removeEventListener('keydown', outer);
    wrapper.unmount();
});
