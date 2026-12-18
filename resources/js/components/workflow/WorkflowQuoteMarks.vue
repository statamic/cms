<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { paintedQuotes, hoveredQuote, caretQuote, activeThread } from './use-workflow.js';

// Prototype: what's drawn over the words a thread quotes: a highlighter pen's stroke on each line, and how many comments it has, in a
// speech bubble on its end, shown while it's hovered or selected. Placed inside the field, so it scrolls with the page for free; only
// measured again when the words or the layout change, never on scroll.
const quotes = ref([]);
const penOverlap = 4; // How far a stroke runs past the words, in px

function place() {
    const { ranges, writing } = paintedQuotes.value;
    const all = ranges.map(({ thread, range }) => ({ id: thread.id, n: thread.comments.length, range }));
    if (writing) all.push({ id: 'writing', n: 0, range: writing });
    quotes.value = all.flatMap(({ id, n, range }) => {
        const field = range.startContainer.parentElement?.closest('[data-workflow-field]');
        if (!field) return [];
        const f = field.getBoundingClientRect();
        // Bold words and links each get a box of their own, so those on the same line are joined
        const lines = [];
        for (const r of range.getClientRects()) {
            if (!r.width) continue;
            const line = lines.at(-1);
            if (line && Math.abs(line.top - (r.top - f.top)) < r.height / 2) line.right = Math.max(line.right, r.right - f.left);
            else lines.push({ top: r.top - f.top, left: r.left - f.left, right: r.right - f.left, height: r.height });
        }
        return lines.length ? [{ id, n, path: field.dataset.workflowField, lines }] : [];
    });
}

// While a thread's lit up, the others drop to just their underline
const someLit = computed(() => quotes.value.some((q) => q.id === activeThread.value));
const isLit = (q) => q.id === activeThread.value || q.id === 'writing';
const marks = computed(() =>
    quotes.value
        .filter((q) => !someLit.value || isLit(q))
        .flatMap((q) =>
            q.lines.map((l, i) => ({
                key: `${q.id}-${i}`,
                path: q.path,
                lit: isLit(q),
                style: { top: `${l.top}px`, left: `${l.left - penOverlap}px`, width: `${l.right - l.left + penOverlap * 2}px`, height: `${l.height}px` },
            })),
        ),
);
// Only the bubbles on show are drawn, not one per quote
const shown = computed(() => new Set([hoveredQuote.value?.thread.id, caretQuote.value?.thread.id, activeThread.value]));
const counts = computed(() => quotes.value.filter((q) => shown.value.has(q.id)).map((q) => ({ ...q, end: q.lines.at(-1) })));

let frame = 0;
const schedule = () => nextTick(() => (frame ||= requestAnimationFrame(() => ((frame = 0), place()))));
watch(paintedQuotes, schedule);
const layout = new ResizeObserver(schedule);
onMounted(() => {
    document.querySelectorAll('[data-workflow-field]').forEach((f) => layout.observe(f));
    // Quotes are only looked for again once typing pauses, but the strokes have to keep up with the words
    document.addEventListener('input', schedule);
});
onBeforeUnmount(() => {
    layout.disconnect();
    document.removeEventListener('input', schedule);
    cancelAnimationFrame(frame);
});
</script>

<template>
    <Teleport v-for="m in marks" :key="m.key" :to="`[data-workflow-field='${m.path}']`">
        <span class="c-quote-mark" :class="{ 'is-lit': m.lit }" :style="m.style" aria-hidden="true" />
    </Teleport>
    <Teleport v-for="c in counts" :key="c.id" :to="`[data-workflow-field='${c.path}']`">
        <span
            class="c-quote-count"
            :style="{ top: `${c.end.top}px`, left: `${c.end.right}px` }"
            aria-hidden="true"
        >
            <span class="st-text-trim-cap">{{ c.n }}</span>
        </span>
    </Teleport>
</template>

<style>
[data-workflow-field]:has(> :is(.c-quote-mark, .c-quote-count)) { position: relative; }
/* Over the words, but blended so they stay black, or white in dark mode */
.c-quote-mark { position: absolute; mix-blend-mode: multiply; pointer-events: none; }
.dark .c-quote-mark { mix-blend-mode: screen; }
/* A suggestion's preview takes the editor's place, quoted words included */
[data-workflow-field]:has([data-workflow-preview]) > :is(.c-quote-mark, .c-quote-count) { display: none; }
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
