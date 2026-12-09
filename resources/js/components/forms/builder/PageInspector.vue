<script setup lang="ts">
import { Button, ConfirmationModal, Field, Icon, Input, TabContent, TabList, Tabs, TabTrigger, Textarea } from '@ui';
import { computed, ref } from 'vue';
import { injectBuilderContext } from '@/pages/forms/Builder.vue';
import { watchEdits } from '@/composables/forms/watch-edits';

const { deletePage, dirty, inspecting: page, pages, showFieldDirection } = injectBuilderContext();

enum PageInspectorTabs {
    Settings = 'settings',
}

const confirmingDelete = ref(false);
const activeTab = ref<PageInspectorTabs>(PageInspectorTabs.Settings);

const pageIndex = computed(() => pages.value.findIndex((p) => p._id === page.value._id));
const canDeletePage = computed(() => pages.value.length > 1);
const pageTitle = computed(() => page.value.display ? __(page.value.display) : placeholderTitle.value);
const placeholderTitle = computed(() => __('Page :current of :total', {
    current: pageIndex.value + 1,
    total: pages.value.length,
}));

const confirmDelete = () => confirmingDelete.value = true;
const handleDeletePage = () => deletePage(page.value._id);

watchEdits(page, () => page.value.display, dirty);
watchEdits(page, () => page.value.instructions, dirty);
</script>

<template>
    <div class="@container relative pt-6 pb-40 max-[1000px]:pb-12 px-2.5 pe-4.5">
        <Tabs v-model:modelValue="activeTab" :unmount-on-hide="false">
            <TabList class="inline-flex flex-wrap [&_button]:w-auto! mb-4 mx-0!">
                <TabTrigger :name="PageInspectorTabs.Settings" :text="__('Settings')" />
            </TabList>

            <TabContent :name="PageInspectorTabs.Settings">
                <div class="group/logic-tab space-y-6 pt-8">
                    <div>
                        <div class="mb-1.5 flex min-w-0 items-center gap-1.5 text-[13px] text-gray-600 dark:text-gray-400">
                            <Icon name="page" class="size-[13px] shrink-0" aria-hidden="true" />
                            <span class="truncate">{{ __('Page') }}</span>
                        </div>
                        <a :href="`#page-${page._id}`" class="flex w-fit max-w-full items-center gap-1.5 text-xl font-medium antialiased">
                            {{ pageTitle }}
                            <div v-if="showFieldDirection" class="grid *:[grid-area:1/1]">
                                <Icon name="arrow-up" data-field-direction-up aria-hidden="true" />
                                <Icon name="arrow-down" data-field-direction-down aria-hidden="true" />
                            </div>
                        </a>
                    </div>

                    <Field :label="__('Label')">
                        <Input v-model="page.display" :placeholder="placeholderTitle" focus />
                    </Field>

                    <Field :label="__('Help Text')" :instructions="__('Additional field instructions like this.')">
                        <Textarea v-model="page.instructions" :rows="2" resize="vertical" />
                    </Field>
                    <Button
                        size="sm"
                        icon="trash"
                        :text="__('Delete Page')"
                        @click="confirmDelete"
                    />
                </div>
            </TabContent>

        </Tabs>

        <ConfirmationModal
            v-model:open="confirmingDelete"
            :title="__('Delete Page')"
            :body-text="__('Are you sure you want to delete this page? All sections and fields in this page will also be deleted.')"
            :button-text="__('Delete')"
            danger
            @confirm="handleDeletePage"
        />
    </div>
</template>
