<script setup>
import {
    Tabs,
    TabList,
    TabTrigger,
    Button,
    Dropdown,
    DropdownMenu,
    DropdownItem,
} from '@ui';
import TabContent from './TabContent.vue';
import TabProvider from './TabProvider.vue';
import SidebarField from './SidebarField.vue';
import SidebarDetails from './SidebarDetails.vue';
import { injectContainerContext } from './Container.vue';
import Sections from './Sections.vue';
import { ref, computed, reactive, useSlots, onMounted, onUnmounted, nextTick, watch } from 'vue';
import ElementContainer from '@/components/ElementContainer.vue';
import ShowField from '@/components/field-conditions/ShowField.js';
import { createTabsOverflowTracker } from '@/util/tabs-overflow.js';
import { preferences } from '@api';

const props = defineProps({
    /**
     * On narrow forms, show slug and date in a toolbar below the tabs. Other sidebar fields
     * and compact actions follow the first visible tab, or stand alone if no tabs are visible.
     */
    compactSidebar: { type: Boolean, default: false },
    /** Whether the `actions` slot renders anything when its `compact` slot prop is `true`. */
    hasCompactActions: { type: Boolean, default: false },
});

const slots = useSlots();
const { blueprint, visibleValues, extraValues, revealerValues, errors, hiddenFields, setHiddenField, container, rememberTab } = injectContainerContext();
const tabs = computed(() => reactive(blueprint.value.tabs));
const width = ref(null);
const sidebarTab = computed(() => tabs.value.find((tab) => tab.handle === 'sidebar'));
const mainTabs = computed(() =>
    layout.value !== 'stacked' && sidebarTab.value ? tabs.value.filter((tab) => tab.handle !== 'sidebar') : tabs.value,
);

function isFieldVisible(field) {
    return new ShowField(
        visibleValues.value,
        extraValues.value,
        visibleValues.value,
        revealerValues.value,
        hiddenFields.value,
        setHiddenField,
        { container }
    ).showField(field, field.handle);
}

const visibleMainTabs = computed(() => {
    return mainTabs.value.filter((tab) => tab.sections.some((section) => section.fields.some(isFieldVisible)));
});
const hasMultipleVisibleMainTabs = computed(() => visibleMainTabs.value.length > 1);
const firstTab = computed(() => visibleMainTabs.value[0]?.handle ?? '');

const isToolbarField = (field) => ['slug', 'date'].includes(field.handle) && field.type === field.handle;
const toolbarFields = computed(() => sidebarTab.value?.sections.flatMap((section) => section.fields.filter(isToolbarField)) ?? []);
const detailsTab = computed(() => {
    if (!sidebarTab.value) return null;

    return reactive({
        ...sidebarTab.value,
        sections: sidebarTab.value.sections
            .map((section) => ({ ...section, fields: section.fields.filter((field) => !isToolbarField(field)) }))
            .filter((section) => section.fields.length),
    });
});
const hasDetails = computed(() => props.hasCompactActions || detailsTab.value?.sections.some((section) => section.fields.some(isFieldVisible)));

// The narrowest form that docks the sidebar. The default leaves the main column 760px beside the 320px sidebar
// and its gap. Tucking the sidebar away or showing it again remembers the current width instead.
const minDockWidth = 921;
const dockWidthPreferenceKey = 'publish.sidebar_dock_width';
const dockWidth = ref(preferences.get(dockWidthPreferenceKey) ?? 1112);

function setDockWidth(value) {
    dockWidth.value = Math.max(minDockWidth, Math.round(value));
    preferences.set(dockWidthPreferenceKey, dockWidth.value);
}

// Animates the switch between the docked sidebar and the toolbar, where the browser supports it. The transition
// names apply only while this form animates, because another form on the page with the same names would cancel it.
const animatingLayout = ref(false);

async function animateLayoutChange(update) {
    if (!document.startViewTransition || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return update();

    animatingLayout.value = true;
    await nextTick();
    const transition = document.startViewTransition(async () => {
        update();
        await nextTick();
    });
    transition.finished.finally(() => (animatingLayout.value = false));
}

const tuckSidebar = () => animateLayoutChange(() => setDockWidth(width.value + 1));
const showSidebar = () => animateLayoutChange(() => setDockWidth(width.value));
const canShowSidebar = computed(() => width.value >= minDockWidth);

// ] toggles the sidebar, as [ toggles the nav.
let sidebarKeyBinding;

onMounted(() => {
    if (!props.compactSidebar) return;

    sidebarKeyBinding = Statamic.$keys.bind([']'], (e) => {
        if (shouldShowSidebar.value) tuckSidebar();
        else if (isCompact.value && canShowSidebar.value) showSidebar();
        else return;

        e.preventDefault();
    });
});

onUnmounted(() => sidebarKeyBinding?.destroy());

// Forms that don't opt into the toolbar keep the sidebar as a tab at narrow widths.
const layout = computed(() => {
    if (!slots.actions && !sidebarTab.value) return 'none';
    if (!width.value) return 'stacked';
    if (!props.compactSidebar) return width.value > 920 ? 'docked' : 'stacked';
    return width.value >= dockWidth.value ? 'docked' : 'compact';
});
const shouldShowSidebar = computed(() => layout.value === 'docked');
const isCompact = computed(() => layout.value === 'compact');

const activeTab = ref(firstTab.value);

onMounted(() => setActiveTabFromHash());

function setActive(tab) {
    activeTab.value = visibleMainTabs.value.some((t) => t.handle === tab) ? tab : firstTab.value;
}

function setActiveTabFromHash() {
    if (!rememberTab.value) return;

    if (window.location.hash.length === 0) return;

    setActive(window.location.hash.substr(1));
}

watch(visibleMainTabs, () => setActive(activeTab.value));

watch(
    () => activeTab.value,
    (tab) => {
        if (rememberTab.value) window.location.hash = tab
    }
);

const fieldTabMap = computed(() => {
    let map = {};

    Object.values(tabs.value).forEach((tab) => {
        tab.sections.forEach((section) => {
            section.fields.forEach((field) => {
                if (isCompact.value && tab.handle === 'sidebar') {
                    if (!isToolbarField(field)) map[field.handle] = firstTab.value;
                } else {
                    map[field.handle] = tab.handle;
                }
            });
        });
    });

    return map;
});

const tabsWithErrors = computed(() => {
    return [
        ...new Set(
            Object.keys(errors.value)
                .map((handle) => handle.split('.')[0])
                .filter((handle) => fieldTabMap.value[handle])
                .map((handle) => fieldTabMap.value[handle]),
        ),
    ];
});

function tabHasError(tab) {
    return tabsWithErrors.value.includes(tab.handle);
}

const tabWrapper = ref(null);
const tabInner = ref(null);
const hasOverflow = ref(false);
const overflowedTabs = ref([]);
const overflowTracker = createTabsOverflowTracker({
    getWrapper: () => tabWrapper.value,
    getInner: () => tabInner.value,
    getItems: () => visibleMainTabs.value,
    onUpdate: ({ hasOverflow: nextHasOverflow, overflowedItems }) => {
        hasOverflow.value = nextHasOverflow;
        overflowedTabs.value = overflowedItems;
    },
});

function checkOverflow() {
    overflowTracker.checkOverflow();
}

watch(tabWrapper, (el) => {
    if (el) {
        overflowTracker.observe();
        nextTick(checkOverflow);
    }
});

// Only watch what the tab bar shows; deep-watching the tabs would traverse the whole blueprint.
watch(() => visibleMainTabs.value.map((tab) => `${tab.handle}:${tab.display}`).join('|'), () => {
    nextTick(checkOverflow);
});

onUnmounted(() => {
    overflowTracker.disconnect();
});
</script>

<template>
    <ElementContainer @resized="width = $event.width">
        <div>
            <Tabs v-if="width" v-model:modelValue="activeTab">
                <div v-if="hasMultipleVisibleMainTabs" class="flex items-center gap-x-2 -mt-2 mb-6">
                    <div class="flex-1 flex items-center gap-x-2.5 min-w-0">
                        <TabList class="flex-1 min-w-0 overflow-x-clip overflow-y-visible pe-0.25">
                            <div ref="tabWrapper" class="min-w-0 flex-1 flex overflow-clip px-0.25">
                                <div ref="tabInner" class="flex items-center gap-x-2.5 shrink-0">
                                    <TabTrigger
                                        v-for="tab in visibleMainTabs"
                                        :key="tab.handle"
                                        :name="tab.handle"
                                        :class="{ '!text-red-600': tabHasError(tab) }"
                                    >
                                        <span class="block max-w-48 overflow-clip text-ellipsis whitespace-nowrap" v-tooltip="__(tab.display).length > 24 ? __(tab.display) : null">{{ __(tab.display) }}</span>
                                    </TabTrigger>
                                </div>
                            </div>
                        </TabList>
                        <Dropdown
                            v-if="overflowedTabs.length"
                            align="end"
                            side="bottom"
                            class="shrink-0"
                        >
                            <template #trigger>
                                <Button
                                    icon="dots"
                                    variant="ghost"
                                    size="sm"
                                    :aria-label="__('Open dropdown menu')"
                                />
                            </template>
                            <DropdownMenu>
                                <DropdownItem
                                    v-for="tab in overflowedTabs"
                                    :key="tab.handle"
                                    :icon="tab.icon"
                                    :class="{ 'bg-gray-100 dark:bg-gray-800': activeTab === tab.handle }"
                                    @click="setActive(tab.handle)"
                                >
                                    <span class="block max-w-48 overflow-hidden text-ellipsis whitespace-nowrap">
                                        {{ __(tab.display) }}
                                    </span>
                                </DropdownItem>
                            </DropdownMenu>
                        </Dropdown>
                    </div>
                </div>

                <div v-if="isCompact" class="@container mb-6 [contain:inline-size]" :class="{ '-mt-2': !hasMultipleVisibleMainTabs, '[view-transition-name:publish-toolbar]': animatingLayout }">
                    <div
                        class="relative flex flex-wrap items-center gap-1.5 rounded-xl bg-gray-50 p-1.5 ring-1 ring-gray-200 dark:bg-gray-850 dark:ring-gray-700/80"
                        data-publish-compact-sidebar
                    >
                        <div v-if="toolbarFields.length" class="flex min-w-0 flex-1 items-start gap-1.5 @max-xl:basis-full @max-sm:flex-wrap @max-sm:*:basis-full">
                            <SidebarField v-for="field in toolbarFields" :key="field.handle" :field="field" />
                        </div>
                        <div v-if="toolbarFields.length && slots.meta" class="mx-1 h-5 w-px shrink-0 bg-gray-200 @max-xl:hidden dark:bg-gray-700" />
                        <div class="flex shrink-0 items-center gap-1 @max-xl:w-full">
                            <slot name="meta" />
                            <Button
                                v-if="canShowSidebar"
                                size="sm"
                                variant="ghost"
                                icon="bar-sidebar-right-panel-open"
                                :aria-label="__('Expand Metadata')"
                                v-tooltip="__('Expand Metadata')"
                                @click="showSidebar"
                            />
                        </div>
                    </div>
                </div>

                <div :class="{ 'grid grid-cols-[1fr_320px] gap-8': shouldShowSidebar, '[view-transition-name:publish-main]': animatingLayout }">
                    <component
                        v-for="tab in mainTabs"
                        :key="tab.handle"
                        :name="tab.handle"
                        :is="hasMultipleVisibleMainTabs ? TabContent : 'div'"
                        :force-mount="hasMultipleVisibleMainTabs ? true : null"
                        :class="{ 'hidden': tab.handle !== activeTab }"
                        @revealed="setActive(tab.handle)"
                    >
                        <TabProvider :tab="tab">
                            <slot :tab="tab">
                                <Sections />
                            </slot>

                            <slot v-if="layout === 'stacked'" name="actions" />
                        </TabProvider>
                    </component>

                    <aside class="space-y-6 starting-style-transition-children" :class="{ 'col-start-2': !firstTab, '[view-transition-name:publish-sidebar]': animatingLayout }" v-if="shouldShowSidebar">
                        <slot name="actions" :hideSidebar="compactSidebar ? tuckSidebar : null" />
                        <TabProvider v-if="sidebarTab" :tab="sidebarTab">
                            <Sections />
                        </TabProvider>
                    </aside>
                </div>

                <SidebarDetails v-if="isCompact && hasDetails" v-show="activeTab === firstTab" :tab="detailsTab" @revealed="setActive(firstTab)">
                    <slot name="actions" :compact="true" />
                </SidebarDetails>
            </Tabs>
        </div>
    </ElementContainer>
</template>

<style>
/* Hiding or showing the sidebar: it slides off to the end while the toolbar drops in, and the form widens under both. */
::view-transition-group(publish-main),
::view-transition-group(publish-sidebar),
::view-transition-group(publish-toolbar) {
    animation-duration: 300ms;
    animation-timing-function: cubic-bezier(0.2, 0, 0, 1);
}

/* Pin both snapshots of the form to its top corner, so its text slides into place instead of stretching. */
::view-transition-old(publish-main),
::view-transition-new(publish-main) {
    width: 100%;
    height: 100%;
    object-fit: none;
    object-position: left top;
    animation-duration: 300ms;
}

::view-transition-old(publish-sidebar) {
    animation: 220ms cubic-bezier(0.4, 0, 1, 1) both publish-sidebar-out;
}

::view-transition-new(publish-sidebar) {
    animation: 300ms cubic-bezier(0.2, 0, 0, 1) 60ms both publish-sidebar-in;
}

::view-transition-new(publish-toolbar) {
    animation: 260ms cubic-bezier(0.2, 0, 0, 1) 80ms both publish-toolbar-in;
}

::view-transition-old(publish-toolbar) {
    animation: 160ms ease-in both publish-toolbar-out;
}

@keyframes publish-sidebar-out { to { opacity: 0; transform: translateX(24px); } }
@keyframes publish-sidebar-in { from { opacity: 0; transform: translateX(24px); } }
@keyframes publish-toolbar-in { from { opacity: 0; transform: translateY(-6px) scale(0.98); } }
@keyframes publish-toolbar-out { to { opacity: 0; transform: translateY(-6px) scale(0.98); } }
</style>
