<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { paintedQuotes, hoveredQuote, caretQuote, activeThread } from './use-workflow.js';

// Prototype: how many comments a quote has, in a speech bubble on its end, shown while it's hovered or selected. Placed inside its
// field, so it scrolls with the page for free; only measured again when the quotes are painted or the layout changes, never on scroll.
const counts = ref([]);
const shown = computed(() => new Set([hoveredQuote.value?.thread.id, caretQuote.value?.thread.id, activeThread.value]));
function place() {
    const out = [];
    for (const { thread, range } of paintedQuotes.value.ranges) {
        const field = range.startContainer.parentElement?.closest('[data-workflow-field]');
        const last = [...range.getClientRects()].at(-1);
        if (!field || !last) continue;
        const f = field.getBoundingClientRect();
        out.push({ id: thread.id, path: thread.path, n: thread.comments.length, top: last.top - f.top, left: last.right - f.left });
    }
    counts.value = out;
}
// Only the bubbles on show are drawn, not one per quote
const visible = computed(() => counts.value.filter((c) => shown.value.has(c.id)));
const schedule = () => nextTick(() => requestAnimationFrame(place));
watch(paintedQuotes, schedule);
const layout = new ResizeObserver(schedule);
onMounted(() => document.querySelectorAll('[data-workflow-field]').forEach((f) => layout.observe(f)));
onBeforeUnmount(() => layout.disconnect());
</script>

<template>
    <Teleport v-for="c in visible" :key="c.id" :to="`[data-workflow-field='${c.path}']`">
        <span
            class="c-quote-count"
            :style="{ top: `${c.top}px`, left: `${c.left}px` }"
            aria-hidden="true"
        >
            <span class="st-text-trim-cap">{{ c.n }}</span>
        </span>
    </Teleport>
</template>

<style>
[data-workflow-field]:has(> .c-quote-count) { position: relative; }
/* An 18px speech bubble with an 11px number, up on the quote's top-right corner */
.c-quote-count {
    position: absolute;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 1.125rem;
    height: 1.125rem;
    padding-inline: 0.3rem;
    translate: -15% calc(-62% - 4px);
    border: 1px solid var(--color-yellow-300);
    border-radius: 999px 999px 999px 0.1875rem;
    background: var(--color-yellow-100);
    color: var(--color-yellow-950);
    font-size: 11px;
    font-weight: 500;
    line-height: 1;
    box-shadow: 0 1px 1px rgb(0 0 0 / 0.08), 0 2px 4px rgb(0 0 0 / 0.08);
    pointer-events: none;
}
/* Fades in as it appears */
.c-quote-count { transition: opacity 150ms ease-out; }
@starting-style { .c-quote-count { opacity: 0; } }
.dark .c-quote-count { border-color: var(--color-yellow-700); background: rgb(161 98 7 / 0.4); color: var(--color-gray-100); }
</style>
