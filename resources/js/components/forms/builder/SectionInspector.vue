<script setup lang="ts">
import { Field, Icon, Input } from '@ui';
import { injectBuilderContext } from '@/pages/forms/Builder.vue';
import { watchEdits } from '@/composables/forms/watch-edits';

const { dirty, inspecting: section } = injectBuilderContext();

watchEdits(section, () => section.value.display, dirty);
</script>

<template>
    <div class="@container relative pt-6 pb-40 max-[1000px]:pb-12 px-2.5 pe-4.5">
        <div class="group/logic-tab space-y-6 pt-8">
            <div>
                <div class="mb-1.5 flex min-w-0 items-center gap-1.5 text-[13px] text-gray-600 dark:text-gray-400">
                    <Icon name="page" class="size-[13px] shrink-0" aria-hidden="true" />
                    <span class="truncate">{{ __('Section') }}</span>
                </div>
                <a :href="`#section-${section._id}`" class="flex w-fit max-w-full items-center gap-1.5 text-xl font-medium antialiased">
                    {{ __(section.display) || __('Section') }}
                    <div class="grid *:[grid-area:1/1]">
                        <Icon name="arrow-up" data-field-direction-up aria-hidden="true" />
                        <Icon name="arrow-down" data-field-direction-down aria-hidden="true" />
                    </div>
                </a>
            </div>

            <Field :label="__('Label')">
                <Input v-model="section.display" :placeholder="__('Section')" focus />
            </Field>
        </div>
    </div>
</template>
