<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Button } from '@ui';
import WorkflowThread from './WorkflowThread.vue';
import WorkflowCommentBox from './WorkflowCommentBox.vue';
import { workflow, threadsFor, startThread, focusOn, openCommentsField, activeThread } from './use-workflow.js';

// Prototype: a list of comment threads, with the box for starting one: a field's, under the field (`path` is its path), or the entry's
// own, in the sidebar (`path` is null).
const props = defineProps({
    reference: { type: String, required: true },
    path: { type: String, default: null },
    /** Under a field: no "New comment" button, as the field's own comment button starts one */
    compact: { type: Boolean, default: false },
    /** Comments as chat bubbles (see WorkflowThread's chat) */
    chat: { type: Boolean, default: false },
});

const all = computed(() => threadsFor(props.reference).filter((t) => t.path === props.path));
const open = computed(() => all.value.filter((t) => !t.resolved));
const resolved = computed(() => all.value.filter((t) => t.resolved));
const showResolved = ref(false);

// The box shows here when a thread's being started on this field (or the entry)
const composing = computed(() => (workflow.composing?.path === props.path ? workflow.composing : null));

const box = ref(null);
watch(composing, (c) => c && nextTick(() => box.value?.focus()), { immediate: true });

// Back to what started the thread, or, if that's gone (a field's comment control can move once it has a comment), to the field's control
const refocus = (trigger, path) =>
    nextTick(() => focusOn(trigger?.isConnected ? trigger : document.querySelector(`[data-workflow-comment-control="${CSS.escape(path ?? '')}"]`) ?? trigger));

function send(text) {
    const { path, label, quote, nth, trigger } = composing.value;
    const thread = startThread(props.reference, { path, label, quote, nth, text });
    // The card stays open on a field's new thread, lit up, rather than closing with the composer
    if (path) {
        openCommentsField.value = path;
        activeThread.value = thread.id;
    }
    workflow.composing = null;
    refocus(trigger, path);
}

// Cancelling puts focus back on whatever started the thread. Esc, or cancelling on a field with no comments, closes its card too.
function cancel({ escape = false } = {}) {
    const trigger = composing.value?.trigger;
    const path = composing.value?.path;
    workflow.composing = null;
    if (path && openCommentsField.value === path && (escape || !all.value.length)) openCommentsField.value = null;
    refocus(trigger, path);
}

function newComment(event) {
    workflow.composing = { path: null, label: null, quote: null, trigger: event.currentTarget };
}
</script>

<template>
    <div class="space-y-3">
        <div v-if="composing" class="rounded-xl border border-blue-300 bg-white p-3 dark:border-blue-800 dark:bg-gray-900">
            <p v-if="!compact" class="mb-2 text-2xs font-medium text-gray-500 uppercase dark:text-gray-400">
                {{ composing.path ? __('On :field', { field: composing.label || composing.path }) : __('On the whole entry') }}
            </p>
            <p v-if="composing.quote" class="mb-2 border-s-2 border-yellow-400 ps-2 text-xs text-gray-600 italic dark:text-gray-400">{{ composing.quote }}</p>
            <WorkflowCommentBox ref="box" @send="send" @cancel="cancel" />
        </div>

        <WorkflowThread v-for="thread in open" :key="thread.id" :thread="thread" :chat="chat" />

        <p v-if="!compact && !open.length && !composing" class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('Nothing yet. This is for the entry as a whole. To comment on a field, use the speech bubble by its label, or select some of its text.') }}
        </p>

        <div v-if="!compact" class="flex flex-wrap items-center justify-between gap-2">
            <Button v-if="!composing" size="xs" icon="plus" :text="__('Start a discussion')" @mousedown.prevent @click="newComment" />
            <Button
                v-if="resolved.length"
                size="xs"
                variant="ghost"
                :aria-expanded="showResolved"
                :text="showResolved ? __('Hide resolved') : __('Show :count resolved', { count: resolved.length })"
                @click="showResolved = !showResolved"
            />
        </div>
        <template v-if="showResolved || (compact && resolved.length)">
            <WorkflowThread v-for="thread in resolved" :key="thread.id" :thread="thread" :chat="chat" />
        </template>
    </div>
</template>
