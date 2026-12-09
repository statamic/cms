<template>
    <table class="grid-table" :class="{ 'mb-4': rows.length > 0 }" v-if="rows.length > 0">
        <thead>
            <tr :ref="observeHeader">
                <th class="w-3" v-if="grid.isReorderable"></th>
                <grid-header-cell v-for="field in fields" :key="field.handle" :field="field" />
                <th class="grid-row-controls row-controls"></th>
            </tr>
        </thead>
        <sortable-list
            :model-value="rows"
            :vertical="true"
            :item-class="sortableItemClass"
            :handle-class="sortableHandleClass"
            :distance="pointerDragThreshold"
            append-to="body"
            @dragstart="$emit('focus')"
            @dragend="$emit('blur')"
            @update:model-value="(rows) => $emit('sorted', rows)"
            v-slot="{}"
        >
            <tbody>
                <grid-row
                    v-for="(row, index) in rows"
                    :key="`row-${row._id}`"
                    :index="index"
                    :fields="fields"
                    :values="row"
                    :meta="meta[row._id]"
                    :name="name"
                    :field-path-prefix="fieldPathPrefix"
                    :meta-path-prefix="metaPathPrefix"
                    :can-delete="canDeleteRows"
                    :can-add-rows="canAddRows"
                    :total-rows="rows.length"
                    :has-error="rowHasError(row._id)"
                    :read-only
                    @updated="(row, value) => $emit('updated', row, value)"
                    @meta-updated="$emit('meta-updated', row._id, $event)"
                    @duplicate="(row) => $emit('duplicate', row)"
                    @removed="(row) => $emit('removed', row)"
                    @moved="(from, to) => $emit('moved', from, to)"
                    @focus="$emit('focus')"
                    @blur="$emit('blur')"
                />
            </tbody>
        </sortable-list>
    </table>
</template>

<script>
import View from './View.vue';
import GridRow from './Row.vue';
import GridHeaderCell from './HeaderCell.vue';
import { SortableList, POINTER_DRAG_THRESHOLD } from '../../sortable/Sortable';

export default {
    mixins: [View],

    components: {
        GridRow,
        GridHeaderCell,
        SortableList,
    },

    beforeUnmount() {
        this.headerObserver?.disconnect();
    },

    methods: {
        // Row toolbars stick under the header, so the CSS needs its height when labels wrap.
        // Set straight on the table so a resize doesn't re-render the Grid.
        observeHeader(el) {
            if (el === this.headerEl) return;
            this.headerObserver?.disconnect();
            this.headerEl = el;
            if (!el) return;
            this.headerObserver = new ResizeObserver(([entry]) => {
                el.closest('table').style.setProperty('--grid-header-height', `${Math.round(entry.borderBoxSize[0].blockSize)}px`);
            });
            this.headerObserver.observe(el);
        },
    },

    setup() {
        return { pointerDragThreshold: POINTER_DRAG_THRESHOLD };
    },
};
</script>
