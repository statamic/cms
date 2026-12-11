<script setup>
import { computed, useTemplateRef, watch, ref, inject } from 'vue';
import clone from '@/util/clone.js';
import { injectContainerContext } from './Container.vue';
import { injectFieldsContext } from './FieldsProvider.vue';
import { useUiDirection } from '@/composables/ui-direction';
import {
    Avatar,
    Field,
    Icon,
    Label,
} from '@ui';
import FieldActions from '@/components/field-actions/FieldActions.vue';
import ShowField from '@/components/field-conditions/ShowField.js';
import WorkflowFieldControls from '@/components/workflow/WorkflowFieldControls.vue';
import { workflow, recordSuggestion, suggesting as workflowSuggesting } from '@/components/workflow/use-workflow.js';

const props = defineProps({
    config: {
        type: Object,
        required: true,
    },
    fieldPathPrefix: {
        type: String,
    },
    metaPathPrefix: {
        type: String,
    },
});

const {
    values: containerValues,
    extraValues: containerExtraValues,
    visibleValues: containerVisibleValues,
    revealerValues,
    meta: containerMeta,
    syncField,
    desyncField,
    isTrackingOriginValues,
    originValues: containerOriginValues,
    asConfig: containerAsConfig,
    errors: containerErrors,
    readOnly: containerReadOnly,
    setFieldPreviewValue,
    localizedFields,
    setFieldValue,
    setFieldMeta,
    hiddenFields,
    setHiddenField,
    fieldLocks,
    focusField,
    blurField,
    container,
    name: containerName,
    reference: containerReference,
    direction: contentDirection,
} = injectContainerContext();
const {
    fieldPathPrefix: injectedFieldPathPrefix,
    metaPathPrefix: injectedMetaPathPrefix,
    readOnly: fieldsProviderReadOnly,
    asConfig: fieldsAsConfig,
} = injectFieldsContext();

const { direction } = useUiDirection();
const isFormSubmission = inject('isFormSubmission', false);

const asConfig = computed(() => fieldsAsConfig.value ?? containerAsConfig.value ?? false);
const fieldPathPrefix = computed(() => props.fieldPathPrefix || injectedFieldPathPrefix.value);
const metaPathPrefix = computed(() => props.metaPathPrefix || injectedMetaPathPrefix.value);
const handle = props.config.handle;

const fieldtypeComponent = computed(() => {
    return `${props.config.component || props.config.type}-fieldtype`;
});

const fieldtypeComponentExists = computed(() => {
    return Statamic.$app.component(fieldtypeComponent.value) !== undefined;
});

const fullPath = computed(() => [fieldPathPrefix.value, handle].filter(Boolean).join('.'));
const metaFullPath = computed(() => [metaPathPrefix.value, handle].filter(Boolean).join('.'));
const value = computed(() => data_get(containerValues.value, fullPath.value));
const meta = computed(() => {
    const key = [metaPathPrefix.value, handle].filter(Boolean).join('.');
    return data_get(containerMeta.value, key);
});

const errors = ref();
watch(
    () => containerErrors.value,
    (newErrors) => errors.value = newErrors[fullPath.value] || [],
    { immediate: true },
);

// Include the container name so stacked containers (e.g. nested field settings) don't share ids.
const fieldId = computed(() => `field_${containerName.value}_${fullPath.value.replaceAll('.', '_')}`);
const namePrefix = '';
const isRequired = computed(() => props.config.required);
const fieldtype = useTemplateRef('fieldtype');

const fieldActions = computed(() => {
    return fieldtype.value ? fieldtype.value.fieldActions : [];
});

const shouldShowFieldActions = computed(() => {
    return props.config.actions && fieldActions.value?.length > 0;
});

function valueUpdated(value) {
    const existingValue = data_get(containerValues.value, fullPath.value);
    if (value === existingValue) return;
    // Prototype: a writer's change is a suggestion, kept for the whole top-level field (so a change inside a Bard set counts too)
    const suggesting = inWorkflow.value && workflowSuggesting();
    const rootBefore = suggesting ? clone(data_get(containerValues.value, rootFieldPath.value)) : null;
    setFieldValue(fullPath.value, value);
    desync();
    if (suggesting) {
        recordSuggestion(containerReference.value, rootFieldPath.value, rootBefore, clone(data_get(containerValues.value, rootFieldPath.value)));
        forgetDirty();
    }
}

// Prototype: whether this field takes part in the entry's review workflow (suggestions and comments), on the top-level fields of the
// entry form that has it switched on
const inWorkflow = computed(
    () => !!workflow.activeReference && containerReference?.value === workflow.activeReference && !fieldPathPrefix.value && !asConfig.value,
);

// Prototype: suggestions save themselves (see use-workflow.js), so the form isn't left with unsaved changes. After the container's own
// watcher has marked it dirty.
function forgetDirty() {
    setTimeout(() => Statamic.$dirty.remove(containerName.value));
}

// Prototype: Reject or Undo puts back what the field held before the suggestion
function workflowSetValue(value) {
    setFieldValue(fullPath.value, value);
    forgetDirty();
}

function metaUpdated(value) {
    setFieldMeta(metaFullPath.value, value);
}

function replicatorPreviewUpdated(value) {
    setFieldPreviewValue(fullPath.value, value);
}

watch(
    () => fullPath.value,
    () => setFieldPreviewValue(fullPath.value, fieldtype.value?.replicatorPreview),
    { immediate: true }
);

function focused() {
    if (fieldPathPrefix.value) return;
    focusField(handle);
}

function blurred(event) {
    if (fieldPathPrefix.value) return;
    if (event?.currentTarget?.contains(event.relatedTarget)) return;
    blurField(handle);
}

const values = computed(() => {
    return fieldPathPrefix.value ? data_get(containerValues.value, fieldPathPrefix.value) : containerValues.value;
});

const visibleValues = computed(() => {
    return fieldPathPrefix.value ? data_get(containerVisibleValues.value, fieldPathPrefix.value) : containerVisibleValues.value;
});

const extraValues = computed(() => {
    return fieldPathPrefix.value ? data_get(containerExtraValues.value, fieldPathPrefix.value) : containerExtraValues.value;
});

const shouldShowField = computed(() => {
    return new ShowField(
        values.value,
        extraValues.value,
        containerVisibleValues.value,
        revealerValues.value,
        hiddenFields.value,
        setHiddenField,
        { container },
    ).showField(props.config, fullPath.value);
});

// Only applies when hidden by conditions; blueprint "hidden" visibility still removes the field from layout.
const reserveSpaceWhenHiddenEnabled = computed(
    () => props.config.reserve_space_when_hidden === true && props.config.visibility !== 'hidden',
);

const shouldHideFieldVisually = computed(
    () => reserveSpaceWhenHiddenEnabled.value && !shouldShowField.value,
);

// Hidden fieldtypes are mounted like any other field so they take part in field
// conditions, but they only become visible on a form submission.
const isHiddenFieldtype = computed(() => props.config.type === 'hidden' && !isFormSubmission);

const shouldRenderField = computed(
    () => !isHiddenFieldtype.value && (shouldShowField.value || reserveSpaceWhenHiddenEnabled.value),
);

const shouldShowLabelText = computed(() => !props.config.hide_display);

// Whether the label renders anything visible. When it doesn't, we avoid rendering
// the field header entirely (so it doesn't reserve space) and instead attach a
// screen-reader-only label to the control below.
const shouldShowLabel = computed(
    () =>
        shouldShowLabelText.value || // Need to see the text
        isRequired.value || // Need to see the required asterisk
        isLocked.value || // Need to see the avatar
        isSyncable.value, // Need to see the icon
);

const shouldShowFieldPreviews = computed(() => {
    if (isHiddenFieldtype.value) return false;

    if (! props.config.replicator_preview) return false;

    return inject('showReplicatorFieldPreviews', false);
});

const isLocalizable = computed(() => props.config.localizable);

const isReadOnly = computed(() => {
    if (containerReadOnly.value) return true;
    if (fieldsProviderReadOnly.value) return true;

    if (isTrackingOriginValues.value && isSyncable.value && !isLocalizable.value) return true;

    return (
        isLocked.value ||
        props.config.visibility === 'read_only' ||
        props.config.visibility === 'computed' ||
        props.config.read_only === true ||
        false
    );
});

const lockedBy = computed(() => fieldLocks.value[handle] ?? null);
const isLocked = computed(() => lockedBy.value !== null && lockedBy.value.id !== Statamic.user.id);

// Only mark fields configured as read only. Fields that are read only for other
// reasons (permissions, locks, synced with their origin) keep the plain read only style.
const shouldMarkReadOnly = computed(() => {
    if (isLocked.value) return false;

    return (
        props.config.visibility === 'read_only' ||
        props.config.visibility === 'computed' ||
        props.config.read_only === true
    );
});

const isSyncable = computed(() => {
    // Only top-level fields can be synced.
    if (isNested.value) return false;

    // If origin values have been provided but the field is missing, there's nothing to sync.
    return isTrackingOriginValues.value && containerOriginValues.value.hasOwnProperty(fullPath.value)
});

const isSynced = computed(() => isSyncable.value && !localizedFields.value.includes(fullPath.value));
const isNested = computed(() => fullPath.value.includes('.'));
const rootFieldPath = computed(() => isNested.value ? fullPath.value.split('.')[0] : fullPath.value);

function sync() {
    syncField(rootFieldPath.value);
}

function desync() {
    desyncField(rootFieldPath.value);
}

const fieldtypeComponentProps = computed(() => ({
    id: fieldId.value,
    config: props.config,
    value: value.value,
    meta: meta.value,
    handle: handle,
    namePrefix: namePrefix,
    fieldPathPrefix: fieldPathPrefix.value,
    metaPathPrefix: metaPathPrefix.value,
    readOnly: isReadOnly.value,
    showFieldPreviews: shouldShowFieldPreviews.value,
}));

const fieldtypeComponentEvents = computed(() => ({
    'update:value': valueUpdated,
    'update:meta': metaUpdated,
    focus: focused,
    blur: blurred,
    replicatorPreviewUpdated: replicatorPreviewUpdated
}));
</script>

<template>
    <slot
        :fieldtypeComponent="fieldtypeComponent"
        :fieldtypeComponentProps="fieldtypeComponentProps"
        :fieldtypeComponentEvents="fieldtypeComponentEvents"
        :shouldShowField="shouldShowField"
    >
        <Field
            v-show="shouldRenderField"
            :class="[`${config.type}-fieldtype`, { 'opacity-0 pointer-events-none': shouldHideFieldVisually, 'publish-field-hidden': !shouldRenderField }]"
            :inert="shouldHideFieldVisually"
            :id="fieldId"
            :dir="direction"
            :instructions="config.instructions"
            :instructions-below="config.instructions_position === 'below'"
            :required="isRequired"
            :errors="errors"
            :read-only="shouldMarkReadOnly"
            :inline="asConfig"
            :full-width-setting="config.full_width_setting"
            v-bind="$attrs"
        >
            <template #label v-if="shouldShowLabel">
                <Label :for="fieldId" :required="isRequired" class="relative">
                    <Transition name="lock-avatar-pop" mode="out-in">
                        <Avatar
                            v-if="isLocked"
                            :key="`lock-avatar-${handle}-${lockedBy?.id}`"
                            :user="lockedBy"
                            class="inline-flex mx-1 -start-8 -top-0.5 absolute rounded-full size-6 text-3xs"
                            v-tooltip="lockedBy.name"
                        />
                    </Transition>
                    <template v-if="shouldShowLabelText">
                        <span v-tooltip="{ content: config.handle, copyable: true }" :class="{ 'text-gray-500 dark:text-gray-400': shouldMarkReadOnly }">
                            {{ __(config.display) }}
                        </span>
                    </template>
                    <template v-else-if="config.hide_display">
                        <span class="sr-only">{{ __(config.display) }}</span>
                    </template>
                    <ui-button size="sm" class="[&_svg]:translate-y-0.5" inset icon="synced" variant="ghost" v-tooltip="__('messages.field_synced_with_origin')" v-if="!isReadOnly && isSyncable" v-show="isSynced" @click="desync" />
                    <ui-button size="sm" class="[&_svg]:translate-y-0.5" inset icon="unsynced" variant="ghost" v-tooltip="__('messages.field_desynced_from_origin')" v-if="!isReadOnly && isSyncable" v-show="!isSynced" @click="sync" />
                    <!-- Prototype: a suggestion's badge, and the comment button, in the review workflow -->
                    <WorkflowFieldControls
                        v-if="inWorkflow"
                        part="label"
                        :reference="containerReference"
                        :path="fullPath"
                        :label="__(config.display)"
                        :field-id="fieldId"
                        @set-value="workflowSetValue"
                    />
                    <span v-if="shouldMarkReadOnly" class="ms-2 text-2xs font-normal text-gray-500 dark:text-gray-400">
                        <Icon name="padlock-locked" class="inline size-3! -mt-0.5 me-0.5 align-middle" />
                        {{ __('Read Only') }}
                    </span>
                </Label>
            </template>
            <template #actions v-if="shouldShowFieldActions || inWorkflow">
                <!-- Grouped, as the label row spreads its items out: the field's own actions, then (prototype) its comment control at the end -->
                <div class="flex items-center gap-1">
                    <FieldActions v-if="shouldShowFieldActions" :actions="fieldActions" />
                    <WorkflowFieldControls v-if="inWorkflow" part="actions" :reference="containerReference" :path="fullPath" :label="__(config.display)" :field-id="fieldId" />
                </div>
            </template>
            <label v-if="!shouldShowLabel && config.hide_display" :for="fieldId" class="sr-only">{{ __(config.display) }}</label>
            <div class="text-xs text-red-600" v-if="!fieldtypeComponentExists && fieldtypeComponent !== 'spacer-fieldtype'">
                Component <code v-text="fieldtypeComponent"></code> does not exist.
            </div>
            <!-- Prototype: in the review workflow, the field's box marks where selected text can be commented on -->
            <div
                v-if="fieldtypeComponentExists"
                @focusin="focused"
                @focusout="blurred"
                :class="{ 'pointer-events-none select-none': isLocked, relative: inWorkflow }"
                :data-workflow-field="inWorkflow ? fullPath : null"
                :data-workflow-label="inWorkflow ? __(config.display) : null"
            >
                <!-- Prototype: the comment badge on the field's edge, once it has comments, so Tab reaches it before the field -->
                <WorkflowFieldControls v-if="inWorkflow" part="tab" :reference="containerReference" :path="fullPath" :label="__(config.display)" :field-id="fieldId" />
                <Component
                    ref="fieldtype"
                    :is="fieldtypeComponent"
                    v-bind="fieldtypeComponentProps"
                    v-on="fieldtypeComponentEvents"
                />
                <!-- Prototype: a suggestion's changes, laid over the field's text while its badge has them open -->
                <WorkflowFieldControls v-if="inWorkflow" part="field" :reference="containerReference" :path="fullPath" />
                <!-- Prototype: a Comment button by selected text, straight after the field so Tab reaches it next -->
                <WorkflowFieldControls v-if="inWorkflow" part="selection" :reference="containerReference" :path="fullPath" :label="__(config.display)" />
            </div>
            <!-- Prototype: what the suggestion changed, and (with comments under each field) its threads -->
            <WorkflowFieldControls v-if="inWorkflow" part="below" :reference="containerReference" :path="fullPath" :label="__(config.display)" />
        </Field>
    </slot>
</template>

<style scoped>
.lock-avatar-pop-enter-active,
.lock-avatar-pop-leave-active {
    transition: opacity 120ms ease, transform 120ms ease;
}

.lock-avatar-pop-enter-from,
.lock-avatar-pop-leave-to {
    opacity: 0;
    transform: translateX(-5px) scale(0.85);
}
</style>
