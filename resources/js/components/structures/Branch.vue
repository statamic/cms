<template>
    <div class="page-tree-branch flex" :class="{ 'page-tree-branch--has-children': hasChildren }">
        <slot name="branch-action" :branch="page">
            <div v-if="editable" class="page-move w-6" />
        </slot>
        <div class="flex flex-1 items-center px-1.5 text-xs leading-normal">
            <div class="flex gap-2 sm:gap-3 grow items-center py-3" @click="$emit('branch-clicked', page)">
                <ui-status-indicator :status="page.status" v-tooltip="getStatusTooltip()" />
                <template v-if="isRoot">
                    <!-- Out of the Tab order: Chrome would otherwise make it an empty stop, because the tooltip listens for focus -->
                    <ui-icon name="home" class="size-4" tabindex="-1" v-tooltip="__('This is the root page')" />
                    <span class="sr-only">{{ __('This is the root page') }}</span>
                </template>
                <a
                    @click.prevent="$emit('edit', $event)"
                    :class="{ 'text-sm font-medium is-top-level-branch': isTopLevelBranch }"
                    :href="page.edit_url"
                    v-text="title"
                />

                <!-- Prototype: a link the AI chat added, until you save or edit it. The same badge and Undo as a blueprint field the AI added. -->
                <template v-if="aiAdded">
                    <ui-badge size="sm" icon="plus" class="shrink-0 bg-gray-100 border-gray-400 text-gray-800 dark:border dark:bg-gray-700 dark:border-gray-500 dark:text-gray-100" :text="__('Added by AI')" />
                    <button type="button" class="shrink-0 cursor-pointer rounded-md px-1 py-0.5 text-2xs/4 text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white" @click.stop="undoAi">
                        <ui-icon name="undo" class="inline size-3! -mt-0.5 me-0.5 align-middle" />
                        {{ __('Undo') }}
                    </button>
                </template>

                <span
                    v-if="showSlugs"
                    class="pt-[2px] font-mono text-2xs text-gray-700 dark:text-gray-500"
                >
                    {{ slugPath }}
                </span>

                <ui-button
                    v-if="hasChildren"
                    class="transition duration-100 [&_svg]:size-4! -mx-1.5 -my-1"
                    icon="chevron-down"
                    size="xs"
                    round
                    variant="ghost"
                    :class="{ '-rotate-90 is-closed': !isOpen, 'is-open': isOpen }"
                    :aria-label="isOpen ? __('Collapse') : __('Expand')"
                    :aria-expanded="isOpen"
                    @click.stop="$emit('toggle-open')"
                />

                <div v-if="page.collection && editable" class="flex items-center gap-2">
                    <Icon name="navigation" class="size-3.5 text-gray-500" />
                    <div>
                        <Link :href="page.collection.create_url" v-text="__('Add')" class="hover:text-ui-accent-text" />
                        <span class="mx-1 text-gray-400 dark:text-gray-500">/</span>
                        <Link :href="page.collection.edit_url" v-text="__('List')" class="hover:text-ui-accent-text" />
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <ui-badge
                    v-if="showBlueprint && page.entry_blueprint"
                    :text="__(page.entry_blueprint.title)"
                    size="sm"
                    variant="filled"
                    v-tooltip="__('Blueprint')"
                />

                <slot name="branch-icon" :branch="page" />

                <template v-if="editable">
                    <slot
                        name="branch-options-dropdown"
                        :branch="page"
                        :depth="depth"
                        :remove-branch="remove"
                        :is-root="isRoot"
                    >
                        <Dropdown placement="left-start" :class="{ invisible: isRoot }">
                            <DropdownMenu>
                                <slot
                                    name="branch-options"
                                    :branch="page"
                                    :depth="depth"
                                    :remove-branch="remove"
                                />
                            </DropdownMenu>
                        </Dropdown>
                    </slot>
                </template>
            </div>
        </div>
    </div>
</template>

<script>
import { Dropdown, DropdownMenu, Icon } from '@/components/ui';
import { Link } from '@inertiajs/vue3';
import { aiAddedLinks } from '@/composables/use-ai-navigation.js';

export default {
    components: { Link, Dropdown, DropdownMenu, Icon },
    props: {
        page: Object,
        depth: Number,
        root: Boolean,
        firstPageIsRoot: Boolean,
        isOpen: Boolean,
        hasChildren: Boolean,
        showBlueprint: Boolean,
        showSlugs: Boolean,
        editable: { type: Boolean, default: true },
        stat: Object,
    },

    data() {
        return {
            editing: false,
        };
    },

    computed: {
        isTopLevelBranch() {
            return this.depth === 1;
        },

        isRoot() {
            return this.root;
        },

        isEntry() {
            return Boolean(this.page.id);
        },

        isLink() {
            return !this.page.id && this.page.title && this.page.url;
        },

        isText() {
            return this.page.title && !this.page.url;
        },

        title() {
            return this.page.title || this.page.entry_title || this.page.url;
        },

        // Prototype: whether the AI chat added this link (see use-ai-navigation.js)
        aiAdded() {
            return aiAddedLinks.has(this.page.id);
        },

        slugPath() {
            return this.isRoot ? '/' : '/' + this.page.slug;
        },
    },

    methods: {
        getStatusTooltip() {
            let label = __(this.page.status) || __('Text item');

            return label[0].toUpperCase() + label.slice(1);
        },

        remove(deleteChildren) {
            this.$emit('removed', this.stat, deleteChildren);
        },

        // Prototype: puts back what was there, by taking the link the AI added out of the tree
        undoAi() {
            aiAddedLinks.delete(this.page.id);
            this.remove(true);
        },
    },
};
</script>
