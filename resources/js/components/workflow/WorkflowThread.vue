<script setup>
import { computed, nextTick, ref } from 'vue';
import { Avatar, Button } from '@ui';
import WorkflowCommentBox from './WorkflowCommentBox.vue';
import { mentionable, reply, setResolved, timeAgo } from './use-workflow.js';

// Prototype: one comment thread. The words it quotes, its comments with @mentions picked out, a reply
// box, and Resolve. A resolved thread folds down to its first line, with Reopen.
const props = defineProps({
    thread: { type: Object, required: true },
});

// Splitting on a captured pattern puts each @mention at an odd index
const mentionPattern = new RegExp(`(@(?:${mentionable.join('|')}))\\b`);
const pieces = (text) => text.split(mentionPattern).map((piece, i) => ({ text: piece, mention: i % 2 === 1 }));

// Resolve and Reopen take each other's place, so focus moves across to the one that's left
const resolveButton = ref(null);
const reopenButton = ref(null);
function toggle(resolved) {
    setResolved(props.thread, resolved);
    nextTick(() => (resolved ? reopenButton : resolveButton).value?.$el?.focus());
}

const first = computed(() => props.thread.comments[0]);
</script>

<template>
    <article
        data-workflow-thread
        :data-resolved="thread.resolved || null"
        class="rounded-xl border bg-white p-3 text-sm dark:bg-gray-900"
        :class="thread.resolved ? 'border-gray-200 opacity-70 dark:border-gray-800' : 'border-amber-300 dark:border-amber-800'"
    >
        <p v-if="thread.quote" class="mb-2 border-s-2 border-amber-400 ps-2 text-xs text-gray-600 italic dark:text-gray-400">{{ thread.quote }}</p>

        <template v-if="thread.resolved">
            <div class="flex items-center justify-between gap-2">
                <p class="truncate text-gray-600 dark:text-gray-400">
                    <span class="font-medium">{{ first.by }}:</span> {{ first.text }}
                </p>
                <Button ref="reopenButton" size="xs" variant="ghost" :text="__('Reopen')" @click="toggle(false)" />
            </div>
        </template>

        <template v-else>
            <ol class="space-y-3">
                <li v-for="comment in thread.comments" :key="comment.id" class="flex gap-2">
                    <Avatar :user="{ name: comment.by }" class="size-6 shrink-0 rounded-full text-3xs" />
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
            <div class="mt-3 flex items-start gap-2">
                <WorkflowCommentBox class="flex-1" :placeholder="__('Reply')" :send-text="__('Reply')" :cancellable="false" @send="reply(thread, $event)" />
                <Button ref="resolveButton" size="sm" icon="checkmark" variant="ghost" :aria-label="__('Resolve')" v-tooltip="__('Resolve')" @click="toggle(true)" />
            </div>
        </template>
    </article>
</template>
