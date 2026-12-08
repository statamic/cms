<script>
import { reactive } from 'vue';
// The fields showing their suggestion, shared by the badge in the label and the parts in and under the field
const comparing = reactive(new Set());
// The fields with a text box to show it in, so the part below stays empty. Only the part in the field can tell, so it's shared.
const inFields = reactive(new Set());
</script>

<script setup>
import { computed, markRaw, nextTick, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import { Badge, Button, Icon } from '@ui';
import diffWords from './diff-words.js';
import WorkflowComments from './WorkflowComments.vue';
import { workflow, suggestionsFor, threadsFor, resolveSuggestion, selection, commentOnSelection, showingThreads } from './use-workflow.js';
import shortcutLabel from '@/util/shortcutLabel.js';

// Prototype: a field's part in the review workflow. In its label row: a suggestion's badge (with Accept and Reject for the approver, Undo
// for the writer), and a comment button with the count of open threads. The badge shows what the suggestion changed, word by word, laid
// over the field's text (part="field"), as the AI branch's Changed by AI badge does; a field with no text box of its own (like Bard) shows
// it under the field instead (part="below"), along with its threads.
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
const shortcut = shortcutLabel('mod+alt+m');

// Its bottom sits 2px above the selection's last line, starting just after the last letter
const bubbleStyle = computed(() => ({ left: `${selected.value.end.x + 2}px`, top: `${selected.value.end.y - 34}px` }));

const suggestion = computed(() => suggestionsFor(props.reference)[props.path] ?? null);
const threads = computed(() => threadsFor(props.reference).filter((t) => t.path === props.path));
const openCount = computed(() => threads.value.filter((t) => !t.resolved).length);
const isApprover = computed(() => workflow.role === 'approver');
const composingHere = computed(() => workflow.composing?.path === props.path);

// Closed to start with, so the field reads as it now is; the badge opens the changes
const key = computed(() => `${props.reference}:${props.path}`);
const open = computed({ get: () => comparing.has(key.value), set: (value) => (value ? comparing.add(key.value) : comparing.delete(key.value)) });

// In the field: laid over its text box, with the box's own padding, type and border, so the words sit where the box's do
const anchor = useTemplateRef('anchor');
const box = ref(null);
const boxStyle = ref({});

// The field's box, round its fieldtype (see Field.vue)
const fieldBox = (el) => el?.closest('[data-workflow-field]');

function measure() {
    const wrapper = fieldBox(anchor.value);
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
    watch(box, (has) => (has ? inFields.add(key.value) : inFields.delete(key.value)), { immediate: true });
    onBeforeUnmount(() => inFields.delete(key.value));
}
const showBelow = computed(() => !inFields.has(key.value));

function stopComparing() {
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

// Added words in yellow and cut ones struck through in red, as the AI prototype shows its changes
const partClass = (type) => ({
    'rounded-sm bg-yellow-100 text-gray-900 dark:bg-transparent dark:text-yellow-300': type === 'added',
    'rounded-sm bg-red-50 text-red-700 line-through dark:bg-transparent dark:text-red-400': type === 'removed',
});

// Accept, Reject and Undo go with the badge, so focus moves on to the comment button beside them
const commentButton = ref(null);
const refocus = () => nextTick(() => commentButton.value?.focus());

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

// A field's threads are folded away: its comment count shows and hides them, and on a field with none it starts one
const threadsShown = computed({
    get: () => showingThreads.has(key.value),
    set: (value) => (value ? showingThreads.add(key.value) : showingThreads.delete(key.value)),
});

function commentButtonClicked(event) {
    // With words selected, it's always a new comment quoting them
    if (selection.value?.path === props.path || !threads.value.length) return comment(event);
    threadsShown.value = !threadsShown.value;
}

// Starts a thread on this field, quoting whatever's selected in it (in rich text, the page's selection)
function comment(event) {
    if (selection.value?.path === props.path) {
        workflow.composing = { path: props.path, label: props.label, quote: selection.value.quote, trigger: markRaw(event.currentTarget) };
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
    <span v-if="part === 'label'" class="ms-2 inline-flex h-5 items-center gap-1 align-top text-2xs font-normal text-gray-500 dark:text-gray-400">
        <template v-if="suggestion">
            <button type="button" class="group/badge cursor-pointer" :aria-expanded="open" :aria-label="open ? __('Hide the suggestion') : __('Show the suggestion')" @click="open = !open">
                <Badge
                    size="sm"
                    icon-append="chevron-down"
                    :class="['bg-yellow-50 border-yellow-400 text-yellow-900 group-hover/badge:bg-yellow-100 dark:bg-yellow-900/30 dark:text-yellow-300 [&_svg]:transition-transform', open ? '[&_svg]:rotate-180' : '']"
                    :text="isApprover ? __('Suggested by :name', { name: suggestion.by }) : __('Your suggestion')"
                />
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
        <!-- At the end of the label row, as in EmDash: shows how many threads are open, and starts a new one -->
        <button
            ref="commentButton"
            type="button"
            class="inline-flex cursor-pointer items-center gap-1 rounded-md px-1 py-0.5 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-800 dark:hover:text-white"
            :class="{ 'text-amber-700 dark:text-amber-400': openCount }"
            :aria-label="openCount === 1 ? __('Comment on :field (1 open thread)', { field: label }) : openCount ? __('Comment on :field (:count open threads)', { count: openCount, field: label }) : __('Comment on :field', { field: label })"
            :aria-expanded="threads.length ? threadsShown : null"
            v-tooltip="threads.length ? (threadsShown ? __('Hide comments') : __('Show comments')) : __('Comment (select text first to quote it)')"
            @mousedown.prevent
            @click="commentButtonClicked"
        >
            <Icon name="mail-chat-bubble-text" class="size-3.5!" />
            <span v-if="openCount">{{ openCount }}</span>
        </button>
    </span>

    <!-- A round bubble just above the end of selected text, to comment on it -->
    <button
        v-else-if="part === 'selection' && selected"
        type="button"
        data-workflow-selection-button
        class="absolute z-(--z-index-above) flex size-8 cursor-pointer items-center justify-center rounded-full border border-gray-300 bg-white text-gray-700 shadow-md hover:bg-gray-50 hover:text-gray-950 focus-visible:outline-2 focus-visible:outline-blue-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
        :style="bubbleStyle"
        :aria-label="__('Comment on the selected text (:shortcut)', { shortcut })"
        v-tooltip="__('Comment (:shortcut)', { shortcut })"
        @mousedown.prevent
        @click="commentOnSelection"
    >
        <Icon name="mail-chat-bubble-text" class="size-4" />
    </button>

    <!-- In the field, while the badge has it open: laid over its text box, growing taller than it if the cut words need the room -->
    <template v-else-if="part === 'field' && suggestion">
        <span ref="anchor" hidden />
        <div
            v-if="open && box && parts"
            aria-hidden="true"
            :style="boxStyle"
            class="pointer-events-none absolute inset-x-0 top-0 z-(--z-index-above) min-h-full overflow-hidden border-solid border-gray-300 bg-white whitespace-pre-wrap antialiased dark:border-white/10 dark:bg-gray-900"
        >
            <span v-for="(p, i) in parts" :key="i" :class="partClass(p.type)">{{ p.text }}</span>
        </div>
    </template>

    <div v-else-if="part === 'below' && ((suggestion && open && showBelow) || (threads.length && threadsShown) || composingHere)" class="mt-2 space-y-2">
        <!-- Under the field, for one with no text box of its own: just the changes, a little smaller than the field's text, with no box,
             as in the AI prototype -->
        <p v-if="suggestion && open && showBelow" class="px-1 text-xs/5 text-gray-700 dark:text-gray-300">
            <template v-if="parts">
                <span v-for="(p, i) in parts" :key="i" :class="partClass(p.type)">{{ p.text }}</span>
            </template>
            <template v-else>{{ __('Changed') }}</template>
        </p>
        <!-- This field's threads, and a new one being written, under the field -->
        <WorkflowComments v-if="threadsShown || composingHere" :reference="reference" :path="path" compact />
        <!-- Once they're showing, the comment count shows and hides them, so a new one starts here. Cancelling it goes back to the comment
             count, as this button hides while the box is open. -->
        <Button v-if="threadsShown && threads.length && !composingHere" size="xs" icon="plus" :text="__('New comment')" @mousedown.prevent @click="comment({ currentTarget: commentButton })" />
    </div>
</template>

<style>
/* Words that an open comment thread quotes, in rich text */
::highlight(workflow-comment) {
    background-color: rgb(253 230 138 / 0.7);
}
.dark ::highlight(workflow-comment) {
    background-color: rgb(180 83 9 / 0.5);
}
</style>
