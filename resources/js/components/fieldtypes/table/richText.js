import { createDocument, getHTMLFromFragment, getSchema } from '@tiptap/core';
import Document from '@tiptap/extension-document';
import Text from '@tiptap/extension-text';
import Bold from '@tiptap/extension-bold';
import Code from '@tiptap/extension-code';
import Italic from '@tiptap/extension-italic';
import Underline from '@tiptap/extension-underline';
import Strike from '@tiptap/extension-strike';
import Subscript from '@tiptap/extension-subscript';
import Superscript from '@tiptap/extension-superscript';
import HardBreak from '@tiptap/extension-hard-break';
import History from '@tiptap/extension-history';
import { Link } from '../bard/Link';
import { Small } from '../bard/Small';
import { availableButtons } from '../bard/buttons';

// A cell is one line of inline content, so the document is a textblock and its HTML has no <p> wrapper.
const CellDocument = Document.extend({ content: 'inline*' });

// Like Bard, the schema only has the marks whose buttons are enabled.
const marks = {
    bold: () => Bold,
    italic: () => Italic,
    underline: () => Underline,
    strikethrough: () => Strike,
    small: () => Small,
    superscript: () => Superscript,
    subscript: () => Subscript,
    code: () => Code,
    anchor: (vm) => Link.configure({ vm }),
};

export const extensions = (names, vm) => [
    CellDocument,
    Text,
    HardBreak,
    History,
    ...names.filter((name) => marks[name]).map((name) => marks[name](vm)),
];

// In the order the field config lists them.
export const buttons = (names) => {
    const available = availableButtons();
    return names.map((name) => available.find((button) => button.name === name)).filter(Boolean);
};

export const schema = (names) => getSchema(extensions(names));

// Runs stored HTML through the editor schema, so cells that show it without an editor
// only render the marks the editor allows and never scripts or event handlers.
export function sanitize(html, schema) {
    if (!html) return '';
    return getHTMLFromFragment(createDocument(html, schema).content, schema);
}

export function toText(html) {
    if (!html) return '';
    return new DOMParser().parseFromString(html, 'text/html').body.textContent;
}
