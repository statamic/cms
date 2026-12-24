<script lang="ts">
export enum TreeDensity {
    Compressed = 'compressed',
    Expanded = 'expanded',
}

export enum SelectionType {
    Field = 'field',
    Page = 'page',
    Action = 'action',
}

export type Selection = {
    type: SelectionType;
    id: string;
};
</script>

<script setup lang="ts">
import LogicTreeField from './LogicTreeField.vue';
import LogicTreeFieldset from './LogicTreeFieldset.vue';
import LayoutPanel from '@/pages/layout/LayoutPanel.vue';
import FieldInspector from '@/components/forms/builder/FieldInspector.vue';
import PageInspector from '@/components/forms/builder/PageInspector.vue';
import ActionInspector from '@/components/forms/builder/ActionInspector.vue';
import { Button, Icon } from '@ui';
import { useSortable } from '@/composables/forms/use-drag-and-drop';
import { computed, nextTick, onMounted, onUnmounted, ref, useTemplateRef, watch } from 'vue';
import type { PropType } from 'vue';

const emit = defineEmits(['update:pages', 'select']);

const props = defineProps({
    pages: { type: Array, required: true },
    density: { type: String as PropType<TreeDensity>, default: TreeDensity.Compressed },
    selected: { type: Object as PropType<Selection>, default: null },
});

const tree = useTemplateRef('tree');
const isInspectorOpen = ref(false);
const isRightPanelCollapsed = ref(true);
// Page-leap connectors need to know whether anything sits in their way in the page columns
// they cross. That depends on live layout — section markers, density, etc. — so we measure
// bounding boxes rather than counting fields.
const adjacentRightCells = ref<Record<string, 'cell' | 'button'>>({});
let resizeObserver: ResizeObserver | null = null;

const pageAnchor = (pageIndex) => `--page-${pageIndex + 1}`;

const fieldConnections = computed(() => {
    const connections = {};

    props.pages.forEach((page, pageIndex) => {
        (page.rules ?? []).forEach((rule) => {
            if (! rule.destination) return;

            const destinationPageIndex = props.pages.findIndex((page) => page._id === rule.destination);
            if (destinationPageIndex <= pageIndex) return;

            const condition = (rule.conditions ?? []).find((condition) => condition.field && condition.value !== null && condition.value !== '');
            if (! condition?.field) return;

            connections[condition.field] = {
                endConnection: pageAnchor(destinationPageIndex),
                leap: destinationPageIndex - pageIndex > 1,
                destinationPageIndex,
            };
        });
    });

    return connections;
});

// A leap connector runs straight across from the middle of its cell, as far as the gap before its destination.
// If it would hit anything in the columns between the two, it bends up into the gap above the row instead.
const leapObstacles = '[data-field-item], [data-page-actions], .linked-list__section-marker-label, .linked-list__empty-section';

const measureAdjacentRightCells = () => {
    if (! tree.value) return;

    const columns = [...tree.value.querySelectorAll('.linked-list__column')];
    const obstacles = columns.map((column) => [...column.querySelectorAll<HTMLElement>(leapObstacles)]
        .map((element) => ({ element, rect: element.getBoundingClientRect() })));
    const adjacent = {};

    tree.value.querySelectorAll('.linked-list__page-leap').forEach((cell) => {
        const index = columns.indexOf(cell.closest('.linked-list__column'));
        const rect = cell.getBoundingClientRect();
        const lineY = rect.top + rect.height / 2;

        const hits = obstacles
            .slice(index + 1, Number(cell.dataset.destinationPageIndex))
            .flat()
            .filter(({ rect: next }) => next.top < lineY && next.bottom > lineY);

        if (hits.length) adjacent[cell.dataset.fieldId] = hits.every(({ element }) => 'pageActions' in element.dataset) ? 'button' : 'cell';
    });

    adjacentRightCells.value = adjacent;
};

const pageTitle = (page, pageIndex) => __(page.display) || __('Page :number', { number: pageIndex + 1 });

const fieldConnection = (field) => (field.type === 'import' ? null : fieldConnections.value[field.handle] ?? null);
const isConnectorDestination = (pageIndex) => connectorDestinationPageIndices.value.has(pageIndex);

const connectorDestinationPageIndices = computed(() => {
    return new Set(Object.values(fieldConnections.value).map((connection) => connection.destinationPageIndex));
});

const hasPageRules = (page) => (page.rules ?? []).some((rule) => {
    if (! rule.destination) {
        return false;
    }

    return (rule.conditions ?? []).some((condition) => condition.field && condition.value !== null && condition.value !== '');
});

const selectField = (field) => field.type === 'import' || emit('select', { type: SelectionType.Field, id: field._id });
const selectPage = (page) => emit('select', { type: SelectionType.Page, id: page._id });
const isFieldSelected = (field) => props.selected?.type === SelectionType.Field && props.selected.id === field._id;
const selectAction = (page) => emit('select', { type: SelectionType.Action, id: page._id });
const isActionSelected = (page) => props.selected?.type === SelectionType.Action && props.selected.id === page._id;
const actionLabel = (page) => page.button_label?.length ? __(page.button_label) : __('Next Page');
// Only pages with a page after them get buttons; the last page's Submit button has no logic.
const hasActions = (pageIndex) => pageIndex < props.pages.length - 1;
const isPageSelected = (page) => props.selected?.type === SelectionType.Page && props.selected.id === page._id;

const selectedFieldEndConnectionPageIndex = computed(() => {
    if (props.selected?.type !== SelectionType.Field) {
        return null;
    }

    for (const page of props.pages) {
        for (const section of page.sections) {
            const field = section.fields.find((f) => f._id === props.selected.id);

            if (field) {
                return fieldConnection(field)?.destinationPageIndex ?? null;
            }
        }
    }

    return null;
});

const isEndConnectionColumn = (pageIndex) => selectedFieldEndConnectionPageIndex.value === pageIndex;

const allSections = computed(() => props.pages.flatMap((page) => page.sections));

const moveField = (fromSectionId: string, toSectionId: string, oldIndex: number, newIndex: number) => {
    const pages = props.pages.map((page) => ({
        ...page,
        sections: page.sections.map((section) => ({ ...section, fields: [...section.fields] })),
    }));

    const sections = pages.flatMap((page) => page.sections);
    const fromSection = sections.find((section) => section._id === fromSectionId);
    const toSection = sections.find((section) => section._id === toSectionId);
    if (! fromSection || ! toSection) return;

    const [field] = fromSection.fields.splice(oldIndex, 1);
    if (! field) return;

    toSection.fields.splice(newIndex, 0, field);

    emit('update:pages', pages);
};

const onMirrorCreated = ({ source, mirror }) => {
    mirror.style.width = `${source.offsetWidth}px`;
    mirror.classList.add('linked-list__mirror');
};

useSortable({
    container: tree,
    sections: allSections,
    onFieldMoved: moveField,
    onMirrorCreated,
});

watch(() => props.selected, (selection) => {
    isInspectorOpen.value = false;

    if (selection) {
        isRightPanelCollapsed.value = false;
    }
});

// Fields moving or density changing can shift rows without always resizing the tree.
watch(() => [props.pages, props.density], () => nextTick(measureAdjacentRightCells), { deep: true });

// Puts focus back on the tree item a selection came from, once its inspector closes.
const focusSelection = (selection: Selection | null) => {
    if (!selection) return;

    const selector = {
        [SelectionType.Field]: `[data-field-id="${selection.id}"] button`,
        [SelectionType.Page]: `[data-form-page="${selection.id}"] .linked-list__page-name button`,
        [SelectionType.Action]: `[data-page-actions="${selection.id}"]`,
    }[selection.type];

    nextTick(() => tree.value?.querySelector<HTMLElement>(selector)?.focus());
};

const closeMobileInspector = () => {
    isInspectorOpen.value = false;
    focusSelection(props.selected);
};

const onEscape = (event: KeyboardEvent) => {
    if (event.key !== 'Escape') return;

    // Leave this Esc to an open dropdown, popover or modal, so it only closes that.
    if (event.defaultPrevented || document.querySelector('[data-dismissable-layer]')) return;

    if (isInspectorOpen.value) {
        closeMobileInspector();
        return;
    }

    if (props.selected) {
        const selection = props.selected;
        emit('select', null);
        focusSelection(selection);
        return;
    }

    if (!isRightPanelCollapsed.value) {
        isRightPanelCollapsed.value = true;
    }
};

onMounted(() => {
    document.addEventListener('keydown', onEscape);
    resizeObserver = new ResizeObserver(measureAdjacentRightCells);
    resizeObserver.observe(tree.value);
});

onUnmounted(() => {
    document.removeEventListener('keydown', onEscape);
    resizeObserver?.disconnect();
    resizeObserver = null;
});
</script>

<template>
    <div class="st-full-bleed-content st-separator-on-scroll col-span-full flex flex-col flex-1 min-h-0">
        <div class="flex-1 min-h-0 overflow-y-auto">
            <div ref="tree" class="linked-list-container">
                <div class="linked-list" :class="{ 'linked-list--expanded': density === TreeDensity.Expanded }">
                    <div
                        v-for="(page, pageIndex) in pages"
                        :key="page._id"
                        :data-form-page="page._id"
                        class="linked-list__column"
                        :class="{ 'linked-list__column--has-end-connection': isEndConnectionColumn(pageIndex) }"
                    >
                        <div
                            class="linked-list__page-name cursor-pointer"
                            :style="{ 'anchor-name': pageAnchor(pageIndex) }"
                            @click="selectPage(page)"
                        >
                            <div
                                class="flex w-full min-w-0 flex-nowrap items-center justify-center gap-1.5"
                                :class="{ '-ms-1.5': isConnectorDestination(pageIndex) }"
                            >
                                <Icon
                                    v-if="isConnectorDestination(pageIndex)"
                                    name="chevron-right"
                                    class="logic-arrow size-3! shrink-0 -ms-2.5 relative -top-0.25 text-blue-400 dark:text-blue-500"
                                    aria-hidden="true"
                                />
                                <button
                                    type="button"
                                    class="mx-auto flex w-full shrink-0 cursor-pointer justify-center items-center gap-2 rounded-xl border border-dashed border-gray-300 px-3.5 py-2 text-xs font-medium text-gray-850 bg-white dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                                    :class="{
                                        'w-[85%]!': isConnectorDestination(pageIndex),
                                        'ring-1 ring-blue-500 border-transparent': isPageSelected(page),
                                    }"
                                >
                                    <Icon name="page" class="size-4 shrink-0 -ms-1.5 text-gray-500 dark:text-gray-400" aria-hidden="true" />
                                    <span class="truncate">{{ pageTitle(page, pageIndex) }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="linked-list__sections">
                            <div
                                v-for="section in page.sections"
                                :key="section._id"
                                class="linked-list__section"
                            >
                                <div class="linked-list__section-marker" :aria-label="__(section.display) || __('Section')">
                                    <span class="linked-list__section-marker-label line-clamp-1 px-3 text-center" :title="__(section.display)">{{ __(section.display) || __('Section') }}</span>
                                </div>
                                <ul class="field-sort-container" :data-sort-section="section._id">
                                    <div v-if="! section.fields.length" class="linked-list__empty-section">
                                        {{ __('No fields') }}
                                    </div>
                                    <li
                                        v-for="field in section.fields"
                                        :key="field._id"
                                        data-field-item
                                        :data-field-id="field._id"
                                        :data-destination-page-index="fieldConnection(field)?.destinationPageIndex"
                                        :data-field-item-selected="isFieldSelected(field) ? '' : undefined"
                                        class="cursor-pointer"
                                        :class="{
                                            'linked-list__fieldset': field.type === 'import',
                                            'show-focus-within': field.type !== 'import',
                                            'linked-list__hidden-field': field.config?.hidden,
                                            'linked-list__connector': fieldConnection(field),
                                            'linked-list__page-leap': fieldConnection(field)?.leap,
                                            // Leap connectors that would hit something in a column they cross.
                                            'has-adjacent-cell': fieldConnection(field)?.leap && adjacentRightCells[field._id],
                                            'has-adjacent-button': fieldConnection(field)?.leap && adjacentRightCells[field._id] === 'button',
                                            'ring-1 ring-blue-500': isFieldSelected(field),
                                        }"
                                        :style="fieldConnection(field) ? { '--end-connection': fieldConnection(field).endConnection } : null"
                                        v-tooltip="field.type === 'import' ? __(`Logic can't be added to imported fields. Please edit the fieldset instead.`) : null"
                                        @click="selectField(field)"
                                    >
                                        <LogicTreeFieldset v-if="field.type === 'import'" :field="field" />

                                        <template v-else>
                                            <div v-if="fieldConnection(field)?.leap" class="linked-list__extra-leap-connector" />
                                            <LogicTreeField :field="field" />
                                        </template>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- The page buttons. They open the page's logic, as they do in the builder. -->
                        <div v-if="hasActions(pageIndex)" :id="`actions-${page._id}`" class="flex justify-center px-2">
                            <div class="relative">
                                <!-- Sits outside the button so the button stays centred under the column.
                                     The tooltip goes on a span, not the SVG: Chrome puts an SVG with a focus listener in the Tab order. -->
                                <span
                                    v-if="hasPageRules(page)"
                                    v-tooltip="__('Logic attached')"
                                    class="absolute end-full top-1/2 me-2 inline-flex -translate-y-1/2"
                                >
                                    <Icon name="logic-tree" class="size-3.5! text-gray-400 dark:text-gray-500" aria-hidden="true" />
                                </span>
                                <Button
                                    size="sm"
                                    variant="primary"
                                    :data-page-actions="page._id"
                                    class="border-0! dark:border-0! shadow-none!"
                                    :class="{ 'outline-2! outline-offset-2! outline-blue-500!': isActionSelected(page) }"
                                    style="--theme-color-primary: var(--theme-color-gray-950)"
                                    :text="actionLabel(page)"
                                    @click="selectAction(page)"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <Button
        v-if="selected"
        class="min-[1000px]:hidden sticky top-3 z-(--z-index-above) sm:translate-x-3 md:translate-x-9 mb-5 col-start-3 row-start-1"
        :text="__('Settings')"
        icon="cog"
        @click="isInspectorOpen = !isInspectorOpen"
    />

    <LayoutPanel v-if="!isRightPanelCollapsed" side="right" :mobile-open="isInspectorOpen">
        <PageInspector v-if="selected?.type === SelectionType.Page" />
        <ActionInspector v-else-if="selected?.type === SelectionType.Action" default-tab="logic" />
        <FieldInspector v-else-if="selected?.type === SelectionType.Field" />
    </LayoutPanel>

    <div
        class="mobile-panel-backdrop"
        :data-visible="isInspectorOpen"
        @click="closeMobileInspector"
    />
</template>
