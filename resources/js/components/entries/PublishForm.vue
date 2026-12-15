<template>
    <div class="@container/entry">
        <Header class="gap-y-3! max-md:pb-6! @max-md/entry:flex-col @max-md/entry:items-start! @md/entry:grid! @md/entry:grid-cols-[minmax(0,1fr)_auto] [&>h1]:min-w-0 [&>h1]:wrap-anywhere">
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
                    v-if="!readOnly"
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

                <save-button-options
                    v-if="revisionsEnabled && !isCreating"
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

                <PublishTabs compact-sidebar :has-compact-actions="(revisionsEnabled && !isCreating) || showLocalizationSelector">
                    <template #meta>
                        <div class="flex h-8 items-center gap-2 px-1.5" v-if="!revisionsEnabled" v-tooltip="__('Published')">
                            <Switch
                                :id="publishedId"
                                size="sm"
                                :label="__('Published')"
                                :model-value="published"
                                :disabled="!canManagePublishState"
                                @update:model-value="setFieldValue('published', $event)"
                            />
                            <label :for="publishedId" class="text-sm text-gray-700 @max-md:hidden dark:text-gray-300">{{ __('Published') }}</label>
                        </div>
                        <ButtonGroup v-if="showLivePreviewButton || showVisitUrlButton">
                            <Button
                                v-if="showLivePreviewButton"
                                size="sm"
                                icon="live-preview"
                                :text="__('Live Preview')"
                                icon-only-below="@2xl"
                                v-tooltip="__('Live Preview')"
                                @click="openLivePreview"
                            />
                            <Button
                                v-if="showVisitUrlButton"
                                size="sm"
                                icon="external-link"
                                :href="permalink"
                                target="_blank"
                                :aria-label="__('Visit URL')"
                                v-tooltip="__('Visit URL')"
                            />
                        </ButtonGroup>
                    </template>
                    <template #actions="{ compact, hideSidebar }">
                        <div class="space-y-6">
                            <!-- Live Preview / Visit URL Buttons, with Collapse Metadata on its own at the end of the row. -->
                            <div class="flex justify-end gap-3" v-if="!compact && (showLivePreviewButton || showVisitUrlButton || hideSidebar)">
                                <ButtonGroup v-if="showLivePreviewButton || showVisitUrlButton" class="min-w-0 flex-1 [&>[data-ui-button-group]]:w-full">
                                    <Button
                                        v-if="showLivePreviewButton"
                                        :text="__('Live Preview')"
                                        class="flex-1"
                                        icon="live-preview"
                                        @click="openLivePreview"
                                    />
                                    <Button
                                        v-if="showVisitUrlButton"
                                        :href="permalink"
                                        :text="__('Visit URL')"
                                        class="flex-1"
                                        icon="external-link"
                                        target="_blank"
                                    />
                                </ButtonGroup>
                                <Button
                                    v-if="hideSidebar"
                                    icon="sidebar-collapses"
                                    class="shrink-0"
                                    icon-only
                                    :aria-label="__('Collapse Metadata')"
                                    v-tooltip="__('Collapse Metadata')"
                                    @click="hideSidebar"
                                />
                            </div>

                            <!-- Published Switch -->
                            <Panel class="flex justify-between px-5! py-3! dark:bg-gray-800!" v-if="!compact && !revisionsEnabled">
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
    ButtonGroup,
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
} from '@ui';
import resetValuesFromResponse from '@/util/resetValuesFromResponse.js';
import resetMetaFromResponse from '@/util/resetMetaFromResponse.js';
import debounce from '@/util/debounce.js';
import shortcutLabel from '@/util/shortcutLabel.js';
import { computed, ref, useId } from 'vue';
import { Pipeline, Request, BeforeSaveHooks, AfterSaveHooks, PipelineStopped } from '@ui/Publish/SavePipeline.js';
import { router } from '@inertiajs/vue3';

export default {
    mixins: [HasPreferences, HasActions],

    components: {
        Button,
        ButtonGroup,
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
        };
    },

	setup() {
		const savingRef = ref(false);
		const errorsRef = ref({});

		return {
			publishedId: useId(),
			savingRef: computed(() => savingRef),
			errorsRef: computed(() => errorsRef),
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

        publishActionCompleted({ published, isWorkingCopy, response }) {
            this.saving = false;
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
        if (this.autosaveIntervalInstance) clearInterval(this.autosaveIntervalInstance);
	    clearTimeout(this.trackDirtyStateTimeout);
	    this.saveKeyBinding.destroy();
	    this.quickSaveKeyBinding.destroy();
	    this.saveAndCloseKeyBinding?.destroy();
    },
};
</script>
