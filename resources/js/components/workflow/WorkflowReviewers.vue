<script setup>
import { computed } from 'vue';
import { Avatar, Icon } from '@ui';
import { escapeHtml } from '@/bootstrap/globals.js';
import { person } from './use-workflow.js';

// Prototype: who reviews the entry, one to a line. A person with their avatar; a role (anyone who has it) with its card icon, then the
// first three members' faces and how many more. Once it's sent to someone, just them.
const props = defineProps({
    reviewers: { type: Array, default: () => [] },
    /** Who it was sent to, when it went to one person rather than any reviewer */
    sentTo: { type: String, default: null },
});

// Everyone, a role nobody has included (it says "Nobody yet"), or just who it was sent to
const shown = computed(() => {
    if (!props.sentTo) return props.reviewers;
    const match = props.reviewers.filter((r) => r.name === props.sentTo);
    return match.length ? match : [{ type: 'user', name: props.sentTo }];
});

// A role's members for its tooltip: the first eight, one to a line, then how many more. Escaped, as it's HTML.
function memberList(role) {
    const names = role.members.slice(0, 8).map((m) => escapeHtml(m.name));
    if (role.members.length > 8) names.push(`<span class="opacity-60">${__('and :count more', { count: role.members.length - 8 })}</span>`);
    return names.join('<br>');
}
</script>

<template>
    <ul class="space-y-2 text-sm text-gray-700 dark:text-gray-300">
        <li v-for="r in shown" :key="r.type + r.name" class="flex items-center gap-2">
            <template v-if="r.type === 'user'"><Avatar :user="person(r.name)" class="size-6 shrink-0 text-3xs" />{{ r.name }}</template>
            <template v-else>
                <!-- The role card, the Control Panel's icon for roles, in a space an avatar's width so the names line up -->
                <span class="flex size-6 shrink-0 items-center justify-center">
                    <Icon name="fieldtype-user_roles" class="size-4.75 text-gray-450" />
                </span>
                <span class="flex-1">{{ __('Any :role', { role: r.name }) }}</span>
                <!-- Hovering or tabbing to the faces lists who has the role. A plain arrow, as it's only information. -->
                <span v-if="r.members.length" class="flex shrink-0 cursor-default -space-x-1" tabindex="0" v-tooltip="{ content: memberList(r), html: true }">
                    <Avatar v-for="m in r.members.slice(0, 3)" :key="m.name" :user="m" class="size-5 text-3xs ring-2 ring-white dark:ring-gray-900" />
                    <span
                        v-if="r.members.length > 3"
                        class="flex size-5 shrink-0 items-center justify-center rounded-full bg-gray-200 text-[9px] font-medium text-gray-600 ring-2 ring-white dark:bg-gray-700 dark:text-gray-300 dark:ring-gray-900"
                    >+{{ r.members.length - 3 }}</span>
                </span>
                <!-- A role nobody has: a grey 0 where the faces go, like the +14 circle, with what it means in a tooltip -->
                <span
                    v-else
                    class="flex size-5 shrink-0 cursor-default items-center justify-center rounded-full bg-gray-200 text-[9px] font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300"
                    tabindex="0"
                    v-tooltip="__('Nobody has this role yet')"
                >0</span>
            </template>
        </li>
    </ul>
</template>
