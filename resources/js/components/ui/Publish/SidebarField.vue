<script setup>
import { computed } from 'vue';
import { injectContainerContext } from './Container.vue';
import FieldsProvider from './FieldsProvider.vue';
import PublishField from './Field.vue';
import { Button, Field } from '@ui';

const props = defineProps({
    /** The blueprint config of a slug or date field. */
    field: { type: Object, required: true },
});

const { errors } = injectContainerContext();

const isSlug = computed(() => props.field.type === 'slug');

// A date with a time asks for 17.25rem but fits in 14.5rem, so it shrinks alongside the slug, giving up its spare room first.
// A date without a time never shrinks, since its box would scroll rather than hold its width.
const dateClasses = 'shrink-0 has-[[data-date-picker-fits-width]]:shrink has-[[data-date-picker-fits-width]]:min-w-[14.5rem]';
</script>

<template>
    <FieldsProvider :fields="[field]">
        <PublishField :config="field" v-slot="{ fieldtypeComponent, fieldtypeComponentProps, fieldtypeComponentEvents, shouldShowField, canSync, isSynced, sync, desync }">
            <!-- Hidden rather than removed, so a slug keeps following the title while its conditions hide it. -->
            <div
                v-show="shouldShowField"
                class="min-w-0"
                :class="isSlug ? 'flex-1 basis-48' : dateClasses"
                :data-publish-sidebar-field="field.handle"
            >
                <Field :id="fieldtypeComponentProps.id" :errors="errors[field.handle]" :instructions="field.instructions" instructions-below>
                    <label :for="fieldtypeComponentProps.id" class="sr-only">{{ __(field.display) }}</label>
                    <div class="flex min-w-0 items-center gap-0.5">
                        <Component
                            :is="fieldtypeComponent"
                            class="min-w-0 flex-1"
                            v-bind="fieldtypeComponentProps"
                            v-on="fieldtypeComponentEvents"
                            :show-icon="isSlug || undefined"
                        />
                        <Button
                            v-if="canSync"
                            size="sm"
                            variant="ghost"
                            :icon="isSynced ? 'synced' : 'unsynced'"
                            :aria-label="isSynced ? __('messages.field_synced_with_origin') : __('messages.field_desynced_from_origin')"
                            v-tooltip="isSynced ? __('messages.field_synced_with_origin') : __('messages.field_desynced_from_origin')"
                            @click="isSynced ? desync() : sync()"
                        />
                    </div>
                </Field>
            </div>
        </PublishField>
    </FieldsProvider>
</template>
