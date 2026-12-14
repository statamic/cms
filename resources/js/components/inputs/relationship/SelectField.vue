<template>
    <Combobox
        searchable
        :disabled="config.disabled"
        :ignore-filter="typeahead"
        :max-selections="maxSelections"
        :model-value="items.map((item) => item.id)"
        :multiple
        :options="comboboxOptions"
        :placeholder="__(config.placeholder) || __('Choose...')"
        :read-only="readOnly"
        :taggable="isTaggable"
        :close-on-select="isTaggable"
        :search-keys="searchKeys"
        option-label="title"
        option-value="id"
        @update:modelValue="itemsSelected"
        @search="search"
    >
        <template #option="{ title, hint, status, create }">
            <div class="flex w-full text-left items-center gap-2">
                <StatusIndicator v-if="status" :status="status" />
                <div v-if="create" class="truncate grow">{{ __('Add ":value"', { value: title }) }}</div>
                <div v-else v-text="title" class="truncate grow" />
                <ui-badge v-if="hint" size="sm" :text="hint" />
            </div>
        </template>
        <template #no-options>
            <div v-text="noOptionsText" />
        </template>
        <template #selected-option>
            <span v-if="items.length === 1" v-text="items[0].title" class="truncate"></span>
        </template>
        <template #selected-options>
            <!-- We don't want to display the selected options here. The RelationshipInput component does that for us. -->
            <div></div>
        </template>
    </Combobox>
</template>

<script>
import { Combobox, StatusIndicator } from '@/components/ui';
import { router } from '@inertiajs/vue3';
import axios from 'axios';

const optionsCache = new Map();
const inFlightRequests = new Map();

router.on('before', () => optionsCache.clear());
window.addEventListener('popstate', () => optionsCache.clear());

function detachFromInFlightRequest(component) {
    const entry = component._activeRequest;
    if (!entry) return;
    component._activeRequest = null;
    entry.subscribers--;
    if (entry.subscribers > 0) return;
    entry.controller.abort();
    if (inFlightRequests.get(entry.cacheKey) === entry) {
        inFlightRequests.delete(entry.cacheKey);
    }
}

export default {
    components: {
        StatusIndicator,
        Combobox,
    },

    props: {
        items: Array,
        url: String,
        typeahead: Boolean,
        multiple: Boolean,
        taggable: Boolean,
        maxSelections: Number,
        config: Object,
        readOnly: Boolean,
        site: String,
    },

    data() {
        return {
            requested: false,
            options: [],
            abortController: null,
            removeNavigationListener: null,
        };
    },

    emits: ['input'],

    computed: {
        isTaggable() {
            if (data_get(this.config, 'create') === false) return false;

            return this.taggable;
        },

        parameters() {
            return {
                site: this.site,
                paginate: false,
                columns: 'title,id',
            };
        },

        // The `users` fieldtype falls back to displaying a user's email as their title when
        // they have no name, but doesn't show it otherwise, so it needs to be searchable too.
        searchKeys() {
            return this.config.type === 'users' ? ['title', 'email'] : null;
        },

	    cacheKey() {
			return JSON.stringify({ ...this.parameters, url: this.url });
	    },

        comboboxOptions() {
            // Combobox resolves the selected label from this list, so a selected item missing
            // from it (e.g. a just-created term) would otherwise display as its raw id.
            const missing = this.items.filter((item) => !this.options.some((option) => option.id === item.id));

            return [...this.options, ...missing];
        },

        noOptionsText() {
            return this.typeahead && !this.requested ? __('Start typing to search.') : __('No options to choose from.');
        },
    },

    created() {
        if (!this.typeahead) this.loadOptions();

        this.removeNavigationListener = router.on('before', () => {
            detachFromInFlightRequest(this);
            if (this.abortController) this.abortController.abort();
        });
    },

    beforeUnmount() {
        detachFromInFlightRequest(this);
        if (this.abortController) this.abortController.abort();
        if (this.removeNavigationListener) this.removeNavigationListener();
    },

    watch: {
        cacheKey(cacheKey, previousCacheKey) {
            optionsCache.delete(previousCacheKey);

            if (!this.typeahead) this.loadOptions();
        },

        items(items) {
            if (this.typeahead || !this.requested) return;

            if (items.some((item) => !this.options.some((option) => option.id === item.id))) {
                optionsCache.delete(this.cacheKey);
            }
        },
    },

    methods: {
        loadOptions() {
            detachFromInFlightRequest(this);

            const cacheKey = this.cacheKey;

            if (optionsCache.has(cacheKey)) {
                this.options = optionsCache.get(cacheKey);
                this.requested = true;
                return;
            }

            let entry = inFlightRequests.get(cacheKey);

            if (!entry) {
                const controller = new AbortController();
                entry = { cacheKey, controller, subscribers: 0 };
                entry.promise = this.$axios
                    .get(this.url, { params: this.parameters, signal: controller.signal })
                    .then((response) => {
                        optionsCache.set(cacheKey, response.data.data);
                        return response;
                    })
                    .finally(() => {
                        if (inFlightRequests.get(cacheKey) === entry) {
                            inFlightRequests.delete(cacheKey);
                        }
                    });
                inFlightRequests.set(cacheKey, entry);
            }

            entry.subscribers++;
            this._activeRequest = entry;

            entry.promise
                .then((response) => {
                    if (this._activeRequest !== entry) return;
                    this.options = response.data.data;
                    this.requested = true;
                })
                .catch((e) => {
                    if (axios.isCancel(e)) return;
                    if (this._activeRequest !== entry) return;
                    throw e;
                });
        },

        search(search, loading) {
            if (!this.typeahead) return;

            loading(true);

            if (this.abortController) this.abortController.abort();
            this.abortController = new AbortController();

            this.$axios
                .get(this.url, { params: { ...this.parameters, search }, signal: this.abortController.signal })
                .then((response) => {
                    this.options = response.data.data;
                    this.requested = true;
                })
                .catch((e) => {
                    if (axios.isCancel(e)) return;
                    throw e;
                })
                .finally(() => loading(false));
        },

        itemsSelected(items) {
            if (!this.multiple) {
                items = items === null ? [] : [items];
            }

            items = items.map((id) => {
                let option = this.options.find((option) => option.id === id);
                let existing = this.items.find((item) => item.id === id);

                return existing || option || { id: id, title: id, editable: false };
            });

            this.$emit('input', items);
        },
    },
};
</script>
