<template>
    <Stack size="full" open inset ref="stack" :before-close="shouldClose" @update:open="$emit('closed')" :show-close-button="false">
        <div
            class="asset-editor relative flex h-full flex-col rounded-sm bg-gray-100 dark:bg-gray-850"
            :class="isImage ? 'is-image' : 'is-file'"
        >
            <div v-if="loading" class="loading">
                <Icon name="loading" />
            </div>

            <template v-if="!loading">
                <!-- Header -->
                <header id="asset-editor-header" class="relative flex w-full justify-between px-2">
                    <button
                        class="group flex items-center gap-2 sm:gap-3 p-4"
                        @click="open"
                        v-tooltip.right="__('Open in a new window')"
                        :aria-label="__('Open in a new window')"
                    >
                        <ui-icon name="folder-photos" class="size-5 group-hover:text-ui-accent-text/80" />
                        <span class="text-sm group-hover:text-ui-accent-text/80 dark:text-gray-400 dark:group-hover:text-gray-200">
                            {{ asset.path }}
                        </span>
                    </button>
                    <ui-button variant="ghost" icon="x" class="absolute top-1.5 end-1.5" round @click="confirmClose()" :aria-label="__('Close Editor')" />
                </header>

                <div class="flex flex-1 grow flex-col overflow-auto md:flex-row md:justify-between">
                    <!-- Visual Area -->
                    <div class="editor-preview md:min-h-auto flex min-h-[45vh] w-full flex-1 flex-col justify-between bg-gray-800 shadow-[inset_0px_4px_3px_0px_black] dark:bg-gray-900 md:w-1/2 md:flex-auto md:grow lg:w-2/3 md:ltr:rounded-se-xl">
                        <!-- Toolbar -->
                        <div v-if="showToolbar" class="@container/toolbar dark flex flex-wrap items-center justify-center gap-2 px-2 py-4">
                            <ItemActions
                                :item="id"
                                :url="actionUrl"
                                :actions="actions"
                                @started="actionStarted"
                                @completed="actionCompleted"
                                v-slot="{ actions }"
                            >
                                <ui-button
                                    inset size="sm" variant="ghost"
                                    v-if="asset.can_be_transparent"
                                    :icon="checkerboardIcon"
                                    class="[&_svg]:!opacity-45"
                                    :text="__('Transparency')"
                                    @click="cycleCheckerboard"
                                />
                                <ui-button inset size="sm" v-if="asset.isEditable && isImage && isFocalPointEditorEnabled" @click.prevent="openFocalPointEditor" icon="focus" variant="ghost" class="[&_svg]:!opacity-45" :text="__('Focal Point')" />
                                <ui-button inset size="sm" v-if="canCrop" @click.prevent="openCropEditor" icon="crop" variant="ghost" class="[&_svg]:!opacity-45" :text="__('Crop')" />
                                <ui-button inset size="sm" v-if="canRunAction('rename_asset')" @click.prevent="runAction(actions, 'rename_asset')" icon="rename" variant="ghost" class="[&_svg]:!opacity-45" :text="__('Rename')" />
                                <!-- Prototype: ask the AI to do things with the image (see AiImage.vue), after Rename -->
                                <!-- While its card is open, it looks pressed in: a dark sunken fill, with a shadow along its top edge -->
                                <ui-button ref="askAi" inset size="sm" v-if="canUseAi" @click="aiOpen = !aiOpen" icon="ai-chat" v-tooltip="askAiTooltip" variant="ghost" class="[&_svg]:!opacity-45" :class="{ 'bg-black/40! shadow-[inset_0_1px_3px_rgb(0_0_0/0.6)]': aiOpen }" :text="__('Edit with AI')" :aria-pressed="aiOpen" />
                                <ui-button inset size="sm" v-if="canRunAction('move_asset')" @click.prevent="runAction(actions, 'move_asset')" icon="move-folder" variant="ghost" class="[&_svg]:!opacity-45" :text="__('Move to Folder')" />
                                <ui-button inset size="sm" v-if="canRunAction('replace_asset')" @click.prevent="runAction(actions, 'replace_asset')" icon="replace" variant="ghost" class="[&_svg]:!opacity-45" :text="__('Replace')" />
                                <ui-button inset size="sm" v-if="canRunAction('reupload_asset')" @click.prevent="runAction(actions, 'reupload_asset')" icon="upload-cloud" variant="ghost" class="[&_svg]:!opacity-45" :text="__('Reupload')" />
                                <ui-button inset size="sm" @click="download" icon="download" variant="ghost" class="[&_svg]:!opacity-45" :text="__('Download')" />
                                <ui-button inset size="sm" v-if="allowDeleting && canRunAction('delete')" @click="runAction(actions, 'delete')" icon="trash" variant="ghost" class="[&_svg]:!opacity-45" :text="__('Delete')" />

                                <Dropdown class="me-4" v-if="filterForActionsMenu(actions).length">
                                    <DropdownMenu>
                                        <DropdownItem
                                            v-for="action in filterForActionsMenu(actions)"
                                            :key="action.handle"
                                            :text="__(action.title)"
                                            :icon="action.icon"
                                            :variant="action.dangerous ? 'destructive' : 'default'"
                                            @click="action.run"
                                        />
                                    </DropdownMenu>
                                </Dropdown>
                            </ItemActions>
                        </div>

                        <!-- Asset Preview Area -->
                        <div
                            v-if="asset.isImage || asset.isSvg || asset.isAudio || asset.isVideo || asset.preview"
                            class="flex flex-1 flex-col justify-center items-center p-8 h-full min-h-0"
                        >
                            <!-- Image -->
                            <!-- Prototype: wrapped so the AI can show what it makes in the image's place (see AiImage.vue) -->
                            <!-- Closing the card from inside it (Esc) puts focus back on Edit with AI, which opened it, rather than losing it with the card -->
                            <AiImage v-if="asset.isImage" :asset="asset" v-model:open="aiOpen" @closed="$refs.askAi?.$el?.focus()" v-slot="{ src, style }">
                                <div class="max-w-full max-h-full overflow-hidden" :class="{ [`bg-checkerboard bg-checkerboard-${checkerboardMode} rounded-md`]: asset.can_be_transparent && showCheckerboard }">
                                    <img :src="src" :style="style" class="relative asset-thumb shadow-ui-xl max-w-full max-h-full object-contain" />
                                </div>
                            </AiImage>

                            <!-- SVG -->
                            <div v-else-if="asset.isSvg" class="flex h-full w-full flex-col shadow-ui-xl dark:bg-gray-800">
                                <div class="grid grid-cols-3 gap-1">
                                    <div class="flex items-center justify-center p-3 aspect-square" :class="{ [`bg-checkerboard bg-checkerboard-${checkerboardMode}`]: showCheckerboard }">
                                        <img :src="asset.url" class="asset-thumb relative z-10 w-4" />
                                    </div>
                                    <div class="flex items-center justify-center p-3 aspect-square" :class="{ [`bg-checkerboard bg-checkerboard-${checkerboardMode}`]: showCheckerboard }">
                                        <img :src="asset.url" class="asset-thumb relative z-10 w-12" />
                                    </div>
                                    <div class="flex items-center justify-center p-3 aspect-square" :class="{ [`bg-checkerboard bg-checkerboard-${checkerboardMode}`]: showCheckerboard }">
                                        <img :src="asset.url" class="asset-thumb relative z-10 w-24" />
                                    </div>
                                </div>
                                <div class="h-full min-h-0 mt-1 flex items-center justify-center p-3 aspect-square" :class="{ [`bg-checkerboard bg-checkerboard-${checkerboardMode}`]: showCheckerboard }">
                                    <img :src="asset.url" class="asset-thumb relative z-10 max-h-full w-2/3 max-w-full" />
                                </div>
                            </div>

                            <!-- Audio -->
                            <div class="w-full shadow-none" v-else-if="asset.isAudio">
                                <audio :src="asset.url" class="w-full" controls preload="auto" />
                            </div>

                            <!-- Video -->
                            <video :src="asset.url" :width="asset.width" :height="asset.height" class="max-w-full max-h-full object-contain" controls v-else-if="asset.isVideo" />

                            <!-- Other thumbnail -->
                            <img v-else-if="asset.preview" :src="asset.preview" class="asset-thumb shadow-ui-xl max-w-full max-h-full object-contain" />
                        </div>

                        <pdf-viewer v-else-if="asset.isPdf" :src="asset.pdfUrl" />

                        <div class="h-full" v-else-if="asset.isPreviewable && canUseGoogleDocsViewer">
                            <iframe
                                class="h-full w-full"
                                frameborder="0"
                                :src="'https://docs.google.com/gview?url=' + asset.permalink + '&embedded=true'"
                            ></iframe>
                        </div>
                    </div>

                    <!-- Fields Area -->
                    <PublishContainer
                        v-if="fields"
                        ref="container"
                        :read-only="readOnly"
                        :name="publishContainer"
                        :reference="id"
                        :blueprint="fieldset"
                        :model-value="values"
                        :extra-values="extraValues"
                        :meta="meta"
                        :errors="errors"
                        @update:model-value="updateValues"
                    >
                        <div class="h-1/2 w-full overflow-scroll sm:p-4 md:h-full md:w-1/3 md:grow md:pt-px">
                            <PublishTabs />
                        </div>
                    </PublishContainer>
                </div>

                <div class="flex w-full items-center justify-end rounded-b border-t dark:border-gray-700 bg-gray-100 dark:bg-gray-900 px-4 py-3">
                    <!-- The badges are 32px pills. Their height is passed to st-pill-edge as well, so it can allow for the rounded ends -->
                    <div class="hidden h-full flex-1 items-center gap-2 sm:gap-3 py-1 sm:flex">
                        <ui-badge pill v-if="asset.width && asset.height" icon="assets" class="min-h-8 st-pill-edge [--pill-height:--spacing(8)]" :text="__('messages.width_x_height', { width: Math.round(asset.width), height: Math.round(asset.height) })" />
                        <ui-badge pill icon="memory" class="min-h-8 st-pill-edge [--pill-height:--spacing(8)]" :text="asset.size" />
                        <ui-badge pill icon="fingerprint" class="min-h-8 st-pill-edge [--pill-height:--spacing(8)]">
                            <time
                                class="st-text-trim-optical-cap"
                                :datetime="asset.lastModified"
                                v-tooltip="$date.format(asset.lastModified)"
                                v-text="asset.lastModifiedRelative" />
                        </ui-badge>
                    </div>
                    <div class="flex items-center space-x-3 rtl:space-x-reverse">
                        <ui-button v-if="showNavigation" icon="chevron-left" @click="navigateToPreviousAsset" v-tooltip="__('Previous Asset')" />
                        <ui-button v-if="showNavigation" icon="chevron-right" @click="navigateToNextAsset" v-tooltip="__('Next Asset')" />
                        <ui-button variant="primary" :icon="saving ? null : 'save'" @click="saveAndClose" v-if="!readOnly" :loading="saving" :text="__('Save')" v-tooltip="saveAndCloseTooltip" />
                    </div>
                </div>
            </template>

            <focal-point-editor
                v-if="showFocalPointEditor && isFocalPointEditorEnabled"
                :data="values.focus"
                :image="asset.preview"
                @selected="selectFocalPoint"
                @closed="closeFocalPointEditor"
                @save="saveFocalPoint"
            />

            <crop-editor
                v-if="isCroppable"
                :asset="asset"
                :can-replace="asset.canReuploadCrop"
                v-model:open="showCropEditor"
                @replaced="handleCropReplaced"
                @created="handleCropCreated"
            />

        <confirmation-modal
            v-model:open="closingWithChanges"
            :title="__('Unsaved Changes')"
            :body-text="__('Are you sure? Unsaved changes will be lost.')"
            :button-text="__('Discard Changes')"
            :danger="true"
            @confirm="confirmCloseWithChanges"
            @cancel="closingWithChanges = false"
        />
        </div>
    </Stack>
</template>

<script>
import FocalPointEditor from './FocalPointEditor.vue';
import CropEditor from './CropEditor.vue';
import PdfViewer from './PdfViewer.vue';
import { pick, flatten } from 'lodash-es';
import { router } from '@inertiajs/vue3';
import {
    Button,
    Dropdown,
    DropdownMenu,
    DropdownItem,
    PublishContainer,
    PublishTabs,
    Icon,
    Stack,
} from '@ui';
import ItemActions from '@/components/actions/ItemActions.vue';
import shortcutLabel from '@/util/shortcutLabel.js';
import useCheckerboard from '@/composables/checkerboard.js';
import { permissions } from '@api';
import AiImage from '@/components/ai-image/AiImage.vue';
import useAiChat, { overrideShortcut } from '@/composables/use-ai-chat.js';

export default {
    emits: ['previous', 'next', 'saved', 'closed', 'created', 'action-started', 'action-completed'],

    components: {
        Button,
        Dropdown,
        DropdownMenu,
        DropdownItem,
        ItemActions,
        FocalPointEditor,
        CropEditor,
        PdfViewer,
        AiImage,
        PublishContainer,
        PublishTabs,
        Icon,
	    Stack,
    },

    props: {
        id: {
            required: true,
        },
        showToolbar: {
            type: Boolean,
            default: true,
        },
        showNavigation: {
            type: Boolean,
            default: true,
        },
        allowDeleting: {
            type: Boolean,
            default() {
                return true;
            },
        },
        redirectAfterCrop: {
            type: Boolean,
            default: true,
        },
    },

    // Prototype: the image, for the AI to write its Alt Text and new filename from (see Field.vue)
    provide() {
        return {
            aiAltAsset: () => (this.asset?.isImage ? this.asset : null),
        };
    },

    data() {
        return {
            loading: true,
            saving: false,
            asset: null,
            publishContainer: 'asset',
            values: {},
            extraValues: {},
            meta: {},
            fields: null,
            fieldset: null,
            showFocalPointEditor: false,
            showCropEditor: false,
            error: null,
            errors: {},
            actions: [],
            closingWithChanges: false,
            aiOpen: false,
        };
    },

    computed: {
        readOnly() {
            return !this.asset.isEditable;
        },

        saveAndCloseTooltip() {
            return __('Save & Close (:shortcut)', { shortcut: shortcutLabel('mod+shift+s') });
        },

        // Prototype: ⌘/ opens the image's AI card while it's open here (see aiShortcut), so Edit with AI's tooltip gives the shortcut. Just the
        // shortcut, as the button already says what it is.
        askAiTooltip() {
            return shortcutLabel('mod+/');
        },

        // Prototype: whether the AI can be asked about the image (see AiImage.vue)
        canUseAi() {
            return this.isImage && permissions.has('use ai');
        },

        isImage() {
            if (!this.asset) return false;

            return this.asset.isImage;
        },

        isCroppable() {
            return this.isImage && this.asset.extension !== 'gif';
        },

        canCrop() {
            return this.isCroppable && this.asset.canCrop;
        },

        hasErrors: function () {
            return this.error || Object.keys(this.errors).length;
        },

        canUseGoogleDocsViewer() {
            return Statamic.$config.get('googleDocsViewer');
        },

        isFocalPointEditorEnabled() {
            return Statamic.$config.get('focalPointEditorEnabled');
        },
    },

    setup() {
        const checkerboard = useCheckerboard('editor');
        return {
            checkerboardMode: checkerboard.mode,
            checkerboardIcon: checkerboard.icon,
            showCheckerboard: checkerboard.enabled,
            cycleCheckerboard: checkerboard.cycle,
        };
    },

    mounted() {
        this.load();

        window.addEventListener('keydown', this.keydown);

        this.saveKeyBinding = this.$keys.bindGlobal(['mod+s'], (e) => {
            e.preventDefault();
            if (this.readOnly || this.loading || this.saving) return;
            this.save().catch(() => {});
        });

        this.saveAndCloseKeyBinding = this.$keys.bindGlobal(['mod+shift+s'], (e) => {
            e.preventDefault();
            if (this.readOnly || this.loading || this.saving) return;
            this.saveAndClose();
        });

        // Prototype: while an image is open here, the AI chat's shortcut (⌘/) opens its AI card instead (see AiImage.vue)
        this.removeShortcutOverride = overrideShortcut(this.aiShortcut);
    },

    beforeUnmount() {
        this.removeShortcutOverride?.();
        window.removeEventListener('keydown', this.keydown);
        this.saveKeyBinding.destroy();
        this.saveAndCloseKeyBinding.destroy();
    },

    events: {
        'close-child-editor': function () {
            this.closeFocalPointEditor();
            this.closeCropEditor();
            this.closeImageEditor();
            this.closeRenamer();
        },
    },

    methods: {
        /**
         * Load the asset data
         *
         * This component is given an asset ID.
         * It needs to get the corresponding data from the server.
         */
        load() {
            this.loading = true;

            const url = cp_url(`assets/${utf8btoa(this.id)}`);

            return this.$axios.get(url).then((response) => {
                const data = response.data.data;
                this.asset = data;

                // If there are no fields, it will be an empty array when PHP encodes
                // it into JSON on the server. We'll ensure it's always an object.
                this.values = Array.isArray(data.values) ? {} : data.values;

                this.meta = data.meta;
                this.actionUrl = data.actionUrl;
                this.actions = data.actions;

                this.fieldset = data.blueprint;

                let fields = this.fieldset.tabs;
                fields = fields.map((tab) => tab.sections);
                fields = flatten(fields);
                fields = fields.map((section) => section.fields);
                fields = flatten(fields);
                this.fields = fields;

                this.extraValues = pick(this.asset, [
                    'filename',
                    'basename',
                    'extension',
                    'path',
                    'mimeType',
                    'width',
                    'height',
                    'duration',
                ]);

                this.loading = false;
            });
        },

        keydown(event) {
            if (!event.metaKey && !event.ctrlKey) return;

            if (this.isEditingText(event.target)) return;

            if (event.key === 'ArrowLeft') {
                this.navigateToPreviousAsset();
            }

            if (event.key === 'ArrowRight') {
                this.navigateToNextAsset();
            }
        },

        isEditingText(element) {
            if (!element) return false;

            const tag = element.tagName;

            return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || element.isContentEditable;
        },

        navigateToPreviousAsset() {
            if (this.saving) return;

            if (!this.$dirty.has(this.publishContainer)) {
                return this.$emit('previous');
            }

            this.save()
                .then(() => this.$emit('previous'))
                .catch(() => {});
        },

        navigateToNextAsset() {
            if (this.saving) return;

            if (!this.$dirty.has(this.publishContainer)) {
                return this.$emit('next');
            }

            this.save()
                .then(() => this.$emit('next'))
                .catch(() => {});
        },

        openFocalPointEditor() {
            this.showFocalPointEditor = true;
        },

        closeFocalPointEditor() {
            this.showFocalPointEditor = false;
        },

        selectFocalPoint(point) {
            point = point === '50-50-1' ? null : point;
            this.values['focus'] = point;
            this.$dirty.add(this.publishContainer);
        },

        saveFocalPoint({ close = false } = {}) {
            this.$nextTick(() => {
                this.save()
                    .then(() => close && this.$emit('closed'))
                    .catch(() => {});
            });
        },

        openCropEditor() {
            this.showCropEditor = true;
        },

        closeCropEditor() {
            this.showCropEditor = false;
        },

        async handleCropReplaced() {
            const originalPreview = this.asset?.preview;
            const originalThumbnail = this.asset?.thumbnail;
            await this.load();
            Statamic.$callbacks.call('bustAndReloadImageCaches', [originalPreview, originalThumbnail]);
        },

        handleCropCreated(newAssetId) {
            if (!this.redirectAfterCrop) {
                this.$emit('created', newAssetId);
                return;
            }

            const [containerHandle, assetPath] = newAssetId.split('::');
            const editUrl = cp_url(`assets/browse/${containerHandle}/${assetPath}/edit`);
            router.get(editUrl);
        },

        updateValues(values) {
            let updated = { ...event, focus: values.focus };

            if (JSON.stringify(values) === JSON.stringify(updated)) {
                return
            }

            values = updated;
        },

        save() {
            this.saving = true;
            const url = cp_url(`assets/${utf8btoa(this.id)}`);

            return this.$axios
                .patch(url, this.$refs.container.visibleValues)
                .then((response) => {
                    this.$emit('saved', response.data.asset);
                    this.$toast.success(__('Saved'));
                    this.saving = false;
                    this.clearErrors();
                    this.$nextTick(() => this.$refs.container.clearDirtyState());
                    Statamic.$events.$emit('asset.saved', this.asset);
                })
                .catch((e) => {
                    this.saving = false;

                    if (e.response && e.response.status === 422) {
                        const { message, errors, error } = e.response.data;
                        this.error = message;
                        this.errors = errors;
                        this.$toast.error(error);
                    } else if (e.response) {
                        this.$toast.error(e.response.data.message);
                    } else {
                        this.$toast.error(__('Something went wrong'));
                    }

                    throw e;
                });
        },

        saveAndClose() {
            this.save()
                .then(() => this.$emit('closed'))
                .catch(() => {});
        },

        clearErrors() {
            this.error = null;
            this.errors = {};
        },

        shouldClose() {
            if (this.$dirty.has(this.publishContainer)) {
                this.closingWithChanges = true;
                return false;
            }

            return true;
        },

        confirmClose(close) {
            if (this.shouldClose()) this.$refs.stack.close();
        },

        confirmCloseWithChanges() {
            this.closingWithChanges = false;
            this.$refs.container.clearDirtyState();
            this.$emit('closed');
        },

        open() {
            window.open(this.asset.url, '_blank');
        },

        download() {
            window.open(this.asset.downloadUrl);
        },

        canRunAction(handle) {
            return this.actions.find((action) => action.handle == handle);
        },

        // Prototype: ⌘/ works on the image's AI card as it does on the chat: closed opens it (with focus in its input), open but unfocused
        // focuses it, and focused closes it, putting focus back on Edit with AI. Anything that isn't an image (or someone who can't use AI)
        // gets the chat as usual.
        aiShortcut() {
            if (!this.canUseAi) return useAiChat().shortcut();
            const textarea = () => document.querySelector('[data-ai-image-card] textarea');
            if (!this.aiOpen) return (this.aiOpen = true);
            if (!document.activeElement?.closest('[data-ai-image-card]')) return textarea()?.focus();
            this.aiOpen = false;
            this.$nextTick(() => this.$refs.askAi?.$el?.focus());
        },

        runAction(actions, handle) {
            actions
                .find((action) => action.handle === handle)
                .run();
        },

        actionStarted() {
            this.$emit('action-started');
        },

        actionCompleted(successful, response) {
            this.$emit('action-completed', successful, response);
            if (successful) {
                this.$emit('closed');
            }
        },

        filterForActionsMenu(actions) {
            // We filter out the actions that are already in the toolbar.
            // We don't want them to appear in the dropdown as well.
            // If we filtered them out in PHP they wouldn't appear as buttons.
            const buttonActions = [
                'rename_asset',
                'move_asset',
                'replace_asset',
                'reupload_asset',
                'download_asset',
                'delete',
                'copy_asset_url',
            ];

            return actions.filter((action) => !buttonActions.includes(action.handle));
        }
    },
};
</script>
