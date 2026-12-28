import { Editor } from '@tiptap/core';
import Document from '@tiptap/extension-document';
import Paragraph from '@tiptap/extension-paragraph';
import Text from '@tiptap/extension-text';
import { NodeSelection } from '@tiptap/pm/state';

it('allows Bard to replace content while ProseMirror still tracks a dragged node', () => {
    const editor = new Editor({
        extensions: [Document, Paragraph, Text],
        content: '<p>Original</p><p>Dragged</p>',
    });

    try {
        const node = NodeSelection.create(editor.state.doc, editor.state.doc.firstChild.nodeSize);
        editor.view.dragging = { node, slice: node.content(), move: true };

        // Bard clears the editor before applying a new field value.
        editor.commands.clearContent();
        editor.commands.setContent('<p>Replacement</p>', true);

        expect(editor.getText()).toBe('Replacement');
    } finally {
        editor.destroy();
    }
});
