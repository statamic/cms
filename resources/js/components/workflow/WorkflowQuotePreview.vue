<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { hoveredQuote, caretQuote } from './use-workflow.js';

// Prototype: a small read-only card under the quoted words being pointed at, or that the text cursor's in, with the thread's first
// comment. Placed each frame while it shows, as the page can scroll under the cursor.
const preview = computed(() => hoveredQuote.value ?? caretQuote.value);
const previewAt = ref(null);
let previewFrame = null;
function placePreview() {
    previewFrame = requestAnimationFrame(placePreview);
    const rects = [...(preview.value?.range.getClientRects() ?? [])];
    previewAt.value = rects.length ? { left: rects[0].left, top: rects.at(-1).bottom + 8 } : null;
}
watch(preview, (p) => {
    cancelAnimationFrame(previewFrame);
    previewAt.value = null;
    if (p) placePreview();
});
const replies = (thread) => thread.comments.length - 1;
onBeforeUnmount(() => cancelAnimationFrame(previewFrame));
</script>

<template>
    <Teleport to="body">
        <div
            v-if="preview && previewAt"
            class="c-quote-preview"
            :style="{ left: `${previewAt.left}px`, top: `${previewAt.top}px` }"
            aria-hidden="true"
        >
            <span class="font-medium">{{ preview.thread.comments[0].by }}</span>
            <span class="c-quote-preview-text">{{ preview.thread.comments[0].text }}</span>
            <span v-if="replies(preview.thread)" class="c-quote-preview-more">
                {{ replies(preview.thread) === 1 ? __('+1 reply') : __('+:count replies', { count: replies(preview.thread) }) }}
            </span>
        </div>
    </Teleport>
</template>

<style>
/* A read-only card under quoted words, with the thread's first comment */
.c-quote-preview {
    position: fixed;
    z-index: var(--z-index-draggable);
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
    max-width: 18rem;
    padding: 0.375rem 0.625rem;
    border: 1px solid var(--color-gray-200);
    border-radius: 0.625rem;
    background: white;
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.06), 0 4px 12px rgb(0 0 0 / 0.08);
    color: var(--color-gray-800);
    font-size: 0.75rem;
    line-height: 1.4;
    pointer-events: none;
}
.dark .c-quote-preview { border-color: var(--color-gray-700); background: var(--color-gray-850, var(--color-gray-800)); color: var(--color-gray-200); }
.c-quote-preview-text { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow: hidden; }
.c-quote-preview-more { color: var(--color-gray-500); }
</style>
