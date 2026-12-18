import { markRaw, reactive, ref, watch } from 'vue';
import { reopening } from './resolve-motion.js';

// Prototype: a mocked review workflow on top of revisions. Nothing here reaches PHP: who you're viewing as, each entry's review, its
// suggestions, comments and activity are kept in localStorage, so the demos can switch between the writer and the approver.

const storageKey = 'prototype-workflow';

const read = () => {
    try {
        return JSON.parse(localStorage.getItem(storageKey)) ?? {};
    } catch {
        return {};
    }
};

const saved = read();

export const people = { writer: 'Erin', approver: 'Jason' };
// Anyone who can be @mentioned in a comment
export const mentionable = ['Erin', 'Jason', 'Jack', 'Duncan'];
// Photos for the people in the prototype; anyone without one gets their initials
const photos = { Erin: 'https://uploads.statamic.com/cdn-cgi/image/width=96,height=96,fit=crop/avatars/erin-dalzell.jpg' };
export const person = (name) => ({ name, avatar: photos[name] });

export const workflow = reactive({
    // 'writer' suggests changes and submits them for review, 'approver' accepts or rejects them and publishes
    role: saved.role ?? 'writer',
    // Keyed by entry reference: { state: 'in_review' | 'changes_requested', note, by, at }
    reviews: saved.reviews ?? {},
    // Keyed by entry reference, then field path: { before, after, by, at }
    suggestions: saved.suggestions ?? {},
    // Keyed by entry reference: [{ id, path (null for the whole entry), label, quote, resolved, comments: [{ id, by, text, at }] }]
    threads: saved.threads ?? {},
    // Keyed by entry reference: [{ type, by, at, text }], newest last
    activity: saved.activity ?? {},
    // The entry form that has the workflow on, so its fields know to take part
    activeReference: null,
    // The thread being written, for a field's comment button to open: { path, quote }
    composing: null,
});

// Saved once things go quiet, rather than the whole state turned to JSON on every change, such as each keystroke of a suggestion
let saveTimer = 0;
const save = () => {
    clearTimeout(saveTimer);
    saveTimer = 0;
    const { role, reviews, suggestions, threads, activity } = workflow;
    localStorage.setItem(storageKey, JSON.stringify({ role, reviews, suggestions, threads, activity }));
};
watch(workflow, () => saveTimer || (saveTimer = setTimeout(save, 400)), { deep: true });
window.addEventListener('pagehide', () => saveTimer && save());


export const me = () => people[workflow.role];

// The field whose comments are open in the sidebar, from its comment badge: its path, or null
export const openCommentsField = ref(null);

// Whether your changes are suggestions. There's no mode to choose: who you are decides it. A writer can't publish, so everything they
// change waits for a reviewer; an approver edits directly.
export const suggesting = () => workflow.role === 'writer';


// Focuses an element even when its own `focus` has been overwritten: the textarea fieldtype passes a `focus` prop that falls through to
// the <textarea>, so its focus() is undefined
export const focusOn = (el, options) => el && HTMLElement.prototype.focus.call(el, options);

// Selected text

// Words selected in one of the entry's fields, for the Comment bubble just above where they end: { path, label, quote, input, end }, where
// end is { x, y }, the top of the selection's last line at its end, in the field's own box (its [data-workflow-field] element)
export const selection = ref(null);
// Hidden while the mouse is down, so it doesn't jump about as you drag
let dragging = false;

// An input or textarea has no on-screen box for its selected text, so a hidden copy of it, styled the same, is measured instead
const copiedStyles = [
    'boxSizing', 'width', 'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft', 'borderTopWidth', 'borderRightWidth',
    'borderBottomWidth', 'borderLeftWidth', 'borderStyle', 'fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'fontVariant',
    'fontFeatureSettings', 'letterSpacing', 'lineHeight', 'textTransform', 'textIndent', 'wordSpacing', 'tabSize',
];

function inputSelectionRects(input) {
    const style = getComputedStyle(input);
    const copy = document.createElement('div');
    copiedStyles.forEach((name) => (copy.style[name] = style[name]));
    Object.assign(copy.style, {
        position: 'fixed',
        top: '0',
        left: '0',
        visibility: 'hidden',
        overflow: 'hidden',
        whiteSpace: input.tagName === 'TEXTAREA' ? 'pre-wrap' : 'pre',
        overflowWrap: input.tagName === 'TEXTAREA' ? 'break-word' : 'normal',
    });
    const { value, selectionStart, selectionEnd } = input;
    const selected = document.createElement('span');
    selected.textContent = value.slice(selectionStart, selectionEnd);
    copy.append(value.slice(0, selectionStart), selected, value.slice(selectionEnd) || '.');
    document.body.append(copy);
    const origin = copy.getBoundingClientRect();
    const box = input.getBoundingClientRect();
    const rects = [...selected.getClientRects()]
        .filter((r) => r.width)
        .map((r) => ({
            left: box.left + r.left - origin.left - input.scrollLeft,
            right: box.left + r.right - origin.left - input.scrollLeft,
            top: box.top + r.top - origin.top - input.scrollTop,
        }));
    copy.remove();
    return rects;
}

function readSelection() {
    const active = document.activeElement;
    // Focus has moved on to the Comment button itself, so keep what was selected
    if (active?.closest?.('[data-workflow-selection-button]')) return;
    if (dragging) return;

    const field = active?.closest?.('[data-workflow-field]');
    if (!field) return selection.value && (selection.value = null);

    let quote;
    let rects;
    // Which time the words appear in the field, so a quote of a word used twice marks the one that was selected
    let nth = 0;
    if (typeof active.selectionStart === 'number' && active.matches('input, textarea')) {
        const raw = active.value.slice(active.selectionStart, active.selectionEnd);
        quote = raw.trim();
        rects = quote ? inputSelectionRects(active) : [];
        nth = quote ? inputMatches(active.value, quote).filter((i) => i < active.selectionStart + raw.indexOf(quote)).length : 0;
    } else {
        // Rich text (Bard): the selection's own lines
        const range = window.getSelection()?.rangeCount ? window.getSelection().getRangeAt(0) : null;
        quote = range && field.contains(range.commonAncestorContainer) ? range.toString().trim() : '';
        rects = quote ? [...range.getClientRects()].filter((r) => r.width) : [];
        const editor = quote && active.closest('[contenteditable="true"]');
        nth = editor ? Math.max(0, quoteRanges(editor, quote).findIndex((r) => r.compareBoundaryPoints(Range.START_TO_START, range) >= 0)) : 0;
    }
    // Measured only once there's a selection, as this runs on every move of the text cursor
    if (!quote || !rects.length) return selection.value && (selection.value = null);
    const box = field.getBoundingClientRect();
    const at = (x, y) => ({ x: x - box.left, y: y - box.top });

    const last = rects.at(-1);
    selection.value = { path: field.dataset.workflowField, label: field.dataset.workflowLabel, input: markRaw(active), quote, nth, end: at(last.right, last.top) };
}

// The thread whose words are lit up in its field: the one you're pointing at or in, in the comments card, or whose words you clicked
export const activeThread = ref(null);

// Where a quote's words are in a field's rich text: the nth place they appear (or the first, if the text has changed), as a Range, or null
// A paint passes in `texts`, so each field's text is gathered once rather than once per thread
function quoteRange(path, quote, nth = 0, texts = null) {
    if (!quote) return null;
    const nodes = texts ? (texts[path] ??= textNodes(editorFor(path))) : textNodes(editorFor(path));
    if (!nodes) return null;
    const ranges = quoteRanges(nodes, quote);
    return ranges[nth] ?? ranges[0] ?? null;
}
const editorFor = (path) => document.querySelector(`[data-workflow-field="${CSS.escape(path)}"] [contenteditable="true"]`);
function textNodes(editor) {
    if (!editor) return null;
    const nodes = [];
    const walker = document.createTreeWalker(editor, NodeFilter.SHOW_TEXT);
    for (let node = walker.nextNode(); node; node = walker.nextNode()) nodes.push(node);
    return nodes;
}
// Every place the words appear in rich text (an editor, or its text nodes), within a single run of text
function quoteRanges(editor, quote) {
    const ranges = [];
    for (const node of Array.isArray(editor) ? editor : textNodes(editor)) {
        for (let i = node.data.indexOf(quote); i >= 0; i = node.data.indexOf(quote, i + 1)) {
            const range = new Range();
            range.setStart(node, i);
            range.setEnd(node, i + quote.length);
            ranges.push(range);
        }
    }
    return ranges;
}
// Every place the words start in an input's text
const inputMatches = (text, quote) => {
    const starts = [];
    for (let i = text.indexOf(quote); i >= 0; i = text.indexOf(quote, i + 1)) starts.push(i);
    return starts;
};

// Selects a thread's words in its field and scrolls them into view: rich text with the page's selection, an input or textarea its own
// Scrolls a thread's quoted words to the middle of the page
export function showQuote(thread) {
    const range = quoteRange(thread.path, thread.quote, thread.nth);
    const target = range?.startContainer.parentElement ?? document.querySelector(`[data-workflow-field="${CSS.escape(thread.path)}"]`);
    target?.scrollIntoView({ block: 'center', behavior: 'smooth' });
}

// Starts a thread on what's selected, from the Comment button or ⌃⌘M (Ctrl+Alt+M off a Mac; macOS takes ⌘⌥M for Minimise All).
// Focus goes back to the field once it's sent or cancelled.
export function commentOnSelection() {
    const s = selection.value;
    if (!s) return;
    workflow.composing = { path: s.path, label: s.label, quote: s.quote, nth: s.nth, trigger: markRaw(s.input) };
    selection.value = null;
}

let watching = 0;
const onPointerDown = (event) => {
    // The selection's own + badge sits inside the field, and pressing it mustn't clear the selection it's about to comment on
    if (!event.target.closest?.('[data-workflow-field]') || event.target.closest('[data-workflow-selection-button]')) return;
    dragging = true;
    selection.value = null;
};
// Pressing words a thread quotes keeps focus out of the field, so it doesn't flash there on its way to the thread. A drag from there
// still selects, by hand.
let quoteDown = null;
const onQuoteMouseDown = (event) => {
    quoteDown = null;
    if (event.button || event.detail > 1 || event.shiftKey || event.metaKey || event.ctrlKey || event.altKey) return;
    const editor = painted.ranges.length ? event.target.closest?.('[data-workflow-field] [contenteditable="true"]') : null;
    const at = editor && document.caretRangeFromPoint?.(event.clientX, event.clientY);
    if (!at || !painted.ranges.some(({ range }) => range.isPointInRange(at.startContainer, at.startOffset))) return;
    event.preventDefault();
    quoteDown = { editor, at, x: event.clientX, y: event.clientY, dragged: false };
};
const onQuoteMouseMove = (event) => {
    if (!quoteDown || !(event.buttons & 1)) return;
    if (!quoteDown.dragged && Math.hypot(event.clientX - quoteDown.x, event.clientY - quoteDown.y) < 4) return;
    const to = document.caretRangeFromPoint?.(event.clientX, event.clientY);
    if (!to) return;
    if (!quoteDown.dragged) focusOn(quoteDown.editor, { preventScroll: true });
    quoteDown.dragged = true;
    window.getSelection().setBaseAndExtent(quoteDown.at.startContainer, quoteDown.at.startOffset, to.startContainer, to.startOffset);
};
const onPointerUp = (event) => {
    dragging = false;
    // A click with no drag opens the thread from where it was pressed; placing the cursor there now would focus the field
    const at = quoteDown && !quoteDown.dragged ? quoteDown.at : null;
    quoteDown = null;
    setTimeout(readSelection);
    setTimeout(() => openQuoteAtCaret(event.target, { at }));
};
// Over words an open thread quotes, the pointer becomes a hand, as they can be clicked. Highlights can't set a cursor, so the rich text
// under the pointer gets it instead, checked once a frame.
let pointedEditor = null;
let pointerFrame = 0;
const onPointerMove = (event) => {
    if (pointerFrame || dragging) return;
    pointerFrame = requestAnimationFrame(() => {
        pointerFrame = 0;
        const editor = painted.ranges.length ? event.target.closest?.('[data-workflow-field] [contenteditable="true"]') : null;
        const caret = editor && document.caretRangeFromPoint?.(event.clientX, event.clientY);
        const hit = caret && painted.ranges.find(({ range }) => range.isPointInRange(caret.startContainer, caret.startOffset));
        if (pointedEditor && pointedEditor !== editor) pointedEditor.style.removeProperty('cursor');
        pointedEditor = editor;
        if (editor) hit ? (editor.style.cursor = 'pointer') : editor.style.removeProperty('cursor');
        hoverQuote(hit);
    });
};

// The quote under the pointer, {thread, range}: its first comment shows under it (WorkflowQuotePreview)
export const hoveredQuote = ref(null);
function hoverQuote(hit) {
    if (hit?.thread.id === hoveredQuote.value?.thread.id) return;
    hoveredQuote.value = hit ? { thread: hit.thread, range: hit.range } : null;
}
document.addEventListener('scroll', () => hoveredQuote.value && hoverQuote(null), { capture: true, passive: true });

// A click in words an open thread quotes opens the field's comments, with that thread lit up
// Opens the thread whose words the cursor is in, if it's in some. A click takes you into its reply box; the shortcut leaves the cursor
// where it is, and takes you there if it's already open. Closing the card brings focus back to the same spot in the text.
function openQuoteAtCaret(target, { fromKeyboard = false, at = null } = {}) {
    const caret = window.getSelection();
    const editor = target.closest?.('[data-workflow-field] [contenteditable="true"]');
    if (!editor || (!at && !caret?.isCollapsed)) return false;
    const point = at ? [at.startContainer, at.startOffset] : [caret.anchorNode, caret.anchorOffset];
    const hit = painted.ranges.find(({ range }) => range.isPointInRange(...point));
    if (!hit) return false;
    const open = openCommentsField.value === hit.thread.path && activeThread.value === hit.thread.id;
    // It scrolls the card itself below, so lighting the thread up mustn't scroll it as well
    const goThere = !fromKeyboard || open;
    if (goThere) reopening.id = hit.thread.id;
    openCommentsField.value = hit.thread.path;
    activeThread.value = hit.thread.id;
    if (goThere) {
        const spot = at ? at.cloneRange() : caret.getRangeAt(0).cloneRange();
        // After the card's drawn, and after the watch that forgets the last return spot when a card opens
        setTimeout(() => {
            returnFocus.value = () => {
                focusOn(editor);
                caret.removeAllRanges();
                caret.addRange(spot);
            };
            const box = document.querySelector('.c-comments-card [data-workflow-thread][data-active] textarea');
            focusOn(box, { preventScroll: true });
            showThreadTop(box?.closest('[data-workflow-thread]'), box);
            reopening.id = null;
        });
    }
    return true;
}
// Brings the thread's top, and its quote, into view; if the thread's taller than the card, the reply box instead, as you'll type there
function showThreadTop(thread, box) {
    const scroller = thread?.closest('.c-comments-scroll');
    if (!scroller) return;
    const view = scroller.getBoundingClientRect();
    if (thread.offsetHeight > scroller.clientHeight - 24) return box?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    const top = scroller.scrollTop + thread.getBoundingClientRect().top - view.top - 12;
    scroller.scrollTo({ top, behavior: window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
}
// Where focus goes back to when the comments card closes, if not its field's comment badge
export const returnFocus = ref(null);
watch(openCommentsField, () => (returnFocus.value = null));
// With words selected the shortcut starts a thread on them; with the cursor in words a thread quotes, it opens that thread, and again
// takes you into its reply box
const onKey = (event) => {
    const shortcut = event.code === 'KeyM' && event.ctrlKey && (event.metaKey || event.altKey) && !event.shiftKey;
    if (!shortcut) return;
    if (selection.value) {
        event.preventDefault();
        commentOnSelection();
    } else if (openQuoteAtCaret(event.target, { fromKeyboard: true })) {
        event.preventDefault();
    }
};
const onSelectionChange = () => {
    readSelection();
    readCaretQuote();
};
// The quote the text cursor sits in, {thread, range}, which shows its first comment under it as hovering does
export const caretQuote = ref(null);
function readCaretQuote() {
    const caret = window.getSelection();
    const inEditor = caret?.isCollapsed && caret.anchorNode?.parentElement?.closest('[data-workflow-field] [contenteditable="true"]');
    const hit = (inEditor && painted.ranges.find(({ range }) => range.isPointInRange(caret.anchorNode, caret.anchorOffset))) || null;
    if (hit?.thread.id !== caretQuote.value?.thread.id) caretQuote.value = hit ? { thread: hit.thread, range: hit.range } : null;
}

// The entry form watches selections while it's open
export function watchSelections() {
    if (watching++) return;
    document.addEventListener('selectionchange', onSelectionChange);
    document.addEventListener('select', onSelectionChange, true);
    document.addEventListener('focusin', onSelectionChange);
    document.addEventListener('pointerdown', onPointerDown);
    document.addEventListener('mousedown', onQuoteMouseDown, true);
    document.addEventListener('mousemove', onQuoteMouseMove);
    document.addEventListener('pointerup', onPointerUp);
    document.addEventListener('pointermove', onPointerMove);
    document.addEventListener('keydown', onKey);
}

export function stopWatchingSelections() {
    if (--watching) return;
    document.removeEventListener('selectionchange', onSelectionChange);
    document.removeEventListener('select', onSelectionChange, true);
    document.removeEventListener('focusin', onSelectionChange);
    document.removeEventListener('pointerdown', onPointerDown);
    document.removeEventListener('mousedown', onQuoteMouseDown, true);
    document.removeEventListener('mousemove', onQuoteMouseMove);
    document.removeEventListener('pointerup', onPointerUp);
    document.removeEventListener('pointermove', onPointerMove);
    document.removeEventListener('keydown', onKey);
    selection.value = null;
    dragging = false;
}

// Highlights the words open threads quote in rich text, with the CSS Custom Highlight API (text inputs can't highlight part of their text).
// The thread that's lit up, and the words a new comment quotes as you write it, get a stronger highlight. Returns whether any open
// thread's words weren't found, as a rich text field may not have drawn its text yet.
const painted = { root: null, reference: null, ranges: [] };
// Bumped on each paint, so the quote counts can place themselves again
export const paintedQuotes = ref({ ranges: [] });
export function paintQuotes(root, reference) {
    if (!window.CSS?.highlights || !window.Highlight) return;
    Object.assign(painted, { root, reference });
    const texts = {};
    painted.ranges = threadsFor(reference)
        .filter((t) => t.quote && !t.resolved)
        .map((thread) => ({ thread, range: quoteRange(thread.path, thread.quote, thread.nth, texts) }))
        .filter(({ range }) => range);
    const missing = painted.ranges.length < threadsFor(reference).filter((t) => t.quote && !t.resolved).length;
    restyleQuotes();
    paintedQuotes.value = { ranges: markRaw([...painted.ranges]) };
    return missing;
}
// Which quotes are lit up, from the ranges already found: lighting a thread up doesn't need the text searched again
function restyleQuotes() {
    const active = painted.ranges.filter(({ thread }) => thread.id === activeThread.value).map(({ range }) => range);
    const writing = workflow.composing?.quote && quoteRange(workflow.composing.path, workflow.composing.quote, workflow.composing.nth);
    // While one's lit up, the others fade back to just an underline
    const others = active.length ? painted.ranges.filter(({ thread }) => thread.id !== activeThread.value).map(({ range }) => range) : [];
    CSS.highlights.set('workflow-comment', new Highlight(...(active.length ? active : painted.ranges.map(({ range }) => range))));
    CSS.highlights.set('workflow-comment-dim', new Highlight(...others));
    CSS.highlights.set('workflow-comment-active', new Highlight(...active, ...(writing ? [writing] : [])));
}
watch(activeThread, () => painted.root && window.Highlight && restyleQuotes());
watch(() => workflow.composing?.quote, () => painted.root && paintQuotes(painted.root, painted.reference));
const id = () => Math.random().toString(36).slice(2, 10);

function log(reference, type, text = null) {
    (workflow.activity[reference] ??= []).push({ type, by: me(), at: Date.now(), text });
}

// Review

// `to` is who it's sent to: a reviewer's name, or null for any of them
export function submitForReview(reference, note, to = null) {
    workflow.reviews[reference] = { state: 'in_review', note, to, by: me(), at: Date.now() };
    log(reference, 'submitted', note);
}

export function sendBack(reference, note) {
    workflow.reviews[reference] = { state: 'changes_requested', note, by: me(), at: Date.now() };
    log(reference, 'sent-back', note);
}

export function approve(reference) {
    delete workflow.reviews[reference];
    log(reference, 'approved');
}

// Suggestions

// The suggestions still waiting for an answer, by field path
export function suggestionsFor(reference) {
    return Object.fromEntries(Object.entries(workflow.suggestions[reference] ?? {}).filter(([, s]) => !s.accepted));
}

// Every suggestion, accepted ones too, for filling in the form: an accepted one stays until it's saved, so leaving the page doesn't lose it
export function allSuggestionsFor(reference) {
    return workflow.suggestions[reference] ?? {};
}

// Keeps what the field held before the first change, and drops the suggestion once it's typed back to that
export function recordSuggestion(reference, path, before, after) {
    const all = (workflow.suggestions[reference] ??= {});
    const first = all[path]?.before ?? before;
    if (JSON.stringify(first) === JSON.stringify(after)) {
        delete all[path];
        return;
    }
    all[path] = { before: first, after, by: me(), at: Date.now() };
}

// Accepting keeps the change in the form, until it's saved; rejecting drops it
export function resolveSuggestion(reference, path, accepted) {
    const suggestion = workflow.suggestions[reference]?.[path];
    if (!suggestion || suggestion.accepted) return;
    if (accepted) suggestion.accepted = true;
    else delete workflow.suggestions[reference][path];
    log(reference, accepted ? 'accepted' : 'rejected', path);
    return suggestion;
}

// Once the working copy is saved, the accepted changes are in it
export function forgetAccepted(reference) {
    const all = workflow.suggestions[reference] ?? {};
    Object.keys(all).forEach((path) => all[path].accepted && delete all[path]);
}

// Comments

export function threadsFor(reference) {
    return workflow.threads[reference] ?? [];
}

export function startThread(reference, { path = null, label = null, quote = null, nth = 0, text }) {
    const thread = { id: id(), path, label, quote, nth, resolved: false, comments: [{ id: id(), by: me(), text, at: Date.now() }] };
    (workflow.threads[reference] ??= []).push(thread);
    return thread;
}

export function reply(thread, text) {
    thread.comments.push({ id: id(), by: me(), text, at: Date.now() });
}

export function editComment(comment, text) {
    comment.text = text;
    comment.edited = true;
}

// Deleting a thread's last comment deletes the thread; returns whether it did
export function deleteComment(thread, comment) {
    thread.comments.splice(thread.comments.indexOf(comment), 1);
    if (thread.comments.length) return false;
    const list = Object.values(workflow.threads).find((threads) => threads.includes(thread));
    list?.splice(list.indexOf(thread), 1);
    return true;
}

// Deletes a field's resolved threads for good
export function clearResolved(reference, path) {
    workflow.threads[reference] = threadsFor(reference).filter((t) => t.path !== path || !t.resolved);
}

export function setResolved(thread, resolved) {
    thread.resolved = resolved;
}

export function startAgain(reference) {
    delete workflow.reviews[reference];
    delete workflow.suggestions[reference];
    delete workflow.threads[reference];
    delete workflow.activity[reference];
}

export function timeAgo(at) {
    const minutes = Math.round((Date.now() - at) / 60000);
    if (minutes < 1) return __('just now');
    if (minutes < 60) return __(':count min ago', { count: minutes });
    if (minutes < 60 * 24) return __(':count hr ago', { count: Math.round(minutes / 60) });
    return __(':count days ago', { count: Math.round(minutes / 60 / 24) });
}
