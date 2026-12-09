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
                <Dropdown class="ltr:mr-4 rtl:ml-4" v-if="canEditBlueprint || hasItemActions">
                    <template #trigger>
                        <Button icon="dots" variant="ghost" :aria-label="__('Open dropdown menu')" />
                    </template>
                    <DropdownMenu>
                        <DropdownItem
                            :text="__('Edit Blueprint')"
                            icon="blueprint-edit"
                            v-if="canEditBlueprint"
                            :href="actions.editBlueprint"
                        />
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

            <div class="hidden items-center md:flex">
                <save-button-options v-if="!readOnly" :show-options="!isInline" :preferences-prefix="preferencesPrefix">
                    <Button :disabled="!canSave" variant="primary" @click.prevent="save" :text="saveText" v-tooltip="saveAndCloseTooltip" />
                </save-button-options>
            </div>

            <slot name="action-buttons-right" />
        </Header>

        <PublishContainer
            v-if="fieldset"
            ref="container"
            :key="site"
            :name="publishContainer"
            :reference="reference"
            :blueprint="fieldset"
            v-model="values"
            :meta="meta"
            :origin-values="originValues"
            :origin-meta="originMeta"
            :errors="errors"
            :site="site"
            :read-only="readOnly"
            v-model:modified-fields="localizedFields"
            :sync-field-confirmation-text="syncFieldConfirmationText"
            :remember-tab="!isInline"
        >
            <LivePreview
                :enabled="isPreviewing"
                :targets="previewTargets"
                :url="livePreviewUrl"
                @opened="openLivePreview"
                @closed="closeLivePreview"
            >
                <PublishComponents />

                <PublishTabs>
                    <template v-if="showLivePreviewButton || showVisitUrlButton || showLocalizationSelector" #actions>
                        <div class="space-y-6">
                            <div class="flex flex-wrap gap-4" v-if="showLivePreviewButton || showVisitUrlButton">
                                <Button
                                    :text="__('Live Preview')"
                                    class="flex-1"
                                    icon="live-preview"
                                    v-if="showLivePreviewButton"
                                    @click="openLivePreview"
                                />
                                <Button
                                    :href="permalink"
                                    :text="__('Visit URL')"
                                    class="flex-1"
                                    icon="external-link"
                                    v-if="showVisitUrlButton"
                                    target="_blank"
                                />
                            </div>

                            <LocalizationsCard
                                v-if="showLocalizationSelector"
                                :localizations
                                :localizing
                                :confirming-switch="!!pendingLocalization"
                                @selected="localizationSelected"
                            />
                        </div>
                    </template>
                </PublishTabs>
            </LivePreview>
        </PublishContainer>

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
import SaveButtonOptions from '../publish/SaveButtonOptions.vue';
import HasPreferences from '../data-list/HasPreferences';
import HasActions from '../publish/HasActions';
import striptags from 'striptags';
import clone from '@/util/clone.js';
import {
    Header,
    Badge,
    Button,
    CardPanel,
    Dropdown,
    DropdownMenu,
    DropdownItem,
    DropdownSeparator,
    PublishContainer,
    PublishTabs,
    PublishComponents,
    PublishLocalizations as LocalizationsCard,
    LivePreview,
    StatusIndicator,
} from '@ui';
import resetValuesFromResponse from '@/util/resetValuesFromResponse.js';
import resetMetaFromResponse from '@/util/resetMetaFromResponse.js';
import { ref, computed } from 'vue';
import { Pipeline, Request, BeforeSaveHooks, AfterSaveHooks, PipelineStopped } from '@ui/Publish/SavePipeline.js';
import ItemActions from '@/components/actions/ItemActions.vue';
import { router } from '@inertiajs/vue3';
import shortcutLabel from '@/util/shortcutLabel.js';

export default {
    mixins: [HasPreferences, HasActions],

    components: {
        StatusIndicator,
        ItemActions,
        Header,
        Badge,
        Dropdown,
        DropdownMenu,
        DropdownItem,
        DropdownSeparator,
        SaveButtonOptions,
        PublishContainer,
        PublishTabs,
        PublishComponents,
        LivePreview,
        Button,
        CardPanel,
        LocalizationsCard,
    },

    props: {
        publishContainer: String,
        initialReference: String,
        initialFieldset: Object,
        initialValues: Object,
        initialMeta: Object,
        initialTitle: String,
        initialLocalizations: Array,
        initialLocalizedFields: Array,
        initialHasOrigin: Boolean,
        initialOriginValues: Object,
        initialOriginMeta: Object,
        initialSite: String,
        taxonomyHandle: String,
        initialActions: Object,
        method: String,
        initialPublished: Boolean,
        isCreating: Boolean,
        isInline: Boolean,
        initialReadOnly: Boolean,
        initialPermalink: String,
        canEditBlueprint: Boolean,
        createAnotherUrl: String,
        listingUrl: String,
        previewTargets: Array,
        hasTemplate: Boolean,
    },

    data() {
        return {
            actions: this.initialActions,
            localizing: false,
            fieldset: this.initialFieldset,
            title: this.initialTitle,
            values: clone(this.initialValues),
            visibleValues: {},
            meta: clone(this.initialMeta),
            localizations: clone(this.initialLocalizations),
            localizedFields: this.initialLocalizedFields,
            hasOrigin: this.initialHasOrigin,
            originValues: this.initialOriginValues || {},
            originMeta: this.initialOriginMeta || {},
            site: this.initialSite,
            reference: this.initialReference,
            isPreviewing: false,
            state: 'new',
            published: this.initialPublished,
            readOnly: this.initialReadOnly,
            permalink: this.initialPermalink,
            preferencesPrefix: `taxonomies.${this.taxonomyHandle}`,
            saveKeyBinding: null,
            quickSaveKeyBinding: null,
            saveAndCloseKeyBinding: null,
            quickSave: false,
            closeAfterSave: false,
            syncFieldConfirmationText: __('messages.sync_term_field_confirmation_text'),
            pendingLocalization: null,
        };
    },

	setup() {
		const savingRef = ref(false);
		const errorsRef = ref({});

		return {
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

        livePreviewUrl() {
            return this.localizations.find((l) => l.active).livePreviewUrl;
        },

        showLivePreviewButton() {
            return !this.isPreviewing && !this.readOnly && !this.isCreating && this.isBase && this.livePreviewUrl && this.showVisitUrlButton;
        },

        showVisitUrlButton() {
            return !!this.permalink && this.hasTemplate;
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
            if (this.published) return __('Save & Publish');

            if (!this.published && this.initialPublished) return __('Save & Unpublish');

            return __('Save');
        },

        afterSaveOption() {
            return this.getPreference('after_save') ?? this.$config.get('afterSave');
        },

        direction() {
            return this.$config.get('direction', 'ltr');
        },
    },

    watch: {
        published(published) {
            this.$refs.container.dirty();
        },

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
                    new BeforeSaveHooks('term', {
                        taxonomy: this.taxonomyHandle,
                        values: this.values,
                    }),
                    new Request(this.actions.save, this.method, {
                        _blueprint: this.fieldset.handle,
                        published: this.published,
                        _localized: this.localizedFields,
                    }),
                    new AfterSaveHooks('term', {
                        taxonomy: this.taxonomyHandle,
                        reference: this.initialReference,
                    }),
                ])
                .then((response) => {
                    this.title = response.data.data.title;
                    this.permalink = response.data.data.permalink;
                    if (!this.isCreating) this.$toast.success(__('Saved'));

                    let nextAction = this.quickSave ? 'continue_editing' : this.afterSaveOption;

                    // If the user has opted to create another entry, redirect them to create page.
                    if (!this.isInline && this.afterSaveOption === 'create_another') {
                        this.redirectTo(this.createAnotherUrl);
                    }

                    // If the user has opted to go to listing, redirect them there.
                    else if (!this.isInline && nextAction === 'listing') {
                        this.redirectTo(this.listingUrl);
                    }

                    // If the edit URL was changed (i.e. the term slug was updated), redirect them there.
                    else if (!this.isInline && window.location.href !== response.data.data.edit_url) {
                        this.redirectTo(response.data.data.edit_url);
                    }

                    // Otherwise, leave them on the edit form and emit an event. We need to wait until after
                    // the hooks are resolved because if this form is being shown in a stack, we only
                    // want to close it once everything's done.
                    else {
                        this.emitSaved(response);
                    }

                    this.quickSave = false;
                })
                .catch((e) => {
                    this.closeAfterSave = false;

                    if (!(e instanceof PipelineStopped)) {
                        this.$toast.error(__('Something went wrong'));
                        console.error(e);
                    }
                });
        },

        localizationSelected(localization) {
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
            this.localizing = localization.handle;

            if (localization.exists || this.isCreating) {
                this.editLocalization(localization);
            } else {
                this.createLocalization(localization);
            }
        },

        editLocalization(localization) {
            this.$axios.get(localization.url).then((response) => {
                const data = response.data;
                this.values = data.values;
                this.originValues = data.originValues;
                this.originMeta = data.originMeta;
                this.meta = data.meta;
                this.localizations = data.localizations;
                this.localizedFields = data.localizedFields;
                this.hasOrigin = data.hasOrigin;
                this.taxonomy = data.taxonomy;
                this.title = data.editing ? data.values.title : this.title;
                this.actions = data.actions;
                this.fieldset = data.blueprint;
                this.site = localization.handle;
                this.reference = data.reference;
                this.localizing = false;
                this.$nextTick(() => this.$refs.container.clearDirtyState());

                if (this.publishContainer === 'base' && localization.url) {
                    window.history.replaceState({}, '', localization.url + window.location.hash);
                }
            });
        },

        createLocalization(localization) {
            const url = this.activeLocalization.url + '/localize';
            this.$axios.post(url, { site: localization.handle }).then((response) => {
                this.editLocalization(response.data);
            });
        },

        openLivePreview() {
            this.isPreviewing = true;
        },

        closeLivePreview() {
            this.isPreviewing = false;
        },

        afterActionSuccessfullyCompleted(response) {
            if (response.data) {
                this.title = response.data.title;
                this.permalink = response.data.permalink;
                this.values = resetValuesFromResponse(response.data.values, this.$refs.container);
                this.meta = resetMetaFromResponse(response.data.meta, this.$refs.container);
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

            Statamic.$commandPalette.add({
                category: Statamic.$commandPalette.category.Actions,
                text: __('Edit Blueprint'),
                icon: 'blueprint-edit',
                when: () => this.canEditBlueprint,
                url: this.actions.editBlueprint,
            });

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
            this.save();
        });

        this.quickSaveKeyBinding = this.$keys.bindGlobal(['mod+s'], (e) => {
            e.preventDefault();
            this.quickSave = true;
            this.save();
        });

        if (this.isInline) {
            this.saveAndCloseKeyBinding = this.$keys.bindGlobal(['mod+shift+s'], (e) => {
                e.preventDefault();
                if (!this.canSave) return;
                this.quickSave = true;
                this.closeAfterSave = true;
                this.save();
            });
        }

        this.addToCommandPalette();
    },

    created() {
        window.history.replaceState({}, document.title, document.location.href.replace('created=true', ''));
    },

	beforeUnmount() {
        this.saveKeyBinding.destroy();
        this.quickSaveKeyBinding.destroy();
        this.saveAndCloseKeyBinding?.destroy();
    },
};
</script>
