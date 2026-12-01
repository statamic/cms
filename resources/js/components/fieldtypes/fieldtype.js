import debounce from '@/util/debounce.js';
import mixin from './Fieldtype.vue';
import emits from './emits.js';
import props from './props.js';
import { UPDATE_DEBOUNCE_MS } from './constants';
import { computed, ref, watch } from 'vue';
import FieldAction from '@/components/field-actions/FieldAction.js';
import toFieldActions from '@/components/field-actions/toFieldActions.js';
import { injectPublishContext } from "@ui";

const use = function(emit, props) {
    const { container } = injectPublishContext() ?? {};

    const name = computed(() => {
        if (props.namePrefix) {
            return `${props.namePrefix}[${props.handle}]`;
        }

        return props.handle;
    });

    const isReadOnly = computed(() => {
        return (
            props.readOnly ||
            props.config.visibility === 'read_only' ||
            props.config.visibility === 'computed' ||
            props.config.read_only === true ||
            false
        );
    });

    const customReplicatorPreview = ref(null);

    const replicatorPreview = computed(() => {
        if (!props.showFieldPreviews) return;

        if (customReplicatorPreview.value) return customReplicatorPreview.value.value;

        return props.value;
    });

    function defineReplicatorPreview(definition) {
        customReplicatorPreview.value = computed(definition);
    }

    watch(replicatorPreview, (text) => {
        if (!props.showFieldPreviews) return;

        emit('replicator-preview-updated', text);
    }, { immediate: true });

    const fieldPathKeys = computed(() => {
        const prefix = props.fieldPathPrefix || props.handle;

        return prefix.split('.');
    });

    const update = (value) => {
        emit('update:value', value);
    };

    const updateDebounced = debounce(function (value) {
        update(value);
    }, UPDATE_DEBOUNCE_MS);

    const updateMeta = (value) => {
        emit('update:meta', value);
    };

    const fieldActionPayload = computed(() => ({
        fieldPathPrefix: props.fieldPathPrefix,
        handle: props.handle,
        value: props.value,
        config: props.config,
        meta: props.meta,
        update,
        updateMeta,
        isReadOnly: isReadOnly.value,
        container,
    }));

    const internalFieldActions = ref([]);

    const defineFieldActions = (actions) => internalFieldActions.value = actions;

    const fieldActions = computed(() => {
        return toFieldActions(
            `${props.config.type}-fieldtype`,
            fieldActionPayload.value,
            internalFieldActions.value,
        );
    });

    const expose = {
        handle: props.handle,
        name,
        fieldActions,
        replicatorPreview,
    };

    return {
        name,
        isReadOnly,
        replicatorPreview,
        defineReplicatorPreview,
        fieldPathKeys,
        defineFieldActions,
        fieldActions,
        update,
        updateDebounced,
        updateMeta,
        expose,
    };
}

export default {
    use,
    emits,
    props,
    mixin
};
