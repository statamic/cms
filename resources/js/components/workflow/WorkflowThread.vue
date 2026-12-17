<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Avatar, Button } from '@ui';
import WorkflowCommentBox from './WorkflowCommentBox.vue';
import { resolveWithMotion, bumpFold, focusAfterResolve, reopening, revealReopened, closeGap, quietFocus } from './resolve-motion.js';
import { mentionable, reply, setResolved, timeAgo, me, activeThread, showQuote, person } from './use-workflow.js';

// Prototype: one comment thread. The words it quotes, its comments with @mentions picked out, a reply
// box, and Resolve. A resolved thread folds down to its first line, with Reopen.
const props = defineProps({
    thread: { type: Object, required: true },
    /** Chat bubbles, like the AI chat's, your replies on the right (in the sidebar's comments card) */
    chat: { type: Boolean, default: false },
});

// Splitting on a captured pattern puts each @mention at an odd index
const mentionPattern = new RegExp(`(@(?:${mentionable.join('|')}))\\b`);
const pieces = (text) => text.split(mentionPattern).map((piece, i) => ({ text: piece, mention: i % 2 === 1 }));

// Resolve and Reopen take each other's place, so focus moves across to the one that's left
// The thread moves between the open and resolved lists, so look it up again; folded away out of sight, focus goes to the fold instead
let resolving = false;
async function toggle(resolved) {
    const scope = el.value?.closest('[data-workflow-threads]');
    const id = props.thread.id;
    if (resolving) return;
    resolving = true;
    const change = async () => {
        setResolved(props.thread, resolved);
        await nextTick();
    };
    // The open thread that slides up into its place, or the one above when it's the last
    const sibling = (step) => {
        for (let e = el.value?.[step]; e; e = e[step]) if (e.dataset?.threadId) return e.dataset.threadId;
    };
    const nextId = sibling('nextElementSibling') ?? sibling('previousElementSibling');
    const gap = resolved ? null : closeGap(el.value);
    try {
        await (resolved && el.value ? resolveWithMotion(el.value, change) : change());
    } finally {
        resolving = false;
    }
    gap?.();
    nextTick(() => {
        if (resolved) bumpFold(scope);
        if (resolved) return focusAfterResolve(scope?.querySelector('[data-resolved-summary]'), scope?.querySelector(`[data-thread-id="${nextId}"] > [data-resolve-toggle]`));
        // Reopened: into its reply box, with one move to bring it into view, rather than focus's jump plus lighting up's scroll
        reopening.id = id;
        const button = scope?.querySelector(`[data-thread-id="${id}"] [data-resolve-toggle]`);
        const target = button?.checkVisibility() ? button : (scope?.querySelector('[data-resolved-summary]') ?? button);
        const thread = target?.closest('[data-workflow-thread]');
        (thread?.querySelector('[data-workflow-comment-box]') ?? target)?.focus({ preventScroll: true });
        revealReopened(thread);
        setTimeout(() => (reopening.id = null));
    });
}

const first = computed(() => props.thread.comments[0]);

// Its quote scrolls to the words in the field and puts you in the reply box, ready to answer; a resolved thread has none, so focus stays
function showWords() {
    showQuote(props.thread);
    el.value?.querySelector('[data-workflow-comment-box]')?.focus({ preventScroll: true });
}

// Clicking the thread, or moving focus into it, lights up its words in the field until you click or move focus elsewhere; clicking
// its words there scrolls it into view here
const el = ref(null);
const light = () => quietFocus.id !== props.thread.id && (activeThread.value = props.thread.id);
const unlight = (event) => {
    if (el.value?.contains(event.type === 'pointerdown' ? event.target : event.relatedTarget)) return;
    if (activeThread.value === props.thread.id) activeThread.value = null;
};
watch(
    () => activeThread.value === props.thread.id,
    (lit, _, onCleanup) => {
        if (!lit) return;
        document.addEventListener('pointerdown', unlight, true);
        onCleanup(() => document.removeEventListener('pointerdown', unlight, true));
    },
);
watch(activeThread, (id) => id === props.thread.id && reopening.id !== id && nextTick(() => el.value?.scrollIntoView({ block: 'nearest', behavior: 'smooth' })));
</script>

<template>
    <article
        ref="el"
        data-workflow-thread
        :data-thread-id="thread.id"
        :data-active="activeThread === thread.id || null"
        @click="light"
        @focusin="light"
        @focusout="unlight"
        :data-resolved="thread.resolved || null"
        class="text-sm"
        :class="[
            chat ? '' : 'rounded-xl border bg-white p-3 dark:bg-gray-900',
            chat ? '' : thread.resolved ? 'border-gray-200 dark:border-gray-800' : 'border-amber-300 dark:border-amber-800',
        ]"
    >
        <!-- The words it quotes: a click selects them in the field -->
        <button
            v-if="thread.quote"
            type="button"
            class="c-thread-quote mb-2 block w-full cursor-pointer text-start text-xs text-gray-600 hover:text-gray-900 focus-visible:text-gray-900 dark:text-gray-400 dark:hover:text-white dark:focus-visible:text-white"
            v-tooltip="__('Show in the field')"
            @click="showWords"
        >
            {{ thread.quote }}
        </button>
        <!-- Resolve, a circled tick in the thread's top corner, after the quote in Tab order -->
        <Button
            v-if="!thread.resolved"
            data-resolve-toggle
            size="xs"
            icon="checkmark-circle"
            variant="ghost"
            class="c-resolve-corner rounded-full"
            :aria-label="__('Resolve')"
            v-tooltip="__('Resolve')"
            @click="toggle(true)"
        />

        <template v-if="thread.resolved">
            <div class="flex items-center justify-between gap-2">
                <!-- Quieter than an open thread's comments, but still AA -->
                <p class="truncate text-gray-500 dark:text-gray-400">
                    <span class="font-medium">{{ first.by }}:</span> {{ first.text }}
                </p>
                <Button data-resolve-toggle size="2xs" icon="undo" :text="__('Reopen')" @click="toggle(false)" />
            </div>
        </template>

        <template v-else>
            <!-- Chat: each comment a grey bubble, as the AI chat's messages are, with its author's name and time above. Your replies sit on the
                 right; the thread's first comment is always on the left. -->
            <ol v-if="chat" class="c-chat space-y-2.5">
                <li v-for="(comment, i) in thread.comments" :key="comment.id" class="flex items-start gap-1.5" :class="{ 'flex-row-reverse': i > 0 && comment.by === me() }" :data-new-person="i > 0 && comment.by !== thread.comments[i - 1].by || null">
                    <Avatar :user="person(comment.by)" class="size-5 shrink-0 text-[0.5rem]" />
                    <div class="flex max-w-[85%] min-w-0 flex-col" :class="i > 0 && comment.by === me() ? 'items-end' : 'items-start'">
                        <p class="mb-0.5 px-1 text-2xs text-gray-500 dark:text-gray-400">{{ comment.by }} · {{ timeAgo(comment.at) }}</p>
                        <p class="rounded-xl bg-gray-100 px-3 py-2 whitespace-pre-wrap text-gray-800 dark:bg-gray-800 dark:text-gray-200" :class="i > 0 && comment.by === me() ? 'rounded-se-lg' : 'rounded-ss-lg'">
                            <template v-for="(piece, i) in pieces(comment.text)" :key="i">
                                <span v-if="piece.mention" class="rounded bg-blue-50 px-0.5 font-medium text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">{{ piece.text }}</span>
                                <template v-else>{{ piece.text }}</template>
                            </template>
                        </p>
                    </div>
                </li>
            </ol>
            <ol v-else class="space-y-3">
                <li v-for="comment in thread.comments" :key="comment.id" class="flex gap-2">
                    <Avatar :user="person(comment.by)" class="size-6 shrink-0 rounded-full text-3xs" />
                    <div class="min-w-0 flex-1">
                        <p class="text-xs">
                            <span class="font-medium text-gray-900 dark:text-white">{{ comment.by }}</span>
                            <span class="text-gray-500 dark:text-gray-400"> · {{ timeAgo(comment.at) }}</span>
                        </p>
                        <p class="mt-0.5 whitespace-pre-wrap text-gray-800 dark:text-gray-200">
                            <template v-for="(piece, i) in pieces(comment.text)" :key="i">
                                <span v-if="piece.mention" class="rounded bg-blue-50 px-0.5 font-medium text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">{{ piece.text }}</span>
                                <template v-else>{{ piece.text }}</template>
                            </template>
                        </p>
                    </div>
                </li>
            </ol>
            <WorkflowCommentBox class="mt-3" :placeholder="__('Reply')" :send-text="__('Reply')" :cancellable="false" @send="reply(thread, $event)" />
        </template>
    </article>
</template>

<style>
/* Resolve's circled tick sits in the thread's top-right corner, clear of the quote */
[data-workflow-thread]:has(> .c-resolve-corner) { position: relative; }
[data-workflow-thread]:has(> .c-resolve-corner) > .c-thread-quote { margin-inline-end: 1.75rem; }
/* -3px puts the tick's centre on the right-hand avatars' centre */
.c-resolve-corner { position: absolute; top: 0.625rem; inset-inline-end: -3px; }
.c-resolve-corner svg { width: 13px !important; height: 13px !important; }
.c-tick-ring { position: absolute; inset: 0; border-radius: 999px; box-shadow: 0 0 0 1.5px var(--color-blue-400); pointer-events: none; }
/* 20px between messages when the person changes, instead of 10px */
.c-chat > li:has(+ [data-new-person]) { margin-bottom: 1.25rem; }

/* A reopened thread's outline, on the grey lines either side and above the next thread's */
.c-reopen-ring { position: absolute; z-index: 1; inset: 0 0 calc(-1.25rem - 1px); box-shadow: inset 0 0 0 2px var(--color-blue-400); pointer-events: none; }
[data-workflow-thread]:first-child > .c-reopen-ring { inset-block-start: -0.5rem; }
[data-workflow-thread]:last-child > .c-reopen-ring { inset-block-end: -0.625rem; }
/* In the comments card, a full-width grey-300 line between threads, with 20px either side */
.c-comments-card [data-workflow-thread] {
    margin-inline: -0.75rem;
    /* A shadow, not a border, for the line: a border shrinking to 0 snaps a pixel as a resolve ends */
    padding: calc(1.25rem + 1px) 0.75rem 0;
    box-shadow: inset 0 1px var(--color-gray-300);
    &:not(:last-child) { margin-block-end: 1.25rem; }
    &:is(:first-child, [data-first]) { padding-top: 0; box-shadow: none; }
    > .c-resolve-corner { inset-inline-end: calc(0.75rem - 3px); top: calc(1.25rem - 1px); }
    &:is(:first-child, [data-first]) > .c-resolve-corner { top: -0.125rem; }
}
.dark .c-comments-card [data-workflow-thread]:not(:first-child, [data-first]) { box-shadow: inset 0 1px var(--color-gray-700); }
</style>
