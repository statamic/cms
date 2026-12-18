<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Button, Icon } from '@ui';
import WorkflowThread from './WorkflowThread.vue';
import WorkflowCommentBox from './WorkflowCommentBox.vue';
import { workflow, threadsFor, startThread, focusOn, openCommentsField, activeThread, clearResolved } from './use-workflow.js';
import { reopening, revealReopened } from './resolve-motion.js';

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
// Newest thread first, by when it was started, so a reply never moves a thread you're reading
const open = computed(() =>
    all.value.filter((t) => !t.resolved).sort((a, b) => (b.comments[0]?.at ?? 0) - (a.comments[0]?.at ?? 0)),
);
const resolved = computed(() => all.value.filter((t) => t.resolved));
const showResolved = ref(false);

// The box shows here when a thread's being started on this field (or the entry)
const composing = computed(() => (workflow.composing?.path === props.path ? workflow.composing : null));

const box = ref(null);
watch(composing, (c) => c && nextTick(() => box.value?.focus()), { immediate: true });

// Back to what started the thread, or, if that's gone (a field's comment control can move once it has a comment, and the card's
// comment box hides while you write), to that box or the field's control
const refocus = (trigger, path) =>
    nextTick(() =>
        focusOn(
            trigger?.isConnected
                ? trigger
                : (document.querySelector('.c-comments-card [data-field-comment] textarea') ?? document.querySelector(`[data-workflow-comment-control="${CSS.escape(path ?? '')}"]`) ?? trigger),
        ),
    );

function send(text) {
    const { path, label, quote, nth, trigger } = composing.value;
    const thread = startThread(props.reference, { path, label, quote, nth, text });
    // It's first in the list, so the card goes to the top and outlines it
    reopening.id = thread.id;
    // The card stays open on a field's new thread, lit up, rather than closing with the composer
    if (path) {
        openCommentsField.value = path;
        activeThread.value = thread.id;
    }
    workflow.composing = null;
    refocus(trigger, path);
    nextTick(() => {
        revealReopened(document.querySelector(`.c-comments-card [data-thread-id="${thread.id}"]`));
        reopening.id = null;
    });
}

// Cancelling puts focus back on whatever started the thread. Esc, or cancelling on a field with no comments, closes its card too.
function cancel({ escape = false } = {}) {
    const trigger = composing.value?.trigger;
    const path = composing.value?.path;
    workflow.composing = null;
    if (path && openCommentsField.value === path && (escape || !all.value.length)) openCommentsField.value = null;
    refocus(trigger, path);
}

// Opening the resolved fold glides its line to the top of the card, so its threads are in view
function showOpened(event) {
    const fold = event.target;
    const scroller = fold.closest('.c-comments-scroll');
    if (!fold.open || !scroller) return;
    const top = scroller.scrollTop + fold.getBoundingClientRect().top - scroller.getBoundingClientRect().top - 8;
    scroller.scrollTo({ top, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
}

// The button goes with what it deletes, so focus moves to the card's first comment box
function clear() {
    clearResolved(props.reference, props.path);
    nextTick(() => focusOn(document.querySelector('.c-comments-card [data-workflow-comment-box]')));
}

function newComment(event) {
    workflow.composing = { path: null, label: null, quote: null, trigger: event.currentTarget };
}
</script>

<template>
    <div class="space-y-3" data-workflow-threads>
        <div v-if="composing" class="rounded-xl border border-blue-300 bg-white p-3 dark:border-blue-800 dark:bg-gray-900">
            <p v-if="!compact" class="mb-2 text-2xs font-medium text-gray-500 uppercase dark:text-gray-400">
                {{ composing.path ? __('On :field', { field: composing.label || composing.path }) : __('On the whole entry') }}
            </p>
            <p v-if="composing.quote" class="c-thread-quote mb-2 text-xs text-gray-600 dark:text-gray-400"><span>{{ composing.quote }}</span></p>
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
        <template v-if="showResolved">
            <WorkflowThread v-for="thread in resolved" :key="thread.id" :thread="thread" :chat="chat" />
        </template>
        <!-- In the comments card, resolved threads fold away under one line -->
        <details v-if="compact && resolved.length" class="c-resolved-threads relative border-t border-gray-200/80 pt-3 dark:border-white/10" @toggle="showOpened">
            <summary
                data-resolved-summary
                class="flex cursor-pointer items-center gap-1.5 rounded-sm text-xs text-gray-500 hover:text-gray-800 focus-visible:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 dark:focus-visible:text-gray-200"
            >
                <Icon name="chevron-right" class="c-resolved-threads-chevron" />
                {{ __(':count resolved', { count: resolved.length }) }}
            </summary>
            <!-- Before the threads, so Tab reaches it in the order it's seen -->
            <Button size="2xs" variant="ghost" class="absolute! end-0 top-[11px]" data-clear-resolved :text="__('Clear')" :aria-label="__('Clear resolved')" @click="clear" />
            <div class="mt-3 space-y-3">
                <WorkflowThread v-for="thread in resolved" :key="thread.id" :thread="thread" :chat="chat" />
            </div>
        </details>
    </div>
</template>

<style>
/* Hugs its words, with room after them to match the chevron icon's empty left side, so the ring's even */
.c-resolved-threads > summary {
    width: fit-content;
    padding-inline-end: 4px;
    list-style: none;
    &::-webkit-details-marker { display: none; }
    &:focus-visible { outline-offset: 1px; border-radius: 0.25rem; }
}
/* A 12px chevron that turns when open */
.c-resolved-threads-chevron {
    width: 0.75rem !important;
    height: 0.75rem !important;
    transition: rotate 150ms ease-out;
}
.c-resolved-threads[open] .c-resolved-threads-chevron {
    rotate: 90deg;
}
</style>
