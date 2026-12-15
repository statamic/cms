<template>
    <div>
        <Header>
            <template #title>
                <StatusIndicator v-if="!isCreating" :status="activeLocalization.status" />
                {{ formattedTitle }}
            </template>

            <ItemActions
                ref="actions"
                v-if="!isCreating && hasItemActions"
                :item="values.id"
                :url="itemActionUrl"
                :actions="itemActions"
                :is-dirty="isDirty"
                @started="actionStarted"
                @completed="actionCompleted"
                v-slot="{ actions: itemActions }"
            >
                <Dropdown v-if="canEditBlueprint || hasItemActions">
                    <template #trigger>
                        <Button icon="dots" variant="ghost" :aria-label="__('Open dropdown menu')" />
                    </template>
                    <DropdownMenu>
                        <DropdownItem :text="__('Edit Blueprint')" icon="blueprint-edit" v-if="canEditBlueprint" :href="actions.editBlueprint" />
                        <DropdownSeparator v-if="canEditBlueprint && itemActions.length" />
                        <DropdownItem
                            v-for="action in itemActions"
                            :key="action.handle"
                            :text="__(action.title)"
                            :icon="action.icon"
                            :variant="action.dangerous ? 'destructive' : 'default'"
                            @click="action.run"
                        />
                    </DropdownMenu>
                </Dropdown>
            </ItemActions>

            <ui-badge icon="padlock-locked" :text="__('Read Only')" v-if="readOnly" />

            <div class="flex items-center gap-2 sm:gap-3">
                <save-button-options
                    v-if="!readOnly && !(workflowOn && workflow.role === 'writer')"
                    :show-options="!revisionsEnabled && !isInline"
                    :preferences-prefix="preferencesPrefix"
                >
                    <Button
                        :disabled="!canSave"
                        :variant="!revisionsEnabled ? 'primary' : 'default'"
                        @click.prevent="save"
                        :text="saveText"
                        v-tooltip="saveAndCloseTooltip"
                    />
                </save-button-options>

                <!-- Prototype: the content workflow's buttons, in place of Publish (see components/workflow) -->
                <template v-if="workflowOn">
                    <!-- Who reviews it is in the sidebar's Reviewers panel -->
                    <Button
                        v-if="workflow.role === 'writer'"
                        variant="primary"
                        :icon="review?.state === 'in_review' ? 'time-clock' : null"
                        :text="review?.state === 'in_review' ? __('In review') : __('Submit for review')"
                        :disabled="review?.state === 'in_review' || !suggestionCount"
                        v-tooltip="!suggestionCount && review?.state !== 'in_review' ? __('Make a change to suggest it') : null"
                        @click="workflowModal = 'submit'"
                    />
                    <template v-else-if="review?.state === 'in_review'">
                        <Button :text="__('Send back')" @click="workflowModal = 'send-back'" />
                        <Button
                            variant="primary"
                            :text="__('Approve & Publish')"
                            :disabled="!canSave"
                            v-tooltip="suggestionCount ? __('Accepts the :count suggestions left, then publishes', { count: suggestionCount }) : null"
                            @click="approveAndPublish"
                        />
                    </template>
                </template>

                <save-button-options
                    v-if="revisionsEnabled && !isCreating && !(workflowOn && (workflow.role === 'writer' || review?.state === 'in_review'))"
                    :show-options="!isInline"
                    :preferences-prefix="preferencesPrefix"
                >
                    <Button
                        variant="primary"
                        :disabled="!canPublish"
                        @click="confirmingPublish = true"
                        :text="publishButtonText"
                    />
                </save-button-options>
            </div>

            <slot name="action-buttons-right" />
        </Header>

        <PublishContainer
            v-if="fieldset"
            ref="container"
            :name="publishContainer"
            :reference="reference"
            :blueprint="fieldset"
            v-model="values"
            :extra-values="extraValues"
            v-model:meta="meta"
            :origin-values="originValues"
            :origin-meta="originMeta"
            :errors="errors"
            :site="site"
            :read-only="readOnly"
            v-model:modified-fields="localizedFields"
            :track-dirty-state="trackDirtyState"
            :sync-field-confirmation-text="syncFieldConfirmationText"
            :remember-tab="!isInline"
            :provide="{ isWorkingCopy, revisionsEnabled }"
        >
            <LivePreview
                :enabled="isPreviewing"
                :url="livePreviewUrl"
                :targets="previewTargets"
                @opened="openLivePreview"
                @closed="closeLivePreview"
            >
                <PublishComponents />

                <PublishTabs>
                    <template #actions>
                        <!-- Prototype: marks the sidebar, so a field's comments card can line up over it (see WorkflowSidebarComments) -->
                        <div class="space-y-6" :data-workflow-sidebar="workflowOn ? '' : null">
                            <!-- Prototype: the review workflow's suggestions and comments, at the top of the sidebar -->
                            <template v-if="workflowOn">
                                <!-- Prototype: one field's comments, opened from its comment control, in a card beside the field -->
                                <WorkflowSidebarComments :reference="initialReference" :labels="fieldLabels" />
                                <Panel v-if="workflowConfig?.reviewers?.length">
                                    <PanelHeader>
                                        <Heading :text="sentTo ? __('With') : __('Reviewers')" />
                                    </PanelHeader>
                                    <Card>
                                        <WorkflowReviewers :reviewers="workflowConfig.reviewers" :sent-to="sentTo" />
                                    </Card>
                                </Panel>
                                <Panel v-if="suggestionCount">
                                    <PanelHeader>
                                        <!-- The count in a small pill, like the Assets field's -->
                                        <Heading>{{ __('Suggestions') }}<ui-badge size="sm" pill class="shrink-0 tabular-nums px-1.5!" :text="String(suggestionCount)" /></Heading>
                                    </PanelHeader>
                                    <Card>
                                        <WorkflowSuggestions :reference="initialReference" :labels="fieldLabels" @set-value="setWorkflowValue" @go-to-field="goToField" />
                                    </Card>
                                </Panel>
                                <!-- A field's threads sit under the field, so only the entry's own are here -->
                                <Panel>
                                    <PanelHeader>
                                        <!-- The entry's own open threads, counted on their own as that's all the panel lists, in a pill like Suggestions' -->
                                        <Heading>{{ __('Discussion') }}<ui-badge v-if="entryThreadCount" size="sm" pill class="shrink-0 tabular-nums px-1.5!" :text="String(entryThreadCount)" /></Heading>
                                    </PanelHeader>
                                    <Card>
                                        <WorkflowComments :reference="initialReference" :path="null" />
                                    </Card>
                                </Panel>
                            </template>

                            <!-- Live Preview / Visit URL Buttons -->
                            <div class="flex flex-wrap gap-3 lg:gap-4" v-if="showLivePreviewButton || showVisitUrlButton">
                                <Button
                                    :text="__('Live Preview')"
                                    class="flex-1"
                                    icon="live-preview"
                                    @click="openLivePreview"
                                    v-if="showLivePreviewButton"
                                />
                                <Button
                                    :href="permalink"
                                    :text="__('Visit URL')"
                                    class="flex-1"
                                    icon="external-link"
                                    target="_blank"
                                    v-if="showVisitUrlButton"
                                />
                            </div>

                            <!-- Published Switch -->
                            <Panel class="flex justify-between px-5! py-3! dark:bg-gray-800!" v-if="!revisionsEnabled">
                                <Heading :text="__('Published')" />
                                <Switch
                                    :label="__('Published')"
                                    :model-value="published"
                                    :disabled="!canManagePublishState"
                                    @update:model-value="setFieldValue('published', $event)"
                                />
                            </Panel>

                            <!-- Revisions -->
                            <Panel v-if="revisionsEnabled && !isCreating">
                                <PanelHeader class="flex items-center justify-between">
                                    <Heading :text="__('Revisions')" />
                                    <Button
                                        @click="showRevisionHistory = true"
                                        icon="history"
                                        :text="__('View History')"
                                        size="xs"
                                    />
                                </PanelHeader>
                                <Card class="space-y-2">
                                    <Subheading v-if="published" class="flex items-center gap-2">
                                        <Icon name="checkmark" class="text-green-600" />
                                        {{ __('Entry has a published version') }}
                                    </Subheading>
                                    <Subheading v-else class="flex items-center gap-2 text-yellow-700 dark:text-yellow-500">
                                        <Icon name="warning-diamond" />
                                        {{ __('Entry has not been published') }}
                                    </Subheading>
                                    <Subheading v-if="isWorkingCopy" class="flex items-center gap-2 text-yellow-700 dark:text-yellow-500">
                                        <Icon name="warning-diamond" />
                                        {{ __('This is the working copy') }}
                                    </Subheading>
                                    <Subheading v-if="!isWorkingCopy && published" class="flex items-center gap-2">
                                        <Icon name="checkmark" class="text-green-600" />
                                        {{ __('This is the published version') }}
                                    </Subheading>
                                    <Subheading v-if="isDirty" class="flex items-center gap-2 text-yellow-700 dark:text-yellow-500">
                                        <Icon name="warning-diamond" />
                                        {{ __('Unsaved Changes') }}
                                    </Subheading>
                                    <!-- Prototype: where the working copy is in the review workflow -->
                                    <template v-if="workflowOn && review">
                                        <Subheading v-if="review.state === 'in_review'" class="flex items-center gap-2 text-blue-700 dark:text-blue-400">
                                            <Icon name="time-clock" />
                                            {{ workflow.role === 'writer' ? __('Waiting for :name to review', { name: review.to || reviewersText }) : __('Waiting for your review') }}
                                        </Subheading>
                                        <div v-else class="space-y-1">
                                            <Subheading class="flex items-center gap-2 text-yellow-700 dark:text-yellow-500">
                                                <Icon name="mail-chat-bubble-text" />
                                                {{ __(':name sent it back', { name: review.by }) }}
                                            </Subheading>
                                            <p v-if="review.note" class="ps-6 text-sm text-gray-700 dark:text-gray-300">“{{ review.note }}”</p>
                                        </div>
                                    </template>
                                </Card>
                            </Panel>

                            <!-- Prototype: what's happened to it in review -->
                            <Panel v-if="workflowOn">
                                <PanelHeader>
                                    <Heading :text="__('Activity')" />
                                </PanelHeader>
                                <Card>
                                    <WorkflowActivity :reference="initialReference" :labels="fieldLabels" />
                                </Card>
                            </Panel>

                            <LocalizationsCard
                                v-if="showLocalizationSelector"
                                :localizations
                                :localizing="localizing !== null"
                                @selected="localizationSelected"
                            />
                        </div>
                    </template>
                </PublishTabs>
                <template #buttons>
                    <Button
                        v-if="!readOnly"
                        size="sm"
                        :variant="revisionsEnabled ? 'default' : 'primary'"
                        :disabled="!canSave"
                        @click.prevent="save"
                        :text="saveText"
                    ></Button>

                    <Button
                        v-if="revisionsEnabled"
                        size="sm"
                        variant="primary"
                        :disabled="!canPublish"
                        @click="confirmingPublish = true"
                        :text="publishButtonText"
                    />
                </template>
            </LivePreview>
        </PublishContainer>

        <Stack
	        ref="revisionHistoryStack"
	        size="narrow"
	        :title="__('Revision History')"
	        v-model:open="showRevisionHistory"
        >
            <revision-history
                :index-url="actions.revisions"
                :restore-url="actions.restore"
                :reference="initialReference"
                :can-restore-revisions="!readOnly"
                @closed="$refs.revisionHistoryStack.close()"
            />
        </Stack>

        <publish-actions
            v-if="confirmingPublish"
            :actions="actions"
            :published="published"
            :collection="collectionHandle"
            :reference="initialReference"
            :publish-container="publishContainer"
            :can-manage-publish-state="canManagePublishState"
            @closed="confirmingPublish = false"
            @saving="saving = true"
            @saved="publishActionCompleted"
            @failed="publishActionFailed"
        />

        <!-- Prototype: a note with the review, from the writer when submitting, or the approver when sending it back -->
        <confirmation-modal
            :open="workflowModal !== null"
            :title="workflowModal === 'submit' ? __('Submit for review') : __('Send back')"
            :button-text="workflowModal === 'submit' ? __('Submit') : __('Send back')"
            :disabled="workflowModal === 'send-back' && !workflowNote.trim()"
            @confirm="finishWorkflowModal"
            @cancel="workflowModal = null"
        >
            <div class="space-y-5">
                <!-- Who it's sent to: any of the collection's reviewers, or one of them -->
                <ui-field v-if="workflowModal === 'submit'" :label="__('Send to')">
                    <Select class="w-full" v-model="workflowSendTo" :options="sendToOptions" />
                </ui-field>
                <ui-field
                    :label="workflowModal === 'submit' ? __('Note') : __('What needs changing?')"
                    :instructions="workflowModal === 'submit' ? __('Optional') : null"
                >
                    <Textarea v-model="workflowNote" :rows="3" />
                </ui-field>
            </div>
        </confirmation-modal>

        <confirmation-modal
            :open="selectingOrigin"
            :title="__('Create Localization')"
            :buttonText="__('Create')"
            @cancel="cancelLocalization()"
            @confirm="createLocalization(localizing)"
        >
            <div class="publish-fields">
                <ui-field class="form-group field-w-100" :label="__('Origin')" :instructions="__('messages.entry_origin_instructions')">
                    <Select class="w-full" v-model="selectedOrigin" :options="originOptions" placeholder="" />
                </ui-field>
            </div>
        </confirmation-modal>

        <confirmation-modal
            :open="pendingLocalization"
            :title="__('Unsaved Changes')"
            :body-text="__('Are you sure? Unsaved changes will be lost.')"
            :button-text="__('Continue')"
            :danger="true"
            @confirm="confirmSwitchLocalization"
            @cancel="pendingLocalization = null"
        />
    </div>
</template>

<script>
import ItemActions from '../../components/actions/ItemActions.vue';
import PublishActions from './PublishActions.vue';
import SaveButtonOptions from '../publish/SaveButtonOptions.vue';
import RevisionHistory from '../revision-history/History.vue';
import HasPreferences from '../data-list/HasPreferences';
import HasActions from '../publish/HasActions';
import striptags from 'striptags';
import clone from '@/util/clone.js';
import {
    Button,
    Card,
    CardPanel,
    Dropdown,
    DropdownItem,
    DropdownMenu,
    DropdownSeparator,
    Header,
    Heading,
    Icon,
    Panel,
    PanelHeader,
    StatusIndicator,
    Subheading,
    Switch,
    Select,
    PublishContainer,
    PublishTabs,
    PublishComponents,
    PublishLocalizations as LocalizationsCard,
    LivePreview,
	Stack,
    Textarea,
} from '@ui';
import resetValuesFromResponse from '@/util/resetValuesFromResponse.js';
import resetMetaFromResponse from '@/util/resetMetaFromResponse.js';
import debounce from '@/util/debounce.js';
import shortcutLabel from '@/util/shortcutLabel.js';
import { computed, ref } from 'vue';
import { Pipeline, Request, BeforeSaveHooks, AfterSaveHooks, PipelineStopped } from '@ui/Publish/SavePipeline.js';
import { router } from '@inertiajs/vue3';
// Prototype: the content workflow and its options toggle
import WorkflowComments from '../workflow/WorkflowComments.vue';
import WorkflowSidebarComments from '../workflow/WorkflowSidebarComments.vue';
import WorkflowReviewers from '../workflow/WorkflowReviewers.vue';
import WorkflowSuggestions from '../workflow/WorkflowSuggestions.vue';
import WorkflowActivity from '../workflow/WorkflowActivity.vue';
import {
    workflow,
    people as workflowPeople,
    submitForReview,
    sendBack,
    approve,
    suggestionsFor,
    threadsFor,
    resolveSuggestion,
    allSuggestionsFor,
    forgetAccepted,
    watchSelections,
    stopWatchingSelections,
    paintQuotes,
    focusOn,
} from '../workflow/use-workflow.js';

export default {
    mixins: [HasPreferences, HasActions],

    components: {
        Button,
        Card,
        CardPanel,
        Dropdown,
        DropdownItem,
        DropdownMenu,
        DropdownSeparator,
        Header,
        Heading,
        Icon,
        ItemActions,
        LivePreview,
        LocalizationsCard,
        Panel,
        PanelHeader,
        PublishActions,
        PublishComponents,
        PublishContainer,
        PublishTabs,
        RevisionHistory,
        SaveButtonOptions,
        StatusIndicator,
        Subheading,
        Switch,
        Select,
	    Stack,
        Textarea,
        WorkflowComments,
        WorkflowSidebarComments,
        WorkflowReviewers,
        WorkflowSuggestions,
        WorkflowActivity,
    },

    props: {
        publishContainer: String,
        initialReference: String,
        initialFieldset: Object,
        initialValues: Object,
        initialExtraValues: Object,
        initialMeta: Object,
        initialTitle: String,
        initialLocalizations: Array,
        initialLocalizedFields: Array,
        originBehavior: String,
        initialHasOrigin: Boolean,
        initialOriginValues: Object,
        initialOriginMeta: Object,
        initialSite: String,
        initialIsWorkingCopy: Boolean,
        collectionHandle: String,
        initialActions: Object,
        method: String,
        isCreating: Boolean,
        isInline: Boolean,
        initialReadOnly: Boolean,
        initialPermalink: String,
        revisionsEnabled: Boolean,
        canEditBlueprint: Boolean,
        canManagePublishState: Boolean,
        createAnotherUrl: String,
        initialListingUrl: String,
        previewTargets: Array,
        autosaveInterval: Number,
        parent: String,
        initialTitleFormat: Object,
        // Prototype: the collection's editorial workflow settings: { enabled, reviewers: [{ type: 'role' | 'user', name }] }
        workflowConfig: Object,
    },

    data() {
        return {
            actions: this.initialActions,
            titleFormat: this.initialTitleFormat,
            localizing: false,
            trackDirtyState: true,
            fieldset: this.initialFieldset,
            title: this.initialTitle,
            values: clone(this.initialValues),
            visibleValues: {},
            meta: clone(this.initialMeta),
            extraValues: clone(this.initialExtraValues),
            localizations: clone(this.initialLocalizations),
            localizedFields: this.initialLocalizedFields,
            hasOrigin: this.initialHasOrigin,
            originValues: this.initialOriginValues,
            originMeta: this.initialOriginMeta,
            site: this.initialSite,
            reference: this.initialReference,
            selectingOrigin: false,
            selectedOrigin: null,
            isWorkingCopy: this.initialIsWorkingCopy,
            isPreviewing: false,
            tabsVisible: true,
            state: 'new',
            revisionMessage: null,
            showRevisionHistory: false,
            preferencesPrefix: `collections.${this.collectionHandle}`,

            // Whether it was published the last time it was saved.
            // Successful publish actions (if using revisions) or just saving (if not) will update this.
            // The current published value is inside the "values" object, and also accessible as a computed.
            initialPublished: this.initialValues.published,

            confirmingPublish: false,
            readOnly: this.initialReadOnly,
            permalink: this.initialPermalink,

            saveKeyBinding: null,
            quickSaveKeyBinding: null,
            saveAndCloseKeyBinding: null,
            quickSave: false,
            closeAfterSave: false,
            isAutosave: false,
            autosaveIntervalInstance: null,
            syncFieldConfirmationText: __('messages.sync_entry_field_confirmation_text'),
            pendingLocalization: null,
            // Prototype: which note modal is open ('submit' or 'send-back') and what's typed in it
            workflowModal: null,
            workflowNote: '',
            workflowSendTo: '',
            publishAfterSave: false,
        };
    },

	setup() {
		const savingRef = ref(false);
		const errorsRef = ref({});

		return {
			savingRef: computed(() => savingRef),
			errorsRef: computed(() => errorsRef),
			workflow,
			workflowPeople,
		};
	},

    computed: {
        containerRef() {
            return computed(() => this.$refs.container);
        },

        saving: {
            get() {
                return this.savingRef.value;
            },
            set(value) {
                this.savingRef.value = value;
            },
        },

        errors() {
            return this.errorsRef.value;
        },

        formattedTitle() {
            return striptags(__(this.title));
        },

        somethingIsLoading() {
            return !this.$progress.isComplete();
        },

        canSave() {
            return !this.readOnly && !this.somethingIsLoading;
        },

        saveAndCloseTooltip() {
            if (!this.isInline) return null;

            return __('Save & Close (:shortcut)', { shortcut: shortcutLabel('mod+shift+s') });
        },

        // Prototype: the review workflow is on for collections that have it switched on (in their settings), which needs revisions
        workflowOn() {
            return !!this.workflowConfig?.enabled && this.revisionsEnabled && !this.isCreating;
        },

        // Who it's been sent to, when it went to one person rather than any reviewer
        sentTo() {
            return this.review?.state === 'in_review' ? this.review.to : null;
        },

        // The collection's reviewers, for "Waiting for any Editor or Jason to review"
        reviewersText() {
            const names = (this.workflowConfig?.reviewers ?? []).map((r) => (r.type === 'role' ? __('any :role', { role: r.name }) : r.name));
            if (!names.length) return __('a reviewer');
            return names.length === 1 ? names[0] : `${names.slice(0, -1).join(', ')} ${__('or')} ${names.at(-1)}`;
        },

        sendToOptions() {
            return [
                { label: __('Any reviewer'), value: '' },
                ...(this.workflowConfig?.reviewers ?? []).filter((r) => r.type === 'user').map((r) => ({ label: r.name, value: r.name })),
            ];
        },

        review() {
            return this.workflow.reviews[this.initialReference] ?? null;
        },

        suggestionCount() {
            return Object.keys(suggestionsFor(this.initialReference)).length;
        },

        // Open threads on the whole entry, rather than on a field
        entryThreadCount() {
            return threadsFor(this.initialReference).filter((t) => !t.path && !t.resolved).length;
        },

        // Each top-level field's label, by handle, for naming fields in the suggestions and activity
        fieldLabels() {
            const fields = (this.fieldset?.tabs ?? []).flatMap((tab) => tab.sections.flatMap((section) => section.fields));
            return Object.fromEntries(fields.map((field) => [field.handle, __(field.display || field.handle)]));
        },

        canPublish() {
            if (!this.revisionsEnabled) return false;

            if (this.readOnly || this.isCreating || this.somethingIsLoading || this.isDirty) return false;

            return true;
        },

        published() {
            return this.values.published;
        },

        listingUrl() {
            return `${this.initialListingUrl}?site=${this.site}`;
        },

        livePreviewUrl() {
            return this.localizations.find((l) => l.active).livePreviewUrl;
        },

        showLivePreviewButton() {
            return !this.isPreviewing && !this.readOnly && this.isBase && this.livePreviewUrl;
        },

        showVisitUrlButton() {
            return !!this.permalink;
        },

        showLocalizationSelector() {
            return this.localizations.length > 1;
        },

        isBase() {
            return this.publishContainer === 'base';
        },

        isDirty() {
            return this.$dirty.has(this.publishContainer);
        },

        activeLocalization() {
            return this.localizations.find((l) => l.active);
        },

        saveText() {
            switch (true) {
                case this.revisionsEnabled:
                    return __('Save Changes');
                case this.isUnpublishing:
                    return __('Save & Unpublish');
                case this.isDraft:
                    return __('Save Draft');
                default:
                    return __('Save & Publish');
            }
        },

        publishButtonText() {
            if (this.canManagePublishState) {
                return __('Publish...');
            }

            return __('Create Revision...');
        },

        isUnpublishing() {
            return this.initialPublished && !this.published && !this.isCreating;
        },

        isDraft() {
            return !this.published;
        },

        afterSaveOption() {
            return this.getPreference('after_save') ?? this.$config.get('afterSave');
        },

        originOptions() {
            return this.localizations
                .filter((localization) => localization.exists)
                .map((localization) => ({
                    value: localization.handle,
                    label: localization.name,
                }));
        },

        direction() {
            return this.$config.get('direction', 'ltr');
        },
    },

    watch: {
        saving(saving) {
            this.$progress.loading(`${this.publishContainer}-entry-publish-form`, saving);
        },

        title(title) {
            if (this.isBase) {
                const arrow = this.direction === 'ltr' ? '‹' : '›';
                const parts = document.title.split(arrow);

                document.title = `${title} ${arrow} ${parts[1]?.trim()}`;
            }
        },
    },

    methods: {
        save() {
            if (!this.canSave) {
                this.quickSave = false;
                return;
            }

            new Pipeline()
                .provide({
                    container: this.containerRef,
                    errors: this.errorsRef,
                    saving: this.savingRef,
                })
                .through([
                    new BeforeSaveHooks('entry', {
                        collection: this.collectionHandle,
                        values: this.values,
                    }),
                    new Request(this.actions.save, this.method, {
                        _blueprint: this.fieldset.handle,
                        _localized: this.localizedFields,
                        _parent: this.parent,
                        _auto_slug: this.meta.slug?.auto ?? false,
                    }),
                    new AfterSaveHooks('entry', {
                        collection: this.collectionHandle,
                        reference: this.initialReference,
                    }),
                ])
                .then((response) => {
                    this.title = response.data.data.title;
                    this.isWorkingCopy = true;
                    if (!this.revisionsEnabled) this.permalink = response.data.data.permalink;
                    if (!this.isCreating && !this.isAutosave) this.$toast.success(__('Saved'));

                    // If revisions are enabled, just emit event.
                    if (this.revisionsEnabled) {
                        clearTimeout(this.trackDirtyStateTimeout);
                        this.trackDirtyState = false;
                        this.values = resetValuesFromResponse(response.data.data.values, this.$refs.container);
                        this.extraValues = response.data.data.extraValues;
                        this.trackDirtyStateTimeout = setTimeout(() => (this.trackDirtyState = true), 500);
                        this.emitSaved(response);
                        // Prototype: the accepted suggestions are saved now. Approve & Publish then opens the publish panel.
                        if (this.workflowOn) forgetAccepted(this.initialReference);
                        if (this.publishAfterSave) {
                            this.publishAfterSave = false;
                            this.confirmingPublish = true;
                        }
                        return;
                    }

                    let nextAction = this.quickSave || this.isAutosave ? 'continue_editing' : this.afterSaveOption;

                    // If the user has opted to create another entry, redirect them to create page.
                    if (!this.isInline && nextAction === 'create_another') {
                        this.redirectTo(this.createAnotherUrl);
                    }

                    // If the user has opted to go to listing, redirect them there.
                    else if (!this.isInline && nextAction === 'listing') {
                        this.redirectTo(this.listingUrl);
                    }

                    // Otherwise, leave them on the edit form and emit an event. We need to wait until after
                    // the hooks are resolved because if this form is being shown in a stack, we only
                    // want to close it once everything's done.
                    else {
                        clearTimeout(this.trackDirtyStateTimeout);
                        this.trackDirtyState = false;
                        this.trackDirtyStateTimeout = setTimeout(() => (this.trackDirtyState = true), 500);
                        this.initialPublished = response.data.data.published;
                        this.activeLocalization.published = response.data.data.published;
                        this.activeLocalization.status = response.data.data.status;
                        this.emitSaved(response);
                    }

                    this.quickSave = false;
                    this.isAutosave = false;
                })
                .catch((e) => {
                    this.closeAfterSave = false;
                    this.publishAfterSave = false;

                    if (!(e instanceof PipelineStopped)) {
                        this.$toast.error(__('Something went wrong'));
                        console.error(e);
                    }
                });
        },

        confirmPublish() {
            if (this.canPublish) {
                this.confirmingPublish = true;
            }
        },

        generateTitle() {
            if (!this.titleFormat) return;

            const values = this.titleFormatValues();
            const serialized = JSON.stringify(values);

            if (serialized === this.lastTitleFormatValues) return;
            this.lastTitleFormatValues = serialized;

            this.titleRequest?.abort();
            this.titleRequest = new AbortController();

            this.$axios
                .post(
                    this.titleFormat.url,
                    { blueprint: this.fieldset.handle, values },
                    { signal: this.titleRequest.signal },
                )
                .then(({ data }) => {
                    if (data.title !== this.values.title) this.$refs.container.setFieldValue('title', data.title);
                })
                .catch((e) => {
                    if (e.code !== 'ERR_CANCELED') throw e;
                });
        },

        titleFormatValues() {
            // The server discards these, so sending them would only mean pointless
            // requests whenever the slug gets regenerated from the title.
            const fields = this.titleFormat.fields.filter(
                (field) => field in this.values && !['title', 'slug'].includes(field),
            );

            return Object.fromEntries(fields.map((field) => [field, this.values[field]]));
        },

        localizationSelected(localization) {
            if (!this.canSave) {
                if (localization.exists) this.editLocalization(localization);
                return;
            }

            if (localization.active) return;

            if (this.isDirty) {
                this.pendingLocalization = localization;
                return;
            }

            this.switchToLocalization(localization);
        },

        confirmSwitchLocalization() {
            this.switchToLocalization(this.pendingLocalization);
            this.pendingLocalization = null;
        },

        switchToLocalization(localization) {
            this.$dirty.remove(this.publishContainer);

            this.localizing = localization;

            if (localization.exists) {
                this.editLocalization(localization);
            } else if (this.localizations.length > 2 && this.originBehavior === 'select') {
                this.selectingOrigin = true;
            } else {
                this.createLocalization(localization);
            }
        },

        editLocalization(localization) {
            return this.$axios.get(localization.url).then((response) => {
                clearTimeout(this.trackDirtyStateTimeout);
                this.trackDirtyState = false;

                const data = response.data;
                this.values = data.values;
                this.originValues = data.originValues;
                this.originMeta = data.originMeta;
                this.meta = data.meta;
                this.localizations = data.localizations;
                this.localizedFields = data.localizedFields;
                this.hasOrigin = data.hasOrigin;
                this.publishUrl = data.actions[this.action];
                this.collection = data.collection;
                this.title = data.editing ? data.values.title : this.title;
                this.actions = data.actions;
                this.titleFormat = data.titleFormat;
				this.itemActions = data.itemActions;
                this.fieldset = data.blueprint;
                this.permalink = data.permalink;
                this.site = localization.handle;
                this.reference = data.reference;
                this.localizing = false;
                this.initialPublished = data.values.published;
                this.readOnly = data.readOnly;

                if (this.isBase && localization.url) {
                    window.history.replaceState({}, '', localization.url + window.location.hash);
                }

                this.trackDirtyStateTimeout = setTimeout(() => (this.trackDirtyState = true), 500); // after any fieldtypes do a debounced update
            });
        },

        createLocalization(localization) {
            this.selectingOrigin = false;

            if (this.isCreating) {
                this.$nextTick(() => this.redirectTo(localization.url));
                return;
            }

            const originLocalization = this.localizations.find((e) => e.handle === this.selectedOrigin);
            const url = originLocalization.url + '/localize';
            this.$axios.post(url, { site: localization.handle }).then((response) => {
                this.editLocalization(response.data).then(() => {
                    this.$events.$emit('localization.created', { container: this.$refs.container });

                    if (this.originValues.published) {
                        this.setFieldValue('published', true);
                    }
                });
            });
        },

        cancelLocalization() {
            this.selectingOrigin = false;
            this.localizing = false;
        },

        localizationStatusText(localization) {
            if (!localization.exists) return 'This entry does not exist for this site.';

            return localization.published
                ? 'This entry exists in this site, and is published.'
                : 'This entry exists in this site, but is not published.';
        },

        openLivePreview() {
            this.tabsVisible = false;
            this.$wait(200)
                .then(() => {
                    this.isPreviewing = true;
                    return this.$wait(300);
                })
                .then(() => (this.tabsVisible = true));
        },

        closeLivePreview() {
            this.isPreviewing = false;
            this.tabsVisible = true;
        },

        // Prototype: send the review on, with the note typed in the modal
        finishWorkflowModal() {
            const note = this.workflowNote.trim();
            if (this.workflowModal === 'submit') {
                submitForReview(this.initialReference, note, this.workflowSendTo || null);
                this.$toast.success(__('Sent to :name for review', { name: this.workflowSendTo || this.reviewersText }));
            } else {
                sendBack(this.initialReference, note);
                this.$toast.success(__('Sent back to :name', { name: this.workflowPeople.writer }));
            }
            this.workflowModal = null;
            this.workflowNote = '';
            // The button that opened the modal is now disabled or gone, so once it's closed, focus goes to the first field
            setTimeout(() => {
                if (document.activeElement && document.activeElement !== document.body) return;
                focusOn(this.$el.querySelector('.publish-fields input, .publish-fields textarea'));
            }, 400);
        },

        // Prototype: shows the entry's suggestions (or takes them away) as the workflow's switched on (or off), without leaving the form
        // with unsaved changes, as they're kept by the workflow
        syncWorkflow() {
            workflow.activeReference = this.workflowOn ? this.initialReference : null;
            const suggestions = Object.entries(allSuggestionsFor(this.initialReference));
            if (!suggestions.length || !this.$refs.container) return;
            suggestions.forEach(([path, s]) => this.$refs.container.setFieldValue(path, this.workflowOn ? s.after : s.before));
            setTimeout(() => this.$refs.container?.clearDirtyState());
        },

        setWorkflowValue(path, value) {
            this.$refs.container.setFieldValue(path, value);
            setTimeout(() => this.$refs.container?.clearDirtyState());
        },

        // Accepts what's left, saves the working copy, then opens the usual publish panel
        approveAndPublish() {
            Object.keys(suggestionsFor(this.initialReference)).forEach((path) => resolveSuggestion(this.initialReference, path, true));
            this.publishAfterSave = true;
            this.save();
        },

        // Brings a field into view and focuses it, from a suggestion or a thread
        goToField(path) {
            const field = this.$el.querySelector(`[data-workflow-field="${CSS.escape(path)}"]`)?.closest('[data-ui-input-group]');
            if (!field) return;
            field.scrollIntoView({ behavior: 'smooth', block: 'center' });
            focusOn(field.querySelector('input, textarea, [contenteditable="true"]'), { preventScroll: true });
        },

        publishActionCompleted({ published, isWorkingCopy, response }) {
            this.saving = false;
            // Prototype: publishing the working copy approves it, which ends its review
            if (this.workflowOn && this.review) approve(this.initialReference);
            if (published !== undefined) {
                this.$refs.container.setFieldValue('published', published);
                this.initialPublished = published;
            }
            this.$refs.container.saved();
            this.isWorkingCopy = isWorkingCopy;
            this.confirmingPublish = false;

            let nextAction = this.quickSave || this.isAutosave ? 'continue_editing' : this.afterSaveOption;

            // If the user has opted to create another entry, redirect them to create page.
            if (!this.isInline && nextAction === 'create_another') {
                this.redirectTo(this.createAnotherUrl);
            }

            // If the user has opted to go to listing, redirect them there.
            else if (!this.isInline && nextAction === 'listing') {
                this.redirectTo(this.listingUrl);
            }

            // Otherwise, leave them on the edit form and emit an event. We need to wait until after
            // the hooks are resolved because if this form is being shown in a stack, we only
            // want to close it once everything's done.
            else {
                this.title = response.data.data.title;
                clearTimeout(this.trackDirtyStateTimeout);
                this.trackDirtyState = false;
                this.values = resetValuesFromResponse(response.data.data.values, this.$refs.container);
                this.meta = resetMetaFromResponse(response.data.data.meta, this.$refs.container);
                this.trackDirtyStateTimeout = setTimeout(() => (this.trackDirtyState = true), 500);
                this.activeLocalization.title = response.data.data.title;
                this.activeLocalization.published = response.data.data.published;
                this.activeLocalization.status = response.data.data.status;
                this.permalink = response.data.data.permalink;
                this.emitSaved(response);
            }
        },

        publishActionFailed() {
            this.confirmPublish = false;
            this.saving = false;
        },

        setFieldValue(handle, value) {
            if (this.hasOrigin) this.$refs.container.desyncField(handle);

            this.$refs.container.setFieldValue(handle, value);
        },

        setAutosaveInterval() {
            this.autosaveIntervalInstance = setInterval(() => {
                if (!this.isDirty) return;

                this.isAutosave = true;
                this.save();
            }, this.autosaveInterval);
        },

        afterActionSuccessfullyCompleted(response) {
            if (response.data) {
                this.title = response.data.title;
                if (!this.revisionsEnabled) this.permalink = response.data.permalink;
                clearTimeout(this.trackDirtyStateTimeout);
                this.trackDirtyState = false;
                this.values = resetValuesFromResponse(response.data.values, this.$refs.container);
                this.meta = resetMetaFromResponse(response.data.meta, this.$refs.container);
                this.trackDirtyStateTimeout = setTimeout(() => (this.trackDirtyState = true), 500);
                this.initialPublished = response.data.published;
                this.activeLocalization.published = response.data.published;
                this.activeLocalization.status = response.data.status;
                this.itemActions = response.data.itemActions;
            }
        },

        addToCommandPalette() {
            Statamic.$commandPalette.add({
                category: Statamic.$commandPalette.category.Actions,
                text: this.saveText,
                icon: 'save',
                action: () => this.save(),
                prioritize: true,
            });

			if (this.actions.editBlueprint) {
				Statamic.$commandPalette.add({
					category: Statamic.$commandPalette.category.Actions,
					text: __('Edit Blueprint'),
					icon: 'blueprint-edit',
					when: () => this.canEditBlueprint,
					url: this.actions.editBlueprint,
				});
			}

            this.$refs.actions?.preparedActions.forEach(action => Statamic.$commandPalette.add({
                category: Statamic.$commandPalette.category.Actions,
                text: action.title,
                icon: action.icon,
                action: action.run,
            }));
        },

        redirectTo(location) {
            router.get(location);
        },

        emitSaved(response) {
            this.$nextTick(() => {
                this.$emit('saved', response);
                if (this.closeAfterSave) this.$emit('close');
                this.closeAfterSave = false;
            });
        },
    },

    mounted() {
        this.saveKeyBinding = this.$keys.bindGlobal(['mod+return'], (e) => {
            e.preventDefault();
            if (this.confirmingPublish) return;
            this.save();
        });

        this.quickSaveKeyBinding = this.$keys.bindGlobal(['mod+s'], (e) => {
            e.preventDefault();
            if (this.confirmingPublish) return;
            this.quickSave = true;
            this.save();
        });

        if (this.isInline) {
            this.saveAndCloseKeyBinding = this.$keys.bindGlobal(['mod+shift+s'], (e) => {
                e.preventDefault();
                if (this.confirmingPublish || !this.canSave) return;
                this.quickSave = true;
                this.closeAfterSave = true;
                this.save();
            });
        }

        if (typeof this.autosaveInterval === 'number') {
            this.setAutosaveInterval();
        }

        this.addToCommandPalette();

        // Prototype: the review workflow, with selected text to comment on, and the words open threads quote highlighted in rich text
        this.syncWorkflow();
        this.$watch('workflowOn', () => this.syncWorkflow());
        watchSelections();
        const paint = () => this.$nextTick(() => this.workflowOn && paintQuotes(this.$el, this.initialReference));
        this.$watch(() => threadsFor(this.initialReference), paint, { deep: true });
        this.$watch('values', debounce(paint, 300), { deep: true });
        // Rich text fields draw their text a moment after the form, so keep trying until every quote's words are found, for up to 5s
        const firstPaint = (tries = 0) =>
            setTimeout(() => (!this.workflowOn || paintQuotes(this.$el, this.initialReference)) && tries < 10 && firstPaint(tries + 1), 500);
        firstPaint();
    },

    created() {
        window.history.replaceState({}, document.title, document.location.href.replace('created=true', ''));

        if (this.titleFormat) {
            this.lastTitleFormatValues = JSON.stringify(this.titleFormatValues());
            this.$watch('values', debounce(() => this.generateTitle(), 300), { deep: true });
        }

        this.selectedOrigin =
            this.originBehavior === 'active'
                ? this.localizations.find((l) => l.active)?.handle
                : this.localizations.find((l) => l.root)?.handle;
    },

    beforeUnmount() {
        if (workflow.activeReference === this.initialReference) workflow.activeReference = null;
        workflow.composing = null;
        stopWatchingSelections();
        if (window.CSS?.highlights) CSS.highlights.delete('workflow-comment');
        if (this.autosaveIntervalInstance) clearInterval(this.autosaveIntervalInstance);
	    clearTimeout(this.trackDirtyStateTimeout);
	    this.saveKeyBinding.destroy();
	    this.quickSaveKeyBinding.destroy();
	    this.saveAndCloseKeyBinding?.destroy();
    },
};
</script>
