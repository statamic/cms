<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@ui';
import WorkflowComments from './WorkflowComments.vue';
import WorkflowCommentBox from './WorkflowCommentBox.vue';
import WorkflowQuotePreview from './WorkflowQuotePreview.vue';
import WorkflowQuoteCounts from './WorkflowQuoteCounts.vue';
import { workflow, focusOn, openCommentsField, activeThread, returnFocus, startThread } from './use-workflow.js';
import { reopening, revealReopened } from './resolve-motion.js';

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

// While the card shows, whatever it covers fades back: the sidebar, or the fields beside a narrow field (see .c-comments-faded).
// A click in something faded closes the card.
const sidebarAside = () => document.querySelector('[data-workflow-sidebar]')?.closest('aside') ?? null;
const card = ref(null);
let faded = [];
function unfade() {
    faded.forEach(([el, cls]) => {
        el.classList.remove(cls);
        el.removeEventListener('pointerdown', clickedFaded);
    });
    faded = [];
}
// A click on one of their controls keeps its focus there; anywhere else, focus goes back to the field's comment control
function clickedFaded(event) {
    const hit = event.target.closest('a, button, input, select, textarea, [tabindex]:not([tabindex="-1"])');
    close({ refocus: !event.currentTarget.contains(hit) });
}
const overlaps = (el) => {
    const r = card.value?.getBoundingClientRect();
    const b = el.getBoundingClientRect();
    return r && b.left < r.right && b.right > r.left && b.top < r.bottom && b.bottom > r.top;
};
const coveredFields = () =>
    [...document.querySelectorAll('[data-workflow-field]')].filter((f) => f.dataset.workflowField !== path.value && overlaps(f));
function fade() {
    unfade();
    if (!(grid.value && path.value)) return;
    const aside = sidebarAside();
    if (aside && overlaps(aside)) faded.push([aside, 'c-comments-faded']);
    coveredFields().forEach((f) => faded.push([f, 'c-comments-faded-field']));
    faded.forEach(([el, cls]) => {
        el.classList.add(cls);
        el.addEventListener('pointerdown', clickedFaded);
    });
}
watch(
    () => grid.value && path.value,
    async () => {
        unfade();
        await nextTick();
        requestAnimationFrame(fade);
    },
    { immediate: true },
);
onBeforeUnmount(unfade);

// Escape anywhere on the page closes it too, leaving focus where it is (in a field, say); the card handles its own. An Esc in something
// laid over the page (a stack, dialog or popover, like Bard's link editor) is that layer's to close. So is one something else used (a
// menu closing), except in rich text, which claims every Esc whether it used it or not.
const overlays = '.vue-portal-target, [role="dialog"], [data-reka-popper-content-wrapper]';
function escapeAnywhere(event) {
    if (event.key !== 'Escape' || event.target.closest?.('.c-comments-card')) return;
    if (event.target !== document.body && (grid.value ? !grid.value.contains(event.target) : event.target.closest?.(overlays))) return;
    if (event.defaultPrevented && !event.target.closest?.('[data-workflow-field] [contenteditable="true"]')) return;
    const active = document.activeElement;
    close({ refocus: !active || active === document.body });
}
watch(
    path,
    (p) => (p ? document.addEventListener('keydown', escapeAnywhere) : document.removeEventListener('keydown', escapeAnywhere)),
    { immediate: true },
);
onBeforeUnmount(() => document.removeEventListener('keydown', escapeAnywhere));

// The rail runs from the top of the page, so the card can rise above the control when its comments don't fit below it: a spacer puts
// it level with the control, and sticky positioning keeps its bottom on the window's as you scroll. Measured when it opens and when the
// layout changes, never on scroll.
const spacer = ref(0);
function measureSpacer() {
    const rail = card.value?.closest('.c-comments-rail');
    const button = document.querySelector('[data-workflow-comments-open]');
    if (!rail || !button) return;
    const b = button.getBoundingClientRect();
    const notchY = parseFloat(getComputedStyle(rail).getPropertyValue('--notch-y'));
    spacer.value = Math.max(b.top + b.height / 2 - notchY - rail.getBoundingClientRect().top, 0);
}
const layoutObserver = new ResizeObserver(measureSpacer);
watch(
    [card, path],
    () => {
        layoutObserver.disconnect();
        if (!grid.value) return;
        layoutObserver.observe(grid.value);
        measureSpacer();
    },
    { flush: 'post' },
);
onBeforeUnmount(() => layoutObserver.disconnect());

const control = (p) => document.querySelector(`[data-workflow-comment-control="${CSS.escape(p)}"]`);

// Closing drops a comment being written, and goes back to the field's comment control
function close({ refocus = true } = {}) {
    const p = path.value;
    openCommentsField.value = null;
    activeThread.value = null;
    if (workflow.composing?.path === p) workflow.composing = null;
    const back = returnFocus.value;
    returnFocus.value = null;
    if (refocus) nextTick(() => (back ? back() : focusOn(control(p))));
}

// The box under the title starts a thread on the whole field, then shows it
function sendFieldComment(text) {
    const thread = startThread(props.reference, { path: path.value, label: label.value, text });
    activeThread.value = thread.id;
    reopening.id = thread.id;
    nextTick(() => {
        revealReopened(document.querySelector(`.c-comments-card [data-thread-id="${thread.id}"]`));
        reopening.id = null;
    });
}

</script>

<template>
    <WorkflowQuotePreview />
    <WorkflowQuoteCounts />
    <!-- Escape anywhere in it closes it -->
    <Teleport v-if="path" :to="grid || 'body'">
        <div :class="grid ? ['c-comments-rail', { 'is-tall': tall }] : 'contents'">
            <div v-if="grid" :style="{ height: `${spacer}px` }" />
            <!-- A notch on the card's left, pointing at the comment control -->
            <span v-if="grid" class="c-comments-notch" aria-hidden="true" />
            <section
                ref="card"
                class="c-comments-card fixed z-(--z-index-modal) flex max-w-[calc(100vw-2rem)] flex-col rounded-xl border border-transparent"
                :data-place="grid ? 'rail' : 'corner'"
                @keydown.esc="close"
                :aria-label="__('Comments on :field', { field: label })"
            >
                <header class="flex items-center gap-2 pt-2 pb-1 ps-3 pe-1.5">
                    <span class="flex min-w-0 flex-1 items-baseline gap-[0.25em] text-xs">
                        <span class="shrink-0 text-gray-500 dark:text-gray-400">{{ __('Comments on') }}</span>
                        <span class="truncate font-medium text-gray-700 dark:text-gray-300">{{ label }}</span>
                    </span>
                    <Button size="xs" variant="ghost" icon="x" :aria-label="__('Close')" @click="close" />
                </header>
                <!-- A comment on the whole field, which lands first in the newest-first list below -->
                <div v-if="composingPath !== path" data-field-comment class="px-3 pt-1 pb-2.5">
                    <WorkflowCommentBox :placeholder="__('Comment on :field', { field: label })" :cancellable="false" @send="sendFieldComment" />
                </div>
                <div class="c-comments-scroll min-h-0 flex-1 space-y-3 overflow-y-auto px-3 pt-1 pb-3">
                    <WorkflowComments :reference="reference" :path="path" compact chat />
                </div>
            </section>
        </div>
    </Teleport>
</template>

<style>
/* The open field, which the card lines up with */
[data-ui-input-group]:has(> [data-ui-field-header] [data-workflow-comments-open], > [data-workflow-field] > .c-comment-badge-place [data-workflow-comments-open]) {
    anchor-name: --workflow-field;
}

/* A rail as wide as the sidebar, beside the comment button, from the page's top to the field's end */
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
    top: 0;
    bottom: anchor(bottom);
    /* From the badge's left edge, so the card stays put as the count changes its width */
    left: calc(anchor(--workflow-comment-button left) + 3.75rem);
    width: anchor-size(--workflow-sidebar width);
    pointer-events: none;
}
/* Level with the control (see spacer), its bottom kept on the window's so it rises when it won't fit */
.c-comments-card[data-place='rail'] {
    position: sticky;
    bottom: 12px;
    width: 100%;
    max-width: none;
    max-height: calc(100dvh - 7rem);
    min-height: 12rem;
    pointer-events: auto;
}
/* On fields taller than 75vh it sticks to the top too, as the comment badge does */
.is-tall > :is(.c-comments-card, .c-comments-notch) {
    position: sticky;
    top: 0.75rem;
}
/* Takes no room; its diamond sits on the card's left edge at --notch-y, level with the control */
.c-comments-notch {
    position: relative;
    /* Above the card, so the card's edge breaks where the notch joins */
    z-index: 5;
    display: block;
    height: 0;
    &::before {
        content: '';
        position: absolute;
        top: calc(var(--notch-y) - 4px);
        left: -4px;
        width: 8px;
        height: 8px;
        rotate: 45deg;
        background: white;
        border-inline-start: 1px solid var(--color-gray-200);
        border-bottom: 1px solid var(--color-gray-200);
    }
}
.dark .c-comments-notch::before {
    background: var(--color-gray-900);
    border-color: var(--color-gray-700);
}

/* Once the comments scroll, a line and a faint shadow under the title, as st-separator-on-scroll does */
@property --edge-shadow { syntax: '<number>'; inherits: true; initial-value: 0; }
@keyframes comments-line-on-scroll { 0% { border-top-color: transparent; } 0.01%, 100% { border-top-color: var(--color-gray-300); } }
@keyframes comments-shadow-on-scroll { to { --edge-shadow: 1; } }
.c-comments-scroll {
    border-top: 1px solid transparent;
    overscroll-behavior-y: contain;
    animation: comments-line-on-scroll linear both, comments-shadow-on-scroll linear both;
    animation-timeline: scroll(self block), scroll(self block);
    animation-range: normal, 0 1.5rem;
    &::before {
        content: '';
        position: sticky;
        z-index: 1;
        top: 0;
        display: block;
        height: 0;
        margin-inline: -0.75rem;
        box-shadow: 0 0 12px 6px rgb(0 0 0 / calc(var(--edge-shadow) * 0.06));
    }
}
@keyframes comments-line-on-scroll-dark { 0% { border-top-color: transparent; } 0.01%, 100% { border-top-color: var(--color-gray-700); } }
.dark .c-comments-scroll { animation-name: comments-line-on-scroll-dark, comments-shadow-on-scroll; }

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

/* What a comments card covers while open: grey at 15%, blurred 3px, easing in, back quickly on close */
aside:has([data-workflow-sidebar]) > * > *,
[data-workflow-field] {
    transition: opacity 150ms ease-out, filter 150ms ease-out;
}
.c-comments-faded > * > *,
.c-comments-faded-field {
    opacity: 0.15;
    filter: grayscale(1) blur(3px);
    transition: opacity 500ms cubic-bezier(0.45, 0, 0.2, 1), filter 500ms cubic-bezier(0.45, 0, 0.2, 1);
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
