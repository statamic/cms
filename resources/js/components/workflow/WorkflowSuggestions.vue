<script setup>
import { computed, nextTick, ref } from 'vue';
import { Button } from '@ui';
import { workflow, suggestionsFor, resolveSuggestion, timeAgo } from './use-workflow.js';

// Prototype: every suggestion on the entry in one place, in the sidebar. Each names its field (click to go to it), who suggested it and
// when; the approver can accept or reject them one by one or all at once, and the writer can undo theirs.
const props = defineProps({
    reference: { type: String, required: true },
    labels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['set-value', 'go-to-field']);

const list = computed(() => Object.entries(suggestionsFor(props.reference)).map(([path, s]) => ({ path, ...s })));
const isApprover = computed(() => workflow.role === 'approver');

// The row goes once it's resolved, so focus moves to the next suggestion's button, or the panel once there are none left
const root = ref(null);
function refocus() {
    nextTick(() => (root.value?.querySelector('li button') ?? root.value)?.focus());
}

function resolve(path, accepted) {
    const old = resolveSuggestion(props.reference, path, accepted);
    if (old && !accepted) emit('set-value', path, old.before);
    refocus();
}

const resolveAll = (accepted) => list.value.forEach(({ path }) => resolve(path, accepted));
</script>

<template>
    <div ref="root" tabindex="-1" class="space-y-3 outline-none">
        <p v-if="!list.length" class="text-sm text-gray-500 dark:text-gray-400">{{ __('No suggestions left') }}</p>
        <ul class="space-y-2">
            <li v-for="s in list" :key="s.path" class="flex items-center justify-between gap-2 text-sm">
                <button type="button" class="min-w-0 cursor-pointer truncate text-start hover:underline" @click="emit('go-to-field', s.path)">
                    <span class="font-medium text-gray-900 dark:text-white">{{ labels[s.path] ?? s.path }}</span>
                    <span class="text-gray-500 dark:text-gray-400"> · {{ s.by }}, {{ timeAgo(s.at) }}</span>
                </button>
                <span class="flex shrink-0 gap-1">
                    <template v-if="isApprover">
                        <Button size="xs" icon="checkmark" variant="ghost" :aria-label="__('Accept the suggestion on :field', { field: labels[s.path] ?? s.path })" v-tooltip="__('Accept')" @click="resolve(s.path, true)" />
                        <Button size="xs" icon="x" variant="ghost" :aria-label="__('Reject the suggestion on :field', { field: labels[s.path] ?? s.path })" v-tooltip="__('Reject')" @click="resolve(s.path, false)" />
                    </template>
                    <Button v-else size="xs" variant="ghost" :text="__('Undo')" @click="resolve(s.path, false)" />
                </span>
            </li>
        </ul>
        <div v-if="isApprover && list.length > 1" class="flex gap-2">
            <Button size="xs" :text="__('Accept all')" @click="resolveAll(true)" />
            <Button size="xs" variant="ghost" :text="__('Reject all')" @click="resolveAll(false)" />
        </div>
    </div>
</template>
