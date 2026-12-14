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
import { toast } from '@api';

// A cell is one line of inline content, so the document is a textblock and its HTML has no <p> wrapper.
const CellDocument = Document.extend({ content: 'inline*' });

// Links in cells. Relative URLs and anchors are always allowed. Matches Table::LINK_PROTOCOLS on the server.
const linkProtocols = ['http', 'https', 'mailto', 'tel'];

// The check TipTap's Link extension uses: a listed protocol, or no protocol at all.
function isAllowedHref(href) {
    if (!href) return false;
    const stripped = href.replace(/[\u0000-\u0020\u00A0\u1680\u180E\u2000-\u2029\u205F\u3000]/g, '');
    return new RegExp(`^(?:(?:${linkProtocols.join('|')}):|[^a-z]|[a-z0-9+.\\-]+(?:[^a-z+.\\-:]|$))`, 'i').test(stripped);
}

const CellLink = Link.extend({
    parseHTML() {
        return [{ tag: 'a[href]', getAttrs: (el) => (isAllowedHref(el.getAttribute('href')) ? null : false) }];
    },

    addCommands() {
        return {
            setLink:
                (attributes) =>
                ({ chain, dispatch }) => {
                    // Remove Link sends no href.
                    if (!attributes.href) return chain().unsetMark(this.name, { extendEmptyMarkRange: true }).run();
                    if (isAllowedHref(attributes.href)) return chain().setMark(this.name, attributes).run();

                    // Leave any existing link alone and say why nothing changed.
                    if (dispatch) toast.error(__('statamic::messages.table_link_not_allowed'));
                    return false;
                },
        };
    },
});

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
    anchor: (vm) => CellLink.configure({ vm }),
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
    return getHTMLFromFragment(createDocument(cellString(html), schema).content, schema);
}

export function toText(html) {
    return new DOMParser().parseFromString(cellString(html), 'text/html').body.textContent;
}

// Cells from hand-written YAML can be numbers, such as 0.
export function cellString(value) {
    return value == null ? '' : String(value);
}
