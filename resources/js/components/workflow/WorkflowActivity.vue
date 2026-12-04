<script setup>
import { computed, ref } from 'vue';
import { Button } from '@ui';
import { workflow, threadsFor, timeAgo } from './use-workflow.js';

// Prototype: what's happened to the entry in review, newest first: submitted, sent back, suggestions accepted or rejected, approved, and
// each comment. Five show at first.
const props = defineProps({
    reference: { type: String, required: true },
    /** Field labels by path, for naming the field a suggestion was on */
    labels: { type: Object, default: () => ({}) },
});

const label = (path) => props.labels[path] ?? path;

const describe = (event) =>
    ({
        submitted: __(':name submitted it for review', { name: event.by }),
        'sent-back': __(':name sent it back', { name: event.by }),
        accepted: __(':name accepted the suggestion on :field', { name: event.by, field: label(event.text) }),
        rejected: __(':name rejected the suggestion on :field', { name: event.by, field: label(event.text) }),
        approved: __(':name approved and published it', { name: event.by }),
        comment: __(':name commented on :field', { name: event.by, field: event.text }),
    })[event.type];

const events = computed(() => {
    const comments = threadsFor(props.reference).flatMap((thread) =>
        thread.comments.map((c) => ({ type: 'comment', by: c.by, at: c.at, text: thread.path ? label(thread.path) : __('the entry') })),
    );
    return [...(workflow.activity[props.reference] ?? []), ...comments]
        .sort((a, b) => b.at - a.at)
        .map((e) => ({ ...e, note: ['submitted', 'sent-back'].includes(e.type) ? e.text : null }));
});

const all = ref(false);
const shown = computed(() => (all.value ? events.value : events.value.slice(0, 5)));
</script>

<template>
    <div>
        <p v-if="!events.length" class="text-sm text-gray-500 dark:text-gray-400">{{ __('Nothing yet') }}</p>
        <ol class="space-y-2.5">
            <li v-for="(event, i) in shown" :key="i" class="text-sm">
                <p class="text-gray-800 dark:text-gray-200">{{ describe(event) }}</p>
                <p v-if="event.note" class="text-gray-600 dark:text-gray-400">“{{ event.note }}”</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ timeAgo(event.at) }}</p>
            </li>
        </ol>
        <Button v-if="events.length > 5" class="mt-2" size="xs" variant="ghost" :aria-expanded="all" :text="all ? __('Show less') : __('Show all :count', { count: events.length })" @click="all = !all" />
    </div>
</template>
