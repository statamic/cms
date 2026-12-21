<script setup>
import {
    Tabs,
    TabList,
    TabTrigger,
    TabProvider,
    Button,
    Dropdown,
    DropdownMenu,
    DropdownItem,
} from '@ui';
import TabContent from './TabContent.vue';
import { injectContainerContext } from './Container.vue';
import Sections from './Sections.vue';
import { ref, computed, reactive, useSlots, onMounted, onUnmounted, nextTick, watch } from 'vue';
import ElementContainer from '@/components/ElementContainer.vue';
import ShowField from '@/components/field-conditions/ShowField.js';
import { createTabsOverflowTracker } from '@/util/tabs-overflow.js';

const slots = useSlots();
const { blueprint, visibleValues, extraValues, revealerValues, errors, hiddenFields, setHiddenField, container, rememberTab } = injectContainerContext();
const tabs = computed(() => reactive(blueprint.value.tabs));
const width = ref(null);
const sidebarTab = computed(() => tabs.value.find((tab) => tab.handle === 'sidebar'));
const mainTabs = computed(() =>
    shouldShowSidebar.value && sidebarTab.value ? tabs.value.filter((tab) => tab.handle !== 'sidebar') : tabs.value,
);
const visibleMainTabs = computed(() => {
    return mainTabs.value.filter((tab) => {
        return tab.sections.some((section) => {
            return section.fields.some((field) => {
                return new ShowField(
                    visibleValues.value,
                    extraValues.value,
                    visibleValues.value,
                    revealerValues.value,
                    hiddenFields.value,
                    setHiddenField,
                    { container }
                ).showField(field, field.handle);
            });
        });
    });
});
const hasMultipleVisibleMainTabs = computed(() => visibleMainTabs.value.length > 1);
// Showing the sidebar can make the page tall enough to need a scrollbar, and hiding it can make it short enough to lose it.
// A classic scrollbar takes ~15-17px from this width, and more when zoomed out, so the sidebar only hides again once the
// width is well below where it appears. Otherwise both would keep switching each other at some window widths.
// 880 still leaves the fields room for their 12 column grid.
const wideEnoughForSidebar = computed((wasWide) => width.value > (wasWide ? 880 : 920));
const shouldShowSidebar = computed(() => (slots.actions || sidebarTab.value) && wideEnoughForSidebar.value);

// Applied on the next frame so swapping layouts doesn't set off a ResizeObserver loop error, including the first
// measurement, as the sidebar it shows can add a scrollbar straight away.
let resizeFrame;
function resized(event) {
    cancelAnimationFrame(resizeFrame);
    resizeFrame = requestAnimationFrame(() => (width.value = event.width));
}

const activeTab = ref(visibleMainTabs.value[0].handle);

onMounted(() => setActiveTabFromHash());

function setActive(tab) {
    if (visibleMainTabs.value.some((t) => t.handle === tab)) {
        activeTab.value = tab;
    } else {
        activeTab.value = visibleMainTabs.value[0].handle;
    }
}

function setActiveTabFromHash() {
    if (!rememberTab.value) return;

    if (window.location.hash.length === 0) return;

    setActive(window.location.hash.substr(1));
}

watch(
	() => shouldShowSidebar.value,
	() => {
		if (shouldShowSidebar.value && activeTab.value === 'sidebar') {
			setActive(visibleMainTabs.value[0].handle);
		}
	}
);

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
                map[field.handle] = tab.handle;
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
    cancelAnimationFrame(resizeFrame);
});
</script>

<template>
    <ElementContainer @resized="resized">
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

                <div :class="{ 'grid grid-cols-[1fr_320px] gap-8': shouldShowSidebar }">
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

                            <slot v-if="!shouldShowSidebar" name="actions" />
                        </TabProvider>
                    </component>

                    <aside class="space-y-6 starting-style-transition-children" v-if="shouldShowSidebar">
                        <slot name="actions" />
                        <TabProvider v-if="sidebarTab" :tab="sidebarTab">
                            <Sections />
                        </TabProvider>
                    </aside>
                </div>
            </Tabs>
        </div>
    </ElementContainer>
</template>
