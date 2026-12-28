import Vue from 'vue';
import { Editor } from '@tiptap/core';
import Document from '@tiptap/extension-document';
import Paragraph from '@tiptap/extension-paragraph';
import Text from '@tiptap/extension-text';
import { NodeSelection } from '@tiptap/pm/state';

// Underscore captures Date.now when the module loads.
jest.useFakeTimers();
const SyncsEditorContent = require('../components/fieldtypes/bard/SyncsEditorContent').default;

afterAll(() => jest.useRealTimers());

it('keeps pending changes in two Bard fields edited within the same debounce interval', async () => {
    const Bard = Vue.extend({
        mixins: [SyncsEditorContent],
        data: () => ({ mounted: true, json: [] }),
        methods: {
            update(value) {
                this.$emit('input', value);
            },
        },
    });
    const nested = new Bard();
    const parent = new Bard();
    const pasted = jest.fn();
    const edited = jest.fn();
    nested.$on('input', pasted);
    parent.$on('input', edited);

    nested.json = [{ type: 'paragraph' }];
    await Vue.nextTick();
    parent.json = [{ type: 'heading' }];
    await Vue.nextTick();
    jest.advanceTimersByTime(150);

    expect(pasted).toHaveBeenCalledWith(nested.json);
    expect(edited).toHaveBeenCalledWith(parent.json);

    nested.$destroy();
    parent.$destroy();
});

it('replaces content while the editor still tracks a dragged node', () => {
    const editor = new Editor({
        extensions: [Document, Paragraph, Text],
        content: '<p>Original</p><p>Dragged</p>',
    });
    const node = NodeSelection.create(editor.state.doc, editor.state.doc.firstChild.nodeSize);
    editor.view.dragging = { node, slice: node.content(), move: true };

    const field = { editor, valueToContent: content => ({ type: 'doc', content }) };
    SyncsEditorContent.watch.value.call(field, editor.getJSON().content);
    expect(editor.view.dragging.node).toBe(node);

    SyncsEditorContent.watch.value.call(field, [
        { type: 'paragraph', content: [{ type: 'text', text: 'Replacement' }] },
    ]);

    expect(editor.getText()).toBe('Replacement');
    editor.destroy();
});
