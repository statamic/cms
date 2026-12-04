<script setup>
import { computed, markRaw, nextTick, ref } from 'vue';
import { Badge, Icon } from '@ui';
import diffWords from './diff-words.js';
import WorkflowComments from './WorkflowComments.vue';
import { workflow, suggestionsFor, threadsFor, resolveSuggestion, selection, commentOnSelection } from './use-workflow.js';
import shortcutLabel from '@/util/shortcutLabel.js';

// Prototype: a field's part in the review workflow. In its label row: a suggestion's badge (with Accept and Reject for the approver, Undo
// for the writer), and a comment button with the count of open threads. Under the field: what the suggestion changed, word by word, and
// its threads.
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

// The diff starts open, so the change is plain to see; the badge folds it away
const open = ref(true);

const text = (value) => (value == null ? '' : typeof value === 'string' ? value : null);
const parts = computed(() => {
    if (!suggestion.value) return [];
    const before = text(suggestion.value.before);
    const after = text(suggestion.value.after);
    if (before === null || after === null) return null;
    return diffWords(before, after).map((part) => ({ ...part, text: part.text + ' ' }));
});

const partClass = (type) => ({
    'rounded-sm bg-emerald-100 text-emerald-900 dark:bg-emerald-900/40 dark:text-emerald-200': type === 'added',
    'rounded-sm text-red-700 line-through dark:text-red-400': type === 'removed',
});

// Accept, Reject and Undo go with the badge, so focus moves on to the comment button beside them
const commentButton = ref(null);
const refocus = () => nextTick(() => commentButton.value?.focus());

function accept() {
    resolveSuggestion(props.reference, props.path, true);
    refocus();
}

// Rejecting (or the writer undoing) puts back what the field held before
function reject() {
    const old = resolveSuggestion(props.reference, props.path, false);
    if (old) emit('set-value', old.before);
    refocus();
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
    <span v-if="part === 'label'" class="ms-2 inline-flex items-center gap-1 align-top text-2xs font-normal text-gray-500 dark:text-gray-400">
        <template v-if="suggestion">
            <button type="button" class="group/badge cursor-pointer" :aria-expanded="open" :aria-label="open ? __('Hide the suggestion') : __('Show the suggestion')" @click="open = !open">
                <Badge
                    size="sm"
                    icon-append="chevron-down"
                    :class="['bg-emerald-50 border-emerald-400 text-emerald-800 group-hover/badge:bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-300 [&_svg]:transition-transform', open ? '[&_svg]:rotate-180' : '']"
                    :text="isApprover ? __('Suggested by :name', { name: suggestion.by }) : __('Your suggestion')"
                />
            </button>
            <template v-if="isApprover">
                <button type="button" data-workflow-accept class="cursor-pointer rounded-md px-1 py-0.5 hover:bg-emerald-50 hover:text-emerald-800 dark:hover:bg-gray-800 dark:hover:text-emerald-300" @click="accept">
                    <Icon name="checkmark" class="inline size-3! -mt-0.5 me-0.5 align-middle" />{{ __('Accept') }}
                </button>
                <button type="button" data-workflow-reject class="cursor-pointer rounded-md px-1 py-0.5 hover:bg-red-50 hover:text-red-700 dark:hover:bg-gray-800 dark:hover:text-red-400" @click="reject">
                    <Icon name="x" class="inline size-3! -mt-0.5 me-0.5 align-middle" />{{ __('Reject') }}
                </button>
            </template>
            <button v-else type="button" class="cursor-pointer rounded-md px-1 py-0.5 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-800 dark:hover:text-white" @click="reject">
                <Icon name="history" class="inline size-3! -mt-0.5 me-0.5 align-middle" />{{ __('Undo') }}
            </button>
        </template>
        <!-- At the end of the label row, as in EmDash: shows how many threads are open, and starts a new one -->
        <button
            ref="commentButton"
            type="button"
            class="inline-flex cursor-pointer items-center gap-1 rounded-md px-1 py-0.5 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-800 dark:hover:text-white"
            :class="{ 'text-amber-700 dark:text-amber-400': openCount }"
            :aria-label="openCount === 1 ? __('Comment on :field (1 open thread)', { field: label }) : openCount ? __('Comment on :field (:count open threads)', { count: openCount, field: label }) : __('Comment on :field', { field: label })"
            v-tooltip="__('Comment (select text first to quote it)')"
            @mousedown.prevent
            @click="comment"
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

    <div v-else-if="part === 'below' && ((suggestion && open) || (threads.length || composingHere))" class="mt-2 space-y-2">
        <p v-if="suggestion && open" class="rounded-lg border border-emerald-200 bg-emerald-50/40 px-3 py-2 text-xs/5 text-gray-700 dark:border-emerald-900 dark:bg-transparent dark:text-gray-300">
            <template v-if="parts">
                <span v-for="(p, i) in parts" :key="i" :class="partClass(p.type)">{{ p.text }}</span>
            </template>
            <template v-else>{{ __('Changed') }}</template>
        </p>
        <!-- This field's threads, and a new one being written, under the field -->
        <WorkflowComments :reference="reference" :path="path" compact />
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
