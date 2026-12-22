<script setup lang="ts">
import { Combobox, Field, Icon, Input, Radio, RadioGroup } from '@ui';
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { injectBuilderContext } from '@/pages/forms/Builder.vue';
import { watchEdits } from '@/composables/forms/watch-edits';
import { __ } from '@/bootstrap/globals';

const { dirty, inspecting: fieldsetImport } = injectBuilderContext();

const fieldsets = Object.values(usePage().props.fieldsets);

const fieldsetSuggestions = computed(() =>
    fieldsets.map((fieldset) => ({
        value: fieldset.handle,
        label: __(fieldset.title),
    })));

const selectedFieldset = computed(() => fieldsets.find((fieldset) => fieldset.handle === fieldsetImport.value.fieldset));
const selectedFieldsetHasSections = computed(() => selectedFieldset.value?.has_sections === true);

watchEdits(fieldsetImport, () => fieldsetImport.value.fieldset, () => {
    dirty();

    if (!selectedFieldsetHasSections.value) {
        delete fieldsetImport.value.section_behavior;
    }
});

watchEdits(fieldsetImport, () => fieldsetImport.value.prefix, dirty);
watchEdits(fieldsetImport, () => fieldsetImport.value.section_behavior, dirty);
</script>

<template>
    <div class="@container relative pt-6 pb-40 max-[1000px]:pb-12 px-2.5 pe-4.5">
        <div class="space-y-6 pt-8">
            <div>
                <div class="mb-1.5 flex min-w-0 items-center gap-1.5 text-[13px] text-gray-600 dark:text-gray-400">
                    <Icon name="link" class="size-[13px] shrink-0" aria-hidden="true" />
                    <span class="truncate">{{ __('Linked Fieldset') }}</span>
                </div>
                <a :href="`#import-${fieldsetImport._id}`" class="flex w-fit max-w-full items-center gap-1.5 text-xl font-medium antialiased">
                    {{ selectedFieldset ? __(selectedFieldset.title) : __('Fieldset') }}
                    <div class="grid *:[grid-area:1/1]">
                        <Icon name="arrow-up" data-field-direction-up aria-hidden="true" />
                        <Icon name="arrow-down" data-field-direction-down aria-hidden="true" />
                    </div>
                </a>
            </div>

            <Field :label="__('Fieldset')">
                <Combobox
                    :placeholder="__('Fieldsets')"
                    :options="fieldsetSuggestions"
                    searchable
                    :model-value="fieldsetImport.fieldset"
                    @update:modelValue="fieldsetImport.fieldset = $event"
                />
            </Field>

            <Field
                :label="__('Prefix')"
                :instructions="__('messages.fieldset_import_prefix_instructions')"
            >
                <Input v-model="fieldsetImport.prefix" :placeholder="__('e.g. hero_')" />
            </Field>

            <Field
                v-if="selectedFieldsetHasSections"
                :label="__('Section Behavior')"
                :instructions="__('messages.fieldset_import_section_behavior_instructions')"
            >
                <RadioGroup v-model="fieldsetImport.section_behavior">
                    <Radio :label="__('Preserve')" :description="__('Keep imported sections as-is.')" value="preserve" />
                    <Radio :label="__('Flatten')" :description="__('Merge all fields into this section.')" value="flatten" />
                </RadioGroup>
            </Field>
        </div>
    </div>
</template>
