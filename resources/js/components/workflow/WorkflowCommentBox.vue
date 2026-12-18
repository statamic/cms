<script setup>
import { computed, nextTick, onMounted, ref } from 'vue';
import { Button } from '@ui';
import { mentionable, me } from './use-workflow.js';

// Prototype: where a comment or reply is written. Enter sends (Shift+Enter for a new line), Esc cancels, and typing @ lists the people who
// can be mentioned: arrow keys move through them, Enter or Tab picks one.
const props = defineProps({
    placeholder: { type: String, default: () => __('Comment, or @mention someone') },
    sendText: { type: String, default: () => __('Comment') },
    autofocus: { type: Boolean, default: false },
    /** A reply box stays put, so it has no Cancel */
    cancellable: { type: Boolean, default: true },
    /** Its name for screen readers, when the placeholder doesn't say enough */
    label: { type: String, default: null },
    /** Text to start with, when editing a comment */
    initial: { type: String, default: '' },
});

const emit = defineEmits(['send', 'cancel']);

const text = ref(props.initial);
const input = ref(null);
const mention = ref(null); // { start, query }
const highlighted = ref(0);

const matches = computed(() => {
    if (!mention.value) return [];
    const query = mention.value.query.toLowerCase();
    return mentionable.filter((name) => name !== me() && name.toLowerCase().startsWith(query));
});

// Is the caret just after "@something"?
function findMention() {
    const el = input.value;
    const before = text.value.slice(0, el.selectionStart);
    const match = before.match(/(^|\s)@(\w*)$/);
    mention.value = match ? { start: el.selectionStart - match[2].length - 1, query: match[2] } : null;
    highlighted.value = 0;
}

function pick(name) {
    const el = input.value;
    const end = el.selectionStart;
    text.value = `${text.value.slice(0, mention.value.start)}@${name} ${text.value.slice(end)}`;
    const caret = mention.value.start + name.length + 2;
    mention.value = null;
    nextTick(() => {
        el.focus();
        el.setSelectionRange(caret, caret);
    });
}

function send() {
    if (!text.value.trim()) return;
    emit('send', text.value.trim());
    text.value = '';
    mention.value = null;
}

function keydown(event) {
    if (mention.value && matches.value.length) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            highlighted.value = (highlighted.value + step + matches.value.length) % matches.value.length;
            return;
        }
        if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault();
            pick(matches.value[highlighted.value]);
            return;
        }
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            mention.value = null;
            return;
        }
    }
    if (event.key === 'Enter' && !event.shiftKey && !event.metaKey && !event.ctrlKey) {
        event.preventDefault();
        send();
    } else if (event.key === 'Escape' && props.cancellable) {
        event.preventDefault();
        event.stopPropagation();
        emit('cancel', { escape: true });
    }
}

defineExpose({ focus: () => input.value?.focus() });

// Editing puts you at the end of the comment's text
onMounted(() => {
    if (!props.initial) return;
    input.value.focus();
    input.value.setSelectionRange(text.value.length, text.value.length);
});
</script>

<template>
    <div class="relative">
        <!-- The @mention list sits against the text box, not the buttons below it -->
        <div class="relative">
            <textarea
                ref="input"
                data-workflow-comment-box
                v-model="text"
                rows="1"
                class="field-sizing-content block max-h-40 min-h-9 w-full resize-none rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-ui-sm placeholder:text-gray-500 focus:outline-2 focus:outline-blue-400 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                :placeholder="placeholder"
                :aria-label="label ?? placeholder"
                role="combobox"
                :aria-expanded="!!(mention && matches.length)"
                aria-autocomplete="list"
                :autofocus="autofocus"
                @input="findMention"
                @click="findMention"
                @keydown="keydown"
            />
            <ul
                v-if="mention && matches.length"
                role="listbox"
                class="absolute start-0 top-full z-(--z-index-above) mt-1 min-w-40 rounded-lg border border-gray-200 bg-white p-1 text-sm shadow-lg dark:border-gray-700 dark:bg-gray-900"
            >
                <li
                    v-for="(name, i) in matches"
                    :key="name"
                    role="option"
                    :aria-selected="i === highlighted"
                    class="cursor-pointer rounded-md px-2 py-1"
                    :class="i === highlighted ? 'bg-gray-100 dark:bg-gray-800' : ''"
                    @mousedown.prevent="pick(name)"
                >
                    @{{ name }}
                </li>
            </ul>
        </div>
        <div v-if="cancellable || text.trim()" class="mt-2 flex justify-end gap-2">
            <Button v-if="cancellable" size="xs" variant="ghost" :text="__('Cancel')" @click="emit('cancel')" />
            <Button size="xs" variant="primary" :text="sendText" :disabled="!text.trim() || text.trim() === initial" @click="send" />
        </div>
    </div>
</template>
