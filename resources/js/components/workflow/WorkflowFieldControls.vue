<script>
import { reactive } from 'vue';
// The fields showing their suggestion, shared by the badge in the label and the parts in and under the field
const comparing = reactive(new Set());
// The fields with a text box to show it in, so the part below stays empty. Only the part in the field can tell, so it's shared.
const inFields = reactive(new Set());
</script>

<script setup>
import { computed, markRaw, nextTick, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import { Icon } from '@ui';
import diffWords from './diff-words.js';
import { workflow, suggestionsFor, threadsFor, resolveSuggestion, selection, commentOnSelection, openCommentsField } from './use-workflow.js';
import shortcutLabel from '@/util/shortcutLabel.js';

// Prototype: a field's part in the review workflow. In its label row: a suggestion's badge (with Accept and Reject for the approver, Undo
// for the writer), and on the field's right edge (part="tab") a comment badge that opens its comments in the sidebar. The badge shows
// what the suggestion changed, word by word, laid over the field's text (part="field"), as the AI branch's Changed by AI badge does; a
// field with no text box of its own (like Bard) shows it under the field instead (part="below").
const props = defineProps({
    part: { type: String, required: true },
    reference: { type: String, required: true },
    path: { type: String, required: true },
    label: { type: String, default: '' },
    /** The field's input, so a comment can quote what's selected in it */
    fieldId: { type: String, default: null },
});

const emit = defineEmits(['set-value']);

// What's selected in this field, for the Comment bubble by the selection (see `selection` in use-workflow.js)
const selected = computed(() => (selection.value?.path === props.path ? selection.value : null));
// Ctrl+Cmd+M on a Mac, Ctrl+Alt+M elsewhere (see commentOnSelection)
const shortcut = shortcutLabel('mod+m').startsWith('Cmd') ? 'Ctrl+Cmd+M' : 'Ctrl+Alt+M';

// Its bottom sits 2px above the selection's last line, starting just after the last letter
const bubbleStyle = computed(() => ({ left: `${selected.value.end.x + 2}px`, top: `${selected.value.end.y - 26}px` }));

const suggestion = computed(() => suggestionsFor(props.reference)[props.path] ?? null);
const threads = computed(() => threadsFor(props.reference).filter((t) => t.path === props.path));
const openCount = computed(() => threads.value.filter((t) => !t.resolved).length);
const isApprover = computed(() => workflow.role === 'approver');

// Closed to start with, so the field reads as it now is; the badge opens the changes
const key = computed(() => `${props.reference}:${props.path}`);
const open = computed({ get: () => comparing.has(key.value), set: (value) => (value ? comparing.add(key.value) : comparing.delete(key.value)) });

// In the field: laid over its text box, with the box's own padding, type and border, so the words sit where the box's do
const anchor = useTemplateRef('anchor');
const box = ref(null);
const boxStyle = ref({});

// The field's box, round its fieldtype (see Field.vue)
const fieldBox = (el) => el?.closest('[data-workflow-field]');

// Bard's editor, which a suggestion's preview takes the place of, as the AI branch does. Not the preview itself, which takes its classes.
const bard = ref(null);
const proseClass = ref('');
const suggestionName = computed(() => (props.part === 'label' && suggestion.value ? (isApprover.value ? __('Suggested by :name', { name: suggestion.value.by }) : __('Your suggestion')) : ''));
const showingInBard = computed(() => props.part === 'field' && open.value && !!bard.value && !!suggestion.value);
const editorIn = (wrapper) => wrapper?.querySelector('.bard-editor .ProseMirror:not([data-workflow-preview], [data-workflow-preview] *)') ?? null;

function measure() {
    const wrapper = fieldBox(anchor.value);
    const prose = editorIn(wrapper);
    bard.value = prose;
    if (prose) proseClass.value = [...prose.classList].filter((name) => name !== 'ProseMirror-focused').join(' ');
    const field = wrapper?.querySelector('.bard-fieldtype, .replicator-fieldtype, .grid-fieldtype')
        ? null
        : wrapper?.querySelector('input:not([aria-hidden]), textarea:not([aria-hidden])');
    box.value = field ?? null;
    if (!field) return;
    const css = getComputedStyle(field);
    boxStyle.value = {
        padding: css.padding,
        // A div's text sits half a pixel higher than an input's (the AI branch found the same), so it's nudged down to match. A textarea's
        // already lines up.
        paddingTop: field.tagName === 'INPUT' ? `calc(${css.paddingTop} + 0.5px)` : css.paddingTop,
        // Longhands rather than the font shorthand, and the font's features too, as the AI branch's field-overlay.js does
        fontFamily: css.fontFamily,
        fontSize: css.fontSize,
        fontWeight: css.fontWeight,
        letterSpacing: css.letterSpacing,
        fontFeatureSettings: css.fontFeatureSettings,
        fontVariationSettings: css.fontVariationSettings,
        lineHeight: css.lineHeight,
        color: css.color,
        borderWidth: css.borderWidth,
        borderRadius: css.borderRadius,
    };
}

if (props.part === 'field') {
    watch(open, () => nextTick(measure), { immediate: true });
    // Going into the field to edit it puts it back to plain text, so you're typing into what you can see
    watch(anchor, (el, old) => {
        fieldBox(old)?.removeEventListener('focusin', stopComparing);
        fieldBox(el)?.addEventListener('focusin', stopComparing);
    });
    watch(
        () => !!box.value || !!bard.value,
        (has) => (has ? inFields.add(key.value) : inFields.delete(key.value)),
        { immediate: true },
    );
    // Bard's editor is hidden while the suggestion's preview shows in its place
    watch(showingInBard, (showing) => bard.value && (bard.value.style.display = showing ? 'none' : ''));
    onBeforeUnmount(() => {
        inFields.delete(key.value);
        if (bard.value) bard.value.style.display = '';
    });
}
const showBelow = computed(() => !inFields.has(key.value));

function stopComparing(event) {
    // Not for the First change pill, which sits in the field's box
    if (event?.target?.closest?.('.c-change-pill')) return;
    open.value = false;
}

const text = (value) => (value == null ? '' : typeof value === 'string' ? value : null);
const parts = computed(() => {
    if (!suggestion.value) return [];
    const before = text(suggestion.value.before);
    const after = text(suggestion.value.after);
    if (before === null || after === null) return null;
    return diffWords(before, after).map((part) => ({ ...part, text: part.text + ' ' }));
});

// Bard's blocks before and after, lined up as the AI branch does (see its AiChangeControls.vue): a block that was kept, however reworded,
// pairs with the one it became (they share most of their words); one that was cut has nothing after it, and one added nothing before it
const blockText = (node) => (node.type === 'text' ? node.text : (node.content ?? []).map(blockText).join(''));
const blocksOf = (value) =>
    (Array.isArray(value) ? value : [])
        .filter((node) => ['paragraph', 'heading'].includes(node.type))
        .map((node) => ({ type: node.type, level: node.attrs?.level, text: blockText(node) }))
        .filter((block) => block.text.trim());
const wordSet = (text) => new Set(text.toLowerCase().match(/[\p{L}\p{N}']+/gu) ?? []);
function alike(a, b) {
    const x = wordSet(a);
    const y = wordSet(b);
    if (!x.size || !y.size) return false;
    let shared = 0;
    x.forEach((word) => y.has(word) && shared++);
    return shared / Math.min(x.size, y.size) >= 0.5;
}
function rowsFor(change) {
    const before = blocksOf(change.before);
    const after = blocksOf(change.after);
    const rows = [];
    let j = 0;
    before.forEach((block) => {
        const match = after.findIndex((next, k) => k >= j && next.type === block.type && alike(block.text, next.text));
        if (match === -1) return rows.push({ ...block, before: block.text, after: null, changed: true });
        for (; j < match; j++) rows.push({ ...after[j], before: '', after: after[j].text, changed: true });
        rows.push({ ...block, before: block.text, after: after[j].text, changed: block.text !== after[j].text });
        j++;
    });
    for (; j < after.length; j++) rows.push({ ...after[j], before: '', after: after[j].text, changed: true });
    return rows;
}
const bardChanges = computed(() => (showingInBard.value ? rowsFor(suggestion.value) : []));

// While a suggestion's open and its first change is off screen, a pill at the foot of the screen takes you to it
const overlay = useTemplateRef('overlay');
const changeBelow = ref(false);
const pillLeft = ref(null);
let changeObserver = null;
const firstChange = () => bard.value?.parentElement?.querySelector('[data-workflow-preview] [data-changed]') ?? overlay.value ?? null;
async function watchChange() {
    changeObserver?.disconnect();
    changeBelow.value = false;
    if (props.part !== 'field' || !open.value) return;
    await nextTick();
    await new Promise(requestAnimationFrame);
    const first = firstChange();
    if (!first) return;
    // Centred on the field's column, under the text you're reading
    const w = fieldBox(anchor.value).getBoundingClientRect();
    pillLeft.value = `${w.left + w.width / 2}px`;
    // Stays until the change is 80px into view, so it's clear of the pill before the pill goes
    changeObserver = new IntersectionObserver(([entry]) => (changeBelow.value = !entry.isIntersecting && entry.boundingClientRect.top > 0), { rootMargin: '0px 0px -80px 0px' });
    changeObserver.observe(first);
}
// Scrolls the change to the middle of the screen, then hands focus back to the badge without scrolling, as the pill goes
function goToChange() {
    firstChange()?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    fieldBox(anchor.value)?.parentElement?.querySelector(':scope > [data-ui-field-header] .c-suggestion-badge')?.focus({ preventScroll: true });
}
// What the suggestion does, for the pill
const changeSummary = computed(() => {
    const rows = bardChanges.value;
    const count = (n, one, many) => (n ? `${n} ${n === 1 ? one : many}` : '');
    const cut = rows.filter((r) => r.after === null).length;
    const added = rows.filter((r) => r.changed && !r.before).length;
    const reworded = rows.filter((r) => r.changed && r.before && r.after !== null).length;
    return (
        [count(cut, __('paragraph cut'), __('paragraphs cut')), count(added, __('paragraph added'), __('paragraphs added')), count(reworded, __('paragraph reworded'), __('paragraphs reworded'))]
            .filter(Boolean)
            .join(' · ') || __('First change')
    );
});
if (props.part === 'field') {
    watch(open, watchChange);
    onBeforeUnmount(() => changeObserver?.disconnect());
}

// Added words in yellow and cut ones struck through in red, as the AI prototype shows its changes
const partClass = (type) => ({
    'rounded-sm bg-yellow-100 text-gray-900 dark:bg-transparent dark:text-yellow-300': type === 'added',
    'rounded-sm bg-red-50 text-red-700 line-through dark:bg-transparent dark:text-red-400': type === 'removed',
});

// Accept, Reject and Undo go with the badge, so focus moves on to the field's comment control
const refocus = () => nextTick(() => commentControl()?.focus());

// Acting on a suggestion closes it too, so a later suggestion on the field starts closed
function accept() {
    resolveSuggestion(props.reference, props.path, true);
    open.value = false;
    refocus();
}

// Rejecting (or the writer undoing) puts back what the field held before
function reject() {
    const old = resolveSuggestion(props.reference, props.path, false);
    if (old) emit('set-value', old.before);
    open.value = false;
    refocus();
}

// The field's comments open in a panel at the top of the sidebar, which stays in view as you scroll (see WorkflowSidebarComments.vue)
const expanded = computed(() => openCommentsField.value === props.path || (!openCommentsField.value && workflow.composing?.path === props.path));

function commentButtonClicked(event) {
    // With words selected, or on a field with none, it's a new comment (quoting the words), written in the sidebar's panel
    if (selection.value?.path === props.path || !threads.value.length) {
        openCommentsField.value = props.path;
        return comment(event);
    }
    openCommentsField.value = expanded.value ? null : props.path;
}

// The badge is a different part from the one acting on it, so it's found by its path
const commentControl = () => document.querySelector(`[data-workflow-comment-control="${CSS.escape(props.path)}"]`);

// The badge sits on the field's right edge (part="tab", at the start of the field's box, so Tab reaches it before the field). It only
// sticks on a field taller than 75vh, where its top can scroll away while you're still in it
const place = useTemplateRef('place');
const tall = ref(false);
// A field with another beside it, on its right, has no room for the badge across its edge
const besideAnother = ref(false);
const measureTall = () => {
    const box = place.value?.parentElement;
    tall.value = (box?.offsetHeight ?? 0) > window.innerHeight * 0.75;
    const row = box?.closest('.publish-fields');
    besideAnother.value = !!row && row.getBoundingClientRect().right - box.getBoundingClientRect().right > 16;
};
let tallObserver = null;
watch(place, (el) => {
    tallObserver?.disconnect();
    window.removeEventListener('resize', measureTall);
    if (!el) return;
    tallObserver = new ResizeObserver(measureTall);
    tallObserver.observe(el.parentElement);
    window.addEventListener('resize', measureTall);
});
onBeforeUnmount(() => {
    tallObserver?.disconnect();
    window.removeEventListener('resize', measureTall);
});

// Starts a thread on this field, quoting whatever's selected in it (in rich text, the page's selection)
function comment(event) {
    if (selection.value?.path === props.path) {
        workflow.composing = { path: props.path, label: props.label, quote: selection.value.quote, nth: selection.value.nth, trigger: markRaw(event.currentTarget) };
        selection.value = null;
        return;
    }
    // The field's wrapper and its input share the id, so look inside for the input
    const wrapper = props.fieldId ? document.getElementById(props.fieldId) : null;
    const input = wrapper?.matches('input, textarea') ? wrapper : wrapper?.querySelector('input, textarea');
    const quote = input && typeof input.selectionStart === 'number' && input.selectionEnd > input.selectionStart
        ? input.value.slice(input.selectionStart, input.selectionEnd)
        : null;
    workflow.composing = { path: props.path, label: props.label, quote, trigger: markRaw(event.currentTarget) };
}
</script>

<template>
    <!-- The label's own 20px high, whatever's in it: Undo (or Accept and Reject) is a little taller than the badge, so opening it would
         otherwise make the row grow and nudge everything down -->
    <!-- Clicks stop here: this sits in the field's <label>, and Bard focuses its editor when its label is clicked -->
    <span v-if="part === 'label' && suggestion" class="ms-2 inline-flex h-5 items-center gap-1 align-top text-2xs font-normal text-gray-500 dark:text-gray-400" @click.stop>
        <template v-if="suggestion">
            <button
                type="button"
                class="c-suggestion-badge"
                :aria-expanded="open"
                :aria-label="open ? __('Hide the suggestion') : __('Show the suggestion')"
                @click="open = !open"
            >
                <span class="st-text-trim-optical">{{ suggestionName }}</span>
                <!-- The chevron's ink sits low in its box: lifted half a pixel, and turned about the ink's centre, so it's level open or closed -->
                <Icon name="chevron-down" class="relative -top-[0.5px] size-2.5! origin-[50%_54%] transition-transform" :class="{ 'rotate-180': open }" />
            </button>
            <!-- Accept and Reject, or Undo, only while the badge is open, so the label row is just the badge until you look at the change -->
            <template v-if="isApprover && open">
                <button type="button" data-workflow-accept class="cursor-pointer rounded-md px-1 py-0.5 hover:bg-yellow-50 hover:text-yellow-900 dark:hover:bg-gray-800 dark:hover:text-yellow-300" @click="accept">
                    <Icon name="checkmark" class="inline size-3! -mt-0.5 me-0.5 align-middle" />{{ __('Accept') }}
                </button>
                <button type="button" data-workflow-reject class="cursor-pointer rounded-md px-1 py-0.5 hover:bg-red-50 hover:text-red-700 dark:hover:bg-gray-800 dark:hover:text-red-400" @click="reject">
                    <Icon name="x" class="inline size-3! -mt-0.5 me-0.5 align-middle" />{{ __('Reject') }}
                </button>
            </template>
            <!-- The same undo icon as the AI prototype's Undo -->
            <button v-else-if="open" type="button" class="cursor-pointer rounded-md px-1 py-0.5 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-800 dark:hover:text-white" @click="reject">
                <Icon name="undo" class="inline size-3! -mt-0.5 me-0.5 align-middle" />{{ __('Undo') }}
            </button>
        </template>
    </span>

    <!-- A badge on the field's edge (part="tab", at the start of the field's box) that shows how many threads are open, shows and hides
         them, and starts a new one. Yellow while any are open, otherwise white and only there on hover. It sticks to the top as you scroll,
         as the comments card does, and leaves with the field's end -->
    <span
        v-else-if="part === 'tab'"
        ref="place"
        :class="['c-comment-badge-place', { 'is-tall': tall, 'is-beside-another': besideAnother, 'is-hover-only': !openCount }]"
    >
        <span class="c-comment-badge-pin">
            <button
                type="button"
                :data-workflow-comment-control="path"
                class="c-comment-badge inline-flex h-5 cursor-pointer items-center gap-1 rounded-md px-1 text-2xs font-normal"
                :class="{ 'is-empty': !openCount }"
                :aria-label="openCount === 1 ? __('Comment on :field (1 open thread)', { field: label }) : openCount ? __('Comment on :field (:count open threads)', { count: openCount, field: label }) : __('Comment on :field', { field: label })"
                :aria-expanded="threads.length ? expanded : null"
                :data-workflow-comments-open="expanded ? '' : null"
                v-tooltip="threads.length ? (expanded ? __('Hide comments') : __('Show comments')) : __('Comment (select text first to quote it)')"
                @mousedown.prevent
                @click="commentButtonClicked"
            >
                <Icon name="mail-chat-bubble-text" class="size-3.5!" />
                <span v-if="openCount">{{ openCount }}</span>
                <!-- With none open: a tick where the count goes if they're all resolved, or a plus before it has any -->
                <Icon v-else-if="threads.length" name="checkmark-circle" class="size-2.5!" />
                <span v-else class="st-text-trim-optical" aria-hidden="true">+</span>
            </button>
        </span>
    </span>

    <!-- A white + badge, as on a field with no comments, just above the end of selected text, to comment on it -->
    <button
        v-else-if="part === 'selection' && selected"
        type="button"
        data-workflow-selection-button
        class="c-comment-badge is-empty is-floating absolute text-2xs font-normal focus-visible:outline-2 focus-visible:outline-blue-400"
        :style="bubbleStyle"
        :aria-label="__('Comment on the selected text (:shortcut)', { shortcut })"
        v-tooltip="__('Comment (:shortcut)', { shortcut })"
        @mousedown.prevent
        @click="commentOnSelection"
    >
        <Icon name="mail-chat-bubble-text" class="size-3.5!" />
        <span class="st-text-trim-optical" aria-hidden="true">+</span>
    </button>

    <!-- In the field, while the badge has it open: laid over its text box, growing taller than it if the cut words need the room -->
    <template v-else-if="part === 'field' && suggestion">
        <span ref="anchor" hidden />
        <div
            v-if="open && box && parts"
            ref="overlay"
            aria-hidden="true"
            :style="boxStyle"
            class="pointer-events-none absolute inset-x-0 top-0 z-(--z-index-above) min-h-full overflow-hidden border-solid border-gray-300 bg-white whitespace-pre-wrap antialiased dark:border-white/10 dark:bg-gray-900"
        >
            <span v-for="(p, i) in parts" :key="i" :class="partClass(p.type)">{{ p.text }}</span>
        </div>
        <!-- At the foot of the screen while the suggestion's first change is below it, saying what it does -->
        <button
            v-if="changeBelow"
            type="button"
            class="c-change-pill"
            :style="{ left: pillLeft }"
            @click="goToChange"
        >
            <span class="c-change-pill_icon"><Icon name="arrow-down" /></span>
            <!-- In a span, as text-box doesn't reach text sitting straight in a flex button -->
            <span class="st-text-trim-optical">{{ changeSummary }}</span>
        </button>
        <!-- In Bard, in the editor's place, with its classes so it takes the field's own type and spacing: block by block, what was cut struck
             through and what was added in yellow, as the AI branch shows its changes -->
        <Teleport v-if="showingInBard" :to="bard.parentElement">
            <div data-workflow-preview aria-hidden="true" :class="proseClass">
                <component :is="row.type === 'heading' ? `h${row.level ?? 2}` : 'p'" v-for="(row, i) in bardChanges" :key="i" :data-changed="row.changed || undefined">
                    <span v-if="row.after === null" :class="partClass('removed')">{{ row.before }}</span>
                    <template v-else-if="row.changed">
                        <template v-for="(p, k) in diffWords(row.before, row.after)" :key="k">
                            <span :class="partClass(p.type)">{{ p.text }}</span>{{ ' ' }}
                        </template>
                    </template>
                    <template v-else>{{ row.before }}</template>
                </component>
            </div>
        </Teleport>
    </template>

    <div
        v-else-if="part === 'below' && suggestion && open && showBelow"
        class="mt-2 space-y-2"
    >
        <!-- Under the field, for one with no text box of its own: just the changes, a little smaller than the field's text, with no box,
             as in the AI prototype -->
        <p v-if="suggestion && open && showBelow" class="px-1 text-xs/5 text-gray-700 dark:text-gray-300">
            <template v-if="parts">
                <span v-for="(p, i) in parts" :key="i" :class="partClass(p.type)">{{ p.text }}</span>
            </template>
            <template v-else>{{ __('Changed') }}</template>
        </p>
    </div>
</template>

<style>
/* Words that an open comment thread quotes, in rich text: a yellow underline over a faint wash */
/* Scoped to the editor: an unscoped ::highlight rule restyles the whole page on every DOM change */
.ProseMirror ::highlight(workflow-comment) {
    background-color: oklch(from var(--color-yellow-100) l c h / 0.6);
    text-decoration: underline solid var(--color-yellow-300) 2px;
    text-underline-offset: 3px;
}
.dark .ProseMirror ::highlight(workflow-comment) {
    background-color: rgb(161 98 7 / 0.2);
    text-decoration-color: var(--color-yellow-700);
}
/* A thread's quote in the card, marked as in the field: washed when lit, others just underlined */
.c-thread-quote {
    width: fit-content;
    background-color: oklch(from var(--color-yellow-100) l c h / 0.6);
    color: var(--color-gray-800);
    text-decoration: underline solid var(--color-yellow-300) 2px;
    text-underline-offset: 3px;
}
:is([data-active] .c-thread-quote, p.c-thread-quote) { background-color: var(--color-yellow-100); }
.c-comments-card:has([data-active]) [data-workflow-thread]:not([data-active]) .c-thread-quote {
    background-color: transparent;
}
.dark .c-thread-quote { background-color: rgb(161 98 7 / 0.2); color: var(--color-gray-200); text-decoration-color: var(--color-yellow-700); }
.dark :is([data-active] .c-thread-quote, p.c-thread-quote) { background-color: rgb(161 98 7 / 0.4); }
.dark .c-comments-card:has([data-active]) [data-workflow-thread]:not([data-active]) .c-thread-quote { background-color: transparent; }

/* The thread that's lit up, and the words a new comment quotes as you write it */
.ProseMirror ::highlight(workflow-comment-active) {
    background-color: var(--color-yellow-100);
    text-decoration: underline solid var(--color-yellow-300) 2px;
    text-underline-offset: 3px;
}
.dark .ProseMirror ::highlight(workflow-comment-active) {
    background-color: rgb(161 98 7 / 0.4);
    text-decoration-color: var(--color-yellow-700);
}

/* The other quotes while one thread's lit up: the lit quote's underline, without its wash */
.ProseMirror ::highlight(workflow-comment-dim) {
    text-decoration: underline solid var(--color-yellow-300) 2px;
    text-underline-offset: 3px;
}
.dark .ProseMirror ::highlight(workflow-comment-dim) {
    text-decoration-color: var(--color-yellow-700);
}

/* A strip down the field's right border, from its first line to its end */
.c-comment-badge-place {
    position: absolute;
    top: 0.5rem;
    inset-inline-start: calc(100% - 0.75rem);
    /* Above Bard's sticky toolbar (--z-index-portal), as Grid's sticky header is */
    z-index: calc(var(--z-index-portal) + 1);
    bottom: 0;
    pointer-events: none;
}
.c-comment-badge-pin {
    display: flex;
    pointer-events: auto;
}
/* On a field with another to its right: at the end of the label row, centred on it */
.c-comment-badge-place.is-beside-another {
    top: -1.875rem;
    inset-inline-start: auto;
    inset-inline-end: 0;
}
/* On fields taller than 75vh: sticks level with the card's notch (0.75rem + 21px − 12px) */
.is-tall > .c-comment-badge-pin {
    position: sticky;
    top: calc(0.75rem + 9px);
}

/* The comment badge, suggestion badge and First change pill: round and pale yellow */
:is(.c-comment-badge, .c-suggestion-badge, .c-change-pill) {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding-inline: 0.5rem;
    border: 1px solid var(--color-yellow-300);
    border-radius: 999px;
    background: var(--color-yellow-100);
    color: var(--color-yellow-950);
    font-weight: 500;
    box-shadow: var(--shadow-ui-sm);
    cursor: pointer;
}
:is(.c-comment-badge, .c-suggestion-badge, .c-change-pill):hover {
    background: var(--color-yellow-200);
}
.c-comment-badge {
    height: 1.5rem;
    /* Same-width digits, so the badge doesn't change size as its count does */
    font-variant-numeric: tabular-nums;
}
/* While one field's comments are open, the other badges go paler, back to normal on hover or focus */
:root:has([data-workflow-comments-open]) .c-comment-badge:not(.is-empty, [data-workflow-comments-open], :hover, :focus-visible) {
    background: color-mix(in oklab, var(--color-yellow-100) 40%, white);
}
/* The badge by selected text, with a tight contact shadow, above Bard's sticky toolbar */
.c-comment-badge.is-floating {
    z-index: var(--z-index-draggable);
    box-shadow: 0 1px 1px rgb(0 0 0 / 0.08), 0 2px 4px rgb(0 0 0 / 0.08);
}
/* A field's comment badge with no open threads: white with a grey edge */
.c-comment-badge.is-empty {
    border-color: var(--color-gray-300);
    background: white;
    color: var(--color-gray-600);
}
.c-comment-badge.is-empty:hover {
    background: var(--color-gray-50);
    color: var(--color-gray-900);
}
.dark .c-comment-badge.is-empty {
    border-color: var(--color-gray-700);
    background: var(--color-gray-800);
    color: var(--color-gray-200);
}
.dark .c-comment-badge.is-empty:hover {
    background: var(--color-gray-700);
}
/* A badge with no open threads shows only while its field's hovered or focused, or its card is open */
@media (hover: hover) {
    [data-ui-input-group]:not(:hover, :focus-within) .c-comment-badge-place.is-hover-only:not(:has([data-workflow-comments-open])) {
        opacity: 0;
    }
}
.c-comment-badge-place.is-hover-only {
    transition: opacity 150ms ease-out;
}
/* While text in the field is selected, its + badge steps aside for the selection's */
[data-ui-input-group]:has([data-workflow-selection-button]) .c-comment-badge-place.is-hover-only {
    opacity: 0;
}
/* 24px round the field also counts as hovering it, padded out without moving anything */
[data-ui-input-group]:has(.c-comment-badge-place.is-hover-only) {
    margin: -24px;
    padding: 24px;
}
/* At the label row's 20px, with grey text */
.c-suggestion-badge {
    height: 1.25rem;
    color: var(--color-gray-900);
}
/* Negative margins cancel the arrow's spare sides; lifted so its foot sits on the text's baseline */
.c-change-pill_icon {
    display: flex;
}
.c-change-pill_icon svg {
    width: auto;
    height: 0.632rem;
    margin-inline: -0.46px -0.3px;
    translate: 0 -1.3px;
}
/* At the foot of the screen while the suggestion's first change is below it */
.c-change-pill {
    position: fixed;
    bottom: 1rem;
    left: 50%;
    z-index: calc(var(--z-index-portal) + 1);
    translate: -50% 0;
    height: 1.75rem;
    gap: 0.4375rem;
    padding-inline: 0.75rem;
    font-size: 0.75rem;
    box-shadow: var(--shadow-ui-md);
}
</style>
