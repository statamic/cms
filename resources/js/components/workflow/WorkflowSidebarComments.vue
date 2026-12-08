<script setup>
import { computed, nextTick } from 'vue';
import { Button } from '@ui';
import WorkflowComments from './WorkflowComments.vue';
import { workflow, focusOn, openCommentsField } from './use-workflow.js';

// Prototype: a field's comments, in a floating card in the bottom-right corner, placed and sized exactly as the AI chat's floating card is,
// with the comments as chat bubbles. Its comment control opens it, and starting a comment on the field (from the control, or words
// selected in it) does too.
const props = defineProps({
    reference: { type: String, required: true },
    /** Each field's label, by handle */
    labels: { type: Object, default: () => ({}) },
});

const composingPath = computed(() => workflow.composing?.path ?? null);
const path = computed(() => openCommentsField.value ?? composingPath.value);
const label = computed(() => props.labels[path.value] ?? path.value);
const control = (p) => document.querySelector(`[data-workflow-comment-control="${CSS.escape(p)}"]`);

// Closing drops a comment being written, and goes back to the field's comment control
function close() {
    const p = path.value;
    openCommentsField.value = null;
    if (workflow.composing?.path === p) workflow.composing = null;
    nextTick(() => focusOn(control(p)));
}

function newComment(event) {
    workflow.composing = { path: path.value, label: label.value, quote: null, trigger: event.currentTarget };
}
</script>

<template>
    <!-- On the body, as the AI chat's card is, so nothing on the page can stop it being fixed to the corner. Always as tall as the AI chat's card
         gets once it fills up. Escape anywhere in it closes it. -->
    <Teleport v-if="path" to="body">
        <section
            class="c-comments-card fixed bottom-5 z-(--z-index-modal) flex h-[calc(100dvh-11rem)] max-w-[calc(100vw-2rem)] flex-col rounded-xl border border-transparent max-[999px]:bottom-16"
            @keydown.esc="close"
            :aria-label="__('Comments on :field', { field: label })"
        >
            <header class="flex items-center gap-2 py-2 ps-3 pe-1.5">
                <span class="flex-1 truncate text-xs font-medium text-gray-700 dark:text-gray-300">{{ label }}</span>
                <Button size="xs" variant="ghost" icon="x" :aria-label="__('Close')" @click="close" />
            </header>
            <div class="min-h-0 flex-1 space-y-3 overflow-y-auto px-3 pb-3">
                <WorkflowComments :reference="reference" :path="path" compact chat />
                <Button v-if="composingPath !== path" size="xs" icon="plus" :text="__('New comment')" @mousedown.prevent @click="newComment" />
            </div>
        </section>
    </Teleport>
</template>

<style>
/* Over the sidebar's column (its left edge and width), or in the corner when there's no sidebar; fixed vertically like the AI chat */
aside:has(> [data-workflow-sidebar]) {
    anchor-name: --workflow-sidebar;
}
.c-comments-card {
    position-anchor: --workflow-sidebar;
    left: anchor(left, auto);
    right: anchor(right, 1.1875rem);
    width: anchor-size(width, 21rem);
}

/* Comments card, after the AI chat's: white, with a quiet grey edge and a soft shadow */
.c-comments-card {
    background: white;
    border-color: var(--color-gray-200);
    box-shadow: 0 4px 16px -8px rgb(0 0 0 / 0.15);
}
.dark .c-comments-card {
    background: var(--color-gray-900);
    border-color: var(--color-gray-700);
}
</style>
