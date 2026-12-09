<template>
    <portal name="replicator-fullscreen" :disabled="!fullScreenMode" :provide="provide">
        <!-- These wrappers allow any css that expected the field to
     be within the context of a publish form to continue working
     once it has been portaled out. -->
        <div :class="{ 'publish-fields': fullScreenMode }">
            <div :class="{ wrapperClasses: fullScreenMode }">
                <div
                    class="replicator-fieldtype-container"
                    :class="{ 'replicator-fullscreen fixed inset-0 min-h-screen overflow-scroll rounded-none bg-gray-100 dark:bg-gray-800': fullScreenMode }"
                >
                    <publish-field-fullscreen-header
                        v-if="fullScreenMode"
                        :title="config.display"
                        :field-actions="fieldActions"
                        @close="toggleFullscreen"
                    />

                    <section :class="{ 'mt-12 p-4': fullScreenMode }">
                        <sortable-list
                            :model-value="value"
                            :vertical="!hasMultiColumnCards"
                            :item-class="sortableItemClass"
                            :handle-class="sortableRowHandleClass"
                            :distance="pointerDragThreshold"
                            append-to="body"
                            constrain-dimensions
                            :animate="false"
                            @update:model-value="sorted"
                            @dragstart="startDragging"
                            @dragend="stopDragging"
                            v-slot="{}"
                        >
                            <div
                                ref="setList"
                                class="replicator-set-list relative"
                                :data-replicator-dragging="dragging || undefined"
                            >
                                <div
                                    v-for="(set, index) in value"
                                    :key="set._id"
                                    :data-set-id="set._id"
                                    :class="[
                                        sortableItemClass,
                                        cardLayouts[index].className,
                                        {
                                            'replicator-card-set-inset-picker': showCardInsetPicker(
                                                cardLayouts[index].groupSize,
                                            ),
                                            'replicator-card-set-row-start': cardLayouts[index].isCard
                                                && cardLayouts[index].positionInGroup === 0
                                                && cardLayouts[index].groupSize > 1,
                                            'replicator-card-set-has-entry-connector': showCardEntryConnector(index),
                                            'replicator-card-set-third-column': cardLayouts[index].columns === 3
                                                && cardLayouts[index].positionInGroup === 2,
                                        },
                                    ]"
                                >
                                    <ReplicatorSet
                                        :id="set._id"
                                        :index="index"
                                        :field-path="setFieldPathPrefix"
                                        :meta-path="setMetaPathPrefix"
                                        :values="set"
                                        :config="setConfig(set.type)"
                                        :sortable-item-class="''"
                                        :sortable-handle-class="sortableRowHandleClass"
                                        :collapsed="collapsed.includes(set._id)"
                                        :enabled="set.enabled"
                                        :read-only="isReadOnly"
                                        :can-add-set="canAddSet"
                                        :can-reorder="!isReadOnly && value.length > 1"
                                        :total-sets="value.length"
                                        :has-error="setHasError(set._id)"
                                        :show-field-previews="config.previews"
                                        @collapsed="collapseSet(set._id)"
                                        @expanded="expandSet(set._id)"
                                        @duplicated="duplicateSet(set._id)"
                                        @removed="removed(set, index)"
                                        @moved="moved"
                                    >
                                        <template v-slot:picker>
                                            <add-set-button
                                                variant="between"
                                                :groups="groupConfigs"
                                                :sets="setConfigs"
                                                :index="index"
                                                :enabled="canAddSet"
                                                :read-only="isReadOnly"
                                                :is-first="index === 0"
                                                :show-connector="showPickerConnector(index)"
                                                :loading-set="loadingSet"
                                                @added="addSet"
                                            />
                                            <add-set-button
                                                v-if="canAddSet && cardLayouts[index].isCard
                                                    && cardLayouts[index].groupSize > 1
                                                    && cardLayouts[index].positionInGroup === cardLayouts[index].groupSize - 1"
                                                variant="between"
                                                after
                                                :groups="groupConfigs"
                                                :sets="setConfigs"
                                                :index="index + 1"
                                                :show-connector="false"
                                                :loading-set="loadingSet"
                                                @added="addSet"
                                            />
                                        </template>
                                    </ReplicatorSet>
                                </div>
                            </div>
                        </sortable-list>

                        <add-set-button
                            v-if="canAddSet"
                            :groups="groupConfigs"
                            :sets="setConfigs"
                            :show-connector="value.length > 0 && !setConfig(value[value.length - 1].type).card"
                            :index="value.length"
                            :label="config.button_label"
                            :is-first="value.length === 0"
                            :read-only="isReadOnly"
                            :loading-set="loadingSet"
                            @added="addSet"
                        />
                    </section>
                </div>
            </div>
        </div>
    </portal>
</template>

<script>
import Fieldtype from '../Fieldtype.vue';
import { nanoid as uniqid } from 'nanoid';
import ReplicatorSet from './Set.vue';
import AddSetButton from './AddSetButton.vue';
import ManagesSetMeta from './ManagesSetMeta';
import { SortableList, arrayMove, POINTER_DRAG_THRESHOLD } from '../../sortable/Sortable';
import { data_get } from "@/bootstrap/globals.js";
import {
    buildCardLayouts,
    getCardGroupMemberIds,
    shouldShowPickerConnector,
} from './cardLayouts.js';

const CARD_MULTI_COLUMN_MIN_WIDTH = 635;
const CARD_THREE_COLUMN_MIN_WIDTH = 935;

export default {
    mixins: [Fieldtype, ManagesSetMeta],

    components: {
        ReplicatorSet,
        SortableList,
        AddSetButton,
    },

    setup() {
        return { pointerDragThreshold: POINTER_DRAG_THRESHOLD };
    },

    data() {
        return {
            focused: false,
            dragging: false,
            collapsed: clone(this.meta.collapsed),
            fullScreenMode: false,
            escBinding: null,
            provide: {
                replicatorSets: this.config.sets,
                showReplicatorFieldPreviews: this.config.previews,
            },
            errorsById: {},
            setsCache: {},
            loadingSet: null,
            cardMultiColumnLayout: false,
            cardMaxColumns: 2,
            cardLayoutObserver: null,
        };
    },

    computed: {
        setFieldPathPrefix() {
            return this.fieldPathPrefix ? `${this.fieldPathPrefix}.${this.handle}` : this.handle;
        },

        setMetaPathPrefix() {
            return this.metaPathPrefix ? `${this.metaPathPrefix}.${this.handle}` : this.handle;
        },

        canAddSet() {
            if (this.isReadOnly) return false;

            return !this.config.max_sets || this.value.length < this.config.max_sets;
        },

        setConfigs() {
            return this.groupConfigs.reduce((sets, group) => {
                return sets.concat(group.sets);
            }, []);
        },

        groupConfigs() {
            return this.config.sets;
        },

        sortableItemClass() {
            return `${this.fieldId}-sortable-item`;
        },

        sortableRowHandleClass() {
            return `${this.fieldId}-sortable-row-handle`;
        },

        cardLayouts() {
            return buildCardLayouts(
                this.value,
                (type) => this.setConfig(type).card,
                (a, b) => this.isSameCardGroup(a, b),
                (type) => this.setConfig(type).fields,
            );
        },

        hasMultiColumnCards() {
            return this.cardMultiColumnLayout && this.cardLayouts.some((layout) => layout.isCard && layout.columns > 1);
        },

        replicatorPreview() {
            if (!this.showFieldPreviews) return;

            return `${__(this.config.display)}: ${__n(':count set|:count sets', this.value.length)}`;
        },

        internalFieldActions() {
            return [
                {
                    title: __('Expand All Sets'),
                    icon: 'expand',
                    quick: true,
                    disabled: () => this.collapsed.length === 0,
                    visible: this.config.collapse !== 'accordion',
                    visibleWhenReadOnly: true,
                    run: this.expandAll,
                },
                {
                    title: __('Collapse All Sets'),
                    icon: 'collapse',
                    quick: true,
                    disabled: () =>this.collapsed.length === this.value.length,
                    visibleWhenReadOnly: true,
                    run: this.collapseAll,
                },
                {
                    title: __('Toggle Fullscreen Mode'),
                    icon: ({ vm }) => (vm.fullScreenMode ? 'fullscreen-close' : 'fullscreen-open'),
                    quick: true,
                    visible: this.config.fullscreen,
                    visibleWhenReadOnly: true,
                    run: this.toggleFullscreen,
                },
            ];
        },
    },

    methods: {
        startDragging() {
            this.dragging = true;
            this.$emit('focus');
        },

        stopDragging() {
            this.dragging = false;
            this.$emit('blur');
        },

        setConfig(handle) {
            return this.setConfigs.find((c) => c.handle === handle) || {};
        },

        isSameCardGroup(a, b) {
            return (
                this.setConfig(a.type).card
                && this.setConfig(b.type).card
                && a.type === b.type
            );
        },

        showSetConnector(index) {
            if (index === 0) {
                return !this.config.hide_display;
            }

            const set = this.value[index];
            const previous = this.value[index - 1];

            if (
                this.setConfig(set.type).card
                && this.setConfig(previous.type).card
                && previous.type === set.type
            ) {
                return false;
            }

            return true;
        },

        showCardEntryConnector(index) {
            const layout = this.cardLayouts[index];

            if (layout.isCard && layout.positionInGroup !== 0) {
                return false;
            }

            return this.showSetConnector(index);
        },

        showPickerConnector(index) {
            return shouldShowPickerConnector({
                index,
                layouts: this.cardLayouts,
                showCardEntryConnector: (i) => this.showCardEntryConnector(i),
            });
        },

        showCardInsetPicker(cardCount) {
            return cardCount > 1;
        },

        updated(index, set) {
            this.update([...this.value.slice(0, index), set, ...this.value.slice(index + 1)]);
        },

        removed(set, index) {
            this.removeSetMeta(set._id);

            this.update([...this.value.slice(0, index), ...this.value.slice(index + 1)]);
        },

        sorted(value) {
            const byId = new Map(this.value.map((set) => [set._id, set]));
            const seen = new Set();
            const unique = [];

            for (const set of value) {
                if (seen.has(set._id)) {
                    continue;
                }

                seen.add(set._id);

                const existing = byId.get(set._id);

                if (!existing) {
                    return;
                }

                unique.push(existing);
            }

            if (unique.length === this.value.length) {
                this.update(unique);
                return;
            }

            const fromDom = this.sortedValueFromDom(byId);

            if (fromDom) {
                this.update(fromDom);
            }
        },

        moved(from, to) {
            if (from === to || to < 0 || to >= this.value.length) return;

            this.update(arrayMove(this.value, from, to));
        },

        addSet(handle, index) {
            this.loadingSet = handle;

            this.fetchSet(handle)
                .then(data => this._addSet(handle, index, data))
                .catch(() => this.$toast.error(__('Something went wrong')))
                .finally(() => this.loadingSet = null);
        },

        _addSet(handle, index, data) {
            const set = {
                ...JSON.parse(JSON.stringify(data.defaults)),
                _id: uniqid(),
                type: handle,
                enabled: true,
            };

            this.updateSetMeta(set._id, data.new);

            this.$nextTick(() => {
                this.update([...this.value.slice(0, index), set, ...this.value.slice(index)]);
                this.expandSet(set._id);
            });
        },

        async fetchSet(set) {
            return new Promise(async (resolve, reject) => {
                const field = this.replicatorFieldPath();
                const setCacheKey = `${field}.${set}`;
                const reference = this.publishContainer.reference;
                const token = this.publishContainer.blueprint.token;

				if (this.meta.new?.hasOwnProperty(set)) {
					let meta = this.meta.new[set];
					let defaults = this.meta.defaults[set];

					resolve({ new: meta, defaults });
					return;
				}

                if (this.setsCache[setCacheKey]) {
                    resolve(this.setsCache[setCacheKey]);
                    return;
                }

                this.$axios.post(cp_url('fieldtypes/replicator/set'), { token, reference, field, set })
                    .then(response => {
                        this.setsCache[setCacheKey] = response.data;
                        resolve(response.data);
                    })
                    .catch(error => reject(error));
            });
        },

        /**
         * Returns the path to the Replicator field, replacing any set indexes with handles.
         */
        replicatorFieldPath() {
            if (!this.fieldPathPrefix) {
                return this.handle;
            }

            return this.fieldPathKeys
                .map((key, index) => {
					if (['attrs', 'values'].includes(key)) return;

                    if (Number.isInteger(parseInt(key))) {
	                    let setValues =  data_get(this.publishContainer.values, this.fieldPathKeys.slice(0, index + 1).join('.'));

	                    return setValues.attrs?.values.type || setValues.type;
                    }

                    return key;
                })
                .filter((key) => key !== undefined)
                .concat(this.handle)
                .join('.');
        },

        duplicateSet(old_id) {
            if (!this.canAddSet) return;

            const index = this.value.findIndex((v) => v._id === old_id);
            const { values: set, meta } = this.duplicateValues(this.value[index], this.meta.existing[old_id]);

            this.updateSetMeta(set._id, meta);

            this.update([...this.value.slice(0, index + 1), set, ...this.value.slice(index + 1)]);

            this.expandSet(set._id);
        },

        collapseSet(id) {
            const collapsed = new Set(this.collapsed);

            this.cardGroupMemberIds(id).forEach((setId) => collapsed.add(setId));

            this.collapsed = [...collapsed];
        },

        expandSet(id) {
            const ids = this.cardGroupMemberIds(id);

            if (this.config.collapse === 'accordion') {
                this.collapsed = this.value.map((v) => v._id).filter((v) => !ids.includes(v));
                return;
            }

            this.collapsed = this.collapsed.filter((setId) => !ids.includes(setId));
        },

        collapseAll() {
            this.collapsed = this.value.map((v) => v._id);
        },

        expandAll() {
            this.collapsed = [];
        },

        toggleFullscreen() {
            this.fullScreenMode = !this.fullScreenMode;

            if (this.fullScreenMode) {
                this.escBinding = this.$keys.bindGlobal('esc', this.toggleFullscreen);
            } else {
                if (this.escBinding) {
                    this.escBinding.destroy();
                    this.escBinding = null;
                }
            }
        },

        blurred() {
            setTimeout(() => {
                if (!this.$el.contains(document.activeElement)) {
                    this.focused = false;
                }
            }, 1);
        },

        setHasError(id) {
            if (Object.keys(this.errorsById).length === 0) {
                return false;
            }

            return this.errorsById.hasOwnProperty(id) && this.errorsById[id].length > 0;
        },

        cardGroupMemberIds(id) {
            const index = this.value.findIndex((set) => set._id === id);

            if (index === -1) {
                return [id];
            }

            return getCardGroupMemberIds({
                index,
                value: this.value,
                layouts: this.cardLayouts,
                multiColumn: this.cardMultiColumnLayout,
                maxColumns: this.cardMaxColumns,
            });
        },

        sortedValueFromDom(byId) {
            const list = this.$refs.setList;

            if (!list) {
                return null;
            }

            const ordered = [...list.children]
                .map((element) => byId.get(element.dataset.setId))
                .filter(Boolean);

            if (ordered.length !== this.value.length) {
                return null;
            }

            return ordered;
        },

        observeCardLayoutContainer() {
            this.cardLayoutObserver?.disconnect();
            this.cardLayoutObserver = null;

            const root = this.$refs.setList;
            const panel = root?.closest('[data-ui-panel], [class*="container/panel"]');

            if (!panel) {
                this.cardMultiColumnLayout = false;
                return;
            }

            this.cardLayoutObserver = new ResizeObserver(([entry]) => {
                const width = entry.contentRect.width;

                this.cardMultiColumnLayout = width > CARD_MULTI_COLUMN_MIN_WIDTH;
                this.cardMaxColumns = width > CARD_THREE_COLUMN_MIN_WIDTH ? 3 : 2;
            });
            this.cardLayoutObserver.observe(panel);
        },
    },

    mounted() {
        this.$nextTick(() => this.observeCardLayoutContainer());
    },

    beforeUnmount() {
        this.cardLayoutObserver?.disconnect();
    },

    watch: {
        focused(focused, oldFocused) {
            if (focused === oldFocused) return;

            if (focused) return this.$emit('focus');

            setTimeout(() => {
                if (!this.$el.contains(document.activeElement)) {
                    this.$emit('blur');
                }
            }, 1);
        },

        fullScreenMode() {
            this.$nextTick(() => this.observeCardLayoutContainer());
        },

        collapsed: {
            deep: true,
            handler(collapsed) {
                this.updateMeta({ ...this.meta, collapsed: clone(collapsed) });
            },
        },

        loadingSet(loading) {
            this.$progress.loading('replicator-set', !!loading);
        },

        'publishContainer.errors': {
            immediate: true,
            handler(errors) {
                this.errorsById = Object.entries(errors).reduce((acc, [key, value]) => {
                    if (!key.startsWith(this.setFieldPathPrefix)) {
                        return acc;
                    }

                    const subKey = key.replace(`${this.setFieldPathPrefix}.`, '');
                    const setIndex = subKey.split('.').shift();
                    const setId = this.value[setIndex]?._id;

                    if (setId) {
                        acc[setId] = value;
                    }

                    return acc;
                }, {});
            },
        },
    },
};
</script>
