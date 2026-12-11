<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@ui';
import WorkflowComments from './WorkflowComments.vue';
import { workflow, focusOn, openCommentsField } from './use-workflow.js';

// Prototype: a field's comments, as chat bubbles in a card just right of the field's comment control, its notch on the control. On a field
// taller than 75vh it sticks as you scroll and leaves with the field's end, as the field's comment badge does. The control opens it, and
// starting a comment on the field (from the control, or words selected in it) does too.
const props = defineProps({
    reference: { type: String, required: true },
    /** Each field's label, by handle */
    labels: { type: Object, default: () => ({}) },
});

const composingPath = computed(() => workflow.composing?.path ?? null);
const path = computed(() => openCommentsField.value ?? composingPath.value);
const label = computed(() => props.labels[path.value] ?? path.value);
// The card sits in a rail beside the field, in the grid that holds the fields and the sidebar, so it scrolls with the page. Looked up
// each time the card opens, as the sidebar can arrive after this mounts. With no sidebar, the card's fixed in the corner instead.
const grid = computed(() => path.value && (document.querySelector('[data-workflow-sidebar]')?.closest('aside')?.parentElement ?? null));

// Whether the open field is taller than 75vh, the same test as its comment badge's (see WorkflowFieldControls.vue)
const tall = ref(false);
let field = null;
const measureTall = () => (tall.value = (field?.offsetHeight ?? 0) > window.innerHeight * 0.75);
const tallObserver = new ResizeObserver(measureTall);
watch(
    path,
    (p) => {
        tallObserver.disconnect();
        field = p ? document.querySelector(`[data-workflow-field="${CSS.escape(p)}"]`) : null;
        if (field) tallObserver.observe(field);
        measureTall();
    },
    { immediate: true, flush: 'post' },
);
window.addEventListener('resize', measureTall);
onBeforeUnmount(() => {
    tallObserver.disconnect();
    window.removeEventListener('resize', measureTall);
});

// While the card shows, the sidebar fades by its distance from the card, worked out once as it opens: blocks within 24px of it to 30%,
// then 10% clearer for every 120px further away, until they're as they were. A block is a panel, or the preview buttons' row.
const card = ref(null);
let faded = [];
const sidebarAside = () => document.querySelector('[data-workflow-sidebar]')?.closest('aside') ?? null;
function fadeSidebar() {
    const aside = sidebarAside();
    if (!aside || !card.value) return;
    const near = card.value.getBoundingClientRect();
    faded = [...aside.querySelectorAll(':scope > * > *')];
    faded.forEach((block) => {
        const box = block.getBoundingClientRect();
        const gap = Math.max(0, box.top - near.bottom, near.top - box.bottom);
        const opacity = gap <= 24 ? 0.3 : Math.min(1, 0.3 + Math.ceil((gap - 24) / 120) * 0.1);
        block.classList.add('transition-opacity', 'duration-150', 'ease-out');
        block.style.opacity = opacity < 1 ? opacity : '';
    });
}
function unfade() {
    faded.forEach((block) => (block.style.opacity = ''));
    faded = [];
}
// Again whenever another field's card opens in its place
watch(
    () => grid.value && path.value,
    async (showing) => {
        unfade();
        if (!showing) return;
        await nextTick();
        fadeSidebar();
    },
    { immediate: true },
);
onBeforeUnmount(unfade);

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
    <!-- Escape anywhere in it closes it -->
    <Teleport v-if="path" :to="grid || 'body'">
        <div :class="grid ? 'c-comments-rail' : 'contents'">
            <div :class="grid ? ['c-comments-pin', { 'is-tall': tall }] : 'contents'">
                <section
                    ref="card"
                    class="c-comments-card fixed z-(--z-index-modal) flex max-w-[calc(100vw-2rem)] flex-col rounded-xl border border-transparent"
                    :data-place="grid ? 'rail' : 'corner'"
                    @keydown.esc="close"
                    :aria-label="__('Comments on :field', { field: label })"
                >
                    <!-- A notch on the card's left, pointing at the comment control -->
                    <span v-if="grid" class="c-comments-notch" aria-hidden="true" />
                    <header class="flex items-center gap-2 py-2 ps-3 pe-1.5">
                        <span class="flex-1 truncate text-xs font-medium text-gray-700 dark:text-gray-300">{{ label }}</span>
                        <Button size="xs" variant="ghost" icon="x" :aria-label="__('Close')" @click="close" />
                    </header>
                    <div class="min-h-0 flex-1 space-y-3 overflow-y-auto px-3 pb-3">
                        <WorkflowComments :reference="reference" :path="path" compact chat />
                        <Button v-if="composingPath !== path" size="xs" icon="plus" :text="__('New comment')" @mousedown.prevent @click="newComment" />
                    </div>
                </section>
            </div>
        </div>
    </Teleport>
</template>

<style>
/* The open field, which the card lines up with */
[data-ui-input-group]:has(> [data-ui-field-header] [data-workflow-comments-open], > [data-workflow-field] > .c-comment-badge-place [data-workflow-comments-open]) {
    anchor-name: --workflow-field;
}

/* A rail as wide as the sidebar, from beside the field's comment button (its notch level with the button) to the field's end */
div:has(> aside > [data-workflow-sidebar]) {
    position: relative;
}
[data-workflow-comments-open] {
    anchor-name: --workflow-comment-button;
}
.c-comments-rail {
    position: absolute;
    z-index: 10;
    position-anchor: --workflow-field;
    --notch-y: 21px;
    top: calc(anchor(--workflow-comment-button center) - var(--notch-y));
    bottom: anchor(bottom);
    left: calc(anchor(--workflow-comment-button right) + 0.75rem);
    width: anchor-size(--workflow-sidebar width);
    pointer-events: none;
}
/* Sticks with no height, so it rides the field's end and the card hangs below it */
.c-comments-pin {
    height: 0;
}
/* On fields taller than 75vh, as the comment badge does */
.c-comments-pin.is-tall {
    position: sticky;
    top: 0.75rem;
}
.c-comments-card[data-place='rail'] {
    position: relative;
    width: 100%;
    max-width: none;
    max-height: calc(100dvh - 7rem);
    min-height: 12rem;
    pointer-events: auto;
}
.c-comments-notch {
    position: absolute;
    inset-inline-start: -5px;
    /* Centred on --notch-y, less half its 8px and the card's 1px border */
    top: calc(var(--notch-y) - 5px);
    width: 8px;
    height: 8px;
    rotate: 45deg;
    background: inherit;
    border-inline-start: 1px solid var(--color-gray-200);
    border-bottom: 1px solid var(--color-gray-200);
}
.dark .c-comments-notch {
    border-color: var(--color-gray-700);
}

/* With no sidebar, fixed in the corner like the AI chat */
.c-comments-card[data-place='corner'] {
    right: 1.1875rem;
    bottom: 1.25rem;
    width: 21rem;
    height: calc(100dvh - 11rem);
    @media (width < 1000px) {
        bottom: 4rem;
    }
}
aside:has(> [data-workflow-sidebar]) {
    anchor-name: --workflow-sidebar;
}

/* Comments card, after the AI chat's: white, a quiet grey edge, and contact plus soft wide shadows */
.c-comments-card {
    background: white;
    border-color: var(--color-gray-200);
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.04), 0 8px 24px -12px rgb(0 0 0 / 0.2);
}
.dark .c-comments-card {
    background: var(--color-gray-900);
    border-color: var(--color-gray-700);
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.2), 0 8px 24px -12px rgb(0 0 0 / 0.6);
}
</style>
