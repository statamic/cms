<script setup>
import { computed } from 'vue';
import { Button, Dropdown, DropdownMenu, DropdownItem, Icon } from '@ui';
import { mode, setMode, canEditDirectly } from './use-workflow.js';

// Prototype: the mode you're editing the entry in, a dropdown in its header, like Google Docs' Editing / Suggesting / Viewing. A writer
// can't publish, so Editing isn't open to them.
const modes = computed(() => [
    { value: 'editing', icon: 'pencil', label: __('Editing'), text: __('Edit and publish directly'), disabled: !canEditDirectly() },
    { value: 'suggesting', icon: 'edit-pen', label: __('Suggesting'), text: __('Changes become suggestions for a reviewer') },
    { value: 'viewing', icon: 'eye', label: __('Viewing'), text: __('Read and comment, without changing anything') },
]);
const current = computed(() => modes.value.find((m) => m.value === mode()));

// Each mode's colour: suggesting in the suggestions' green, viewing in grey
const tint = (value) =>
    ({
        suggesting: 'border-emerald-400 bg-emerald-50 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300',
        viewing: 'border-gray-300 bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    })[value] ?? '';
</script>

<template>
    <!-- The mode you're in, with all three to pick from -->
    <Dropdown>
        <template #trigger>
            <Button :icon="current.icon" icon-append="chevron-down" :text="current.label" :class="tint(current.value)" :aria-label="__('Mode: :mode', { mode: current.label })" />
        </template>
        <DropdownMenu class="w-72">
            <DropdownItem v-for="m in modes" :key="m.value" :icon="m.icon" :disabled="m.disabled || undefined" @select="setMode(m.value)">
                <span class="flex min-w-0 flex-col py-0.5">
                    <span class="flex items-center gap-2 font-medium">
                        {{ m.label }}
                        <Icon v-if="m.value === current.value" name="checkmark" class="size-3 text-gray-500" />
                    </span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ m.disabled ? __('Needs permission to publish') : m.text }}</span>
                </span>
            </DropdownItem>
        </DropdownMenu>
    </Dropdown>
</template>
