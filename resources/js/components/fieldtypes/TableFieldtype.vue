<template>
    <portal name="table-fullscreen" :disabled="!fullScreenMode" target-class="table-fieldtype">
        <div
            class="table-fieldtype-container"
            @keydown="fullscreenShortcut"
            :class="{ 'table-fullscreen bg-white dark:bg-gray-800': fullScreenMode }"
        >
            <publish-field-fullscreen-header
                v-if="fullScreenMode"
                :title="config.display"
                :field-actions="fieldActions"
                @close="toggleFullscreen"
            >
            </publish-field-fullscreen-header>

            <section ref="cells" :class="{ 'mt-14 p-4 dark:bg-gray-800': fullScreenMode }">
                <bubble-menu
                    v-if="editor && !isReadOnly && richTextButtons.length"
                    :editor="editor"
                    :append-to="() => $refs.cells"
                    :options="{ placement: 'top', offset: 10 }"
                >
                    <div class="bard-floating-toolbar">
                        <component
                            v-for="button in richTextButtons"
                            :key="button.name"
                            :is="button.component || 'BardToolbarButton'"
                            :button="button"
                            :active="buttonIsActive(button)"
                            :bard="linkHost"
                            :config="config"
                            :editor="editor"
                            variant="floating"
                        />
                    </div>
                </bubble-menu>

                <table class="table-contained" v-if="rowCount">
                    <thead v-if="showHeader">
                        <tr>
                            <th class="grid-drag-handle-header" v-if="!isReadOnly"></th>
                            <th v-for="(column, index) in columnCount" :key="index">
                                <div class="flex h-6 items-center justify-between">
                                    <span class="column-count">{{ index + 1 }}</span>
                                    <ui-button icon="x" variant="subtle" size="xs" round @click="confirmDeleteColumn(index)" :aria-label="__('Delete Column')" v-tooltip="__('Delete Column')" class="-me-1" />
                                </div>
                            </th>
                            <th class="row-controls" v-if="canDeleteRows"></th>
                        </tr>
                    </thead>

                    <sortable-list
                        v-model="data"
                        :vertical="true"
                        item-class="sortable-row"
                        handle-class="table-drag-handle"
                        :mirror="false"
                        @dragstart="$emit('focus')"
                        @dragend="$emit('blur')"
                    >
                        <tbody>
                            <tr class="sortable-row" v-for="(row, rowIndex) in data" :key="row._id">
                                <td class="table-drag-handle" v-if="!isReadOnly"></td>
                                <td v-for="(cell, cellIndex) in row.value.cells">
                                    <template v-if="richText">
                                        <div v-if="isActiveCell(row, cellIndex)" data-table-editor-host />
                                        <div
                                            v-else
                                            class="table-rich-text"
                                            :dir="contentDirection"
                                            :tabindex="isReadOnly ? null : 0"
                                            v-html="cellHtml(cell)"
                                            @mousedown="selectInCell(row, cellIndex, $event)"
                                            @focusin="!pointerSelecting && activateCell(row, cellIndex)"
                                            @click.prevent
                                            @dragstart.prevent
                                        />
                                    </template>
                                    <ui-input
                                        v-else
                                        v-model="row.value.cells[cellIndex]"
                                        :readonly="isReadOnly"
                                        :input-attrs="{ dir: contentDirection }"
                                    />
                                </td>
                                <td class="row-controls" v-if="canDeleteRows">
                                    <ui-button
                                        icon="x"
                                        variant="subtle"
                                        size="xs"
                                        round
                                        @click="confirmDeleteRow(rowIndex)"
                                        :aria-label="__('Delete Row')"
                                        v-tooltip="__('Delete Row')"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </sortable-list>
                </table>

                <div class="flex gap-2">
                    <ui-button @click="addRow" :disabled="atRowMax" v-if="canAddRows" :text="addRowButtonText" size="sm" />

                    <ui-button @click="addColumn" :disabled="atColumnMax" v-if="canAddColumns && showAddColumnControl" :text="__('Add Column')" size="sm" />
                </div>
            </section>

            <confirmation-modal
                :open="deletingRow !== false"
                :title="__('Delete Row')"
                :bodyText="__('Are you sure you want to delete this row?')"
                :buttonText="__('Delete')"
                :danger="true"
                @confirm="deleteRow(deletingRow)"
                @cancel="deleteCancelled"
            >
            </confirmation-modal>

            <confirmation-modal
                :open="deletingColumn !== false"
                :title="__('Delete Column')"
                :bodyText="__('Are you sure you want to delete this column?')"
                :buttonText="__('Delete')"
                :danger="true"
                @confirm="deleteColumn(deletingColumn)"
                @cancel="deleteCancelled"
            >
            </confirmation-modal>
        </div>
    </portal>
</template>

<script>
import Fieldtype from './Fieldtype.vue';
import { fullscreenActionTitle, toggleFullscreenOnShortcut, toggleKeepingFocus } from '@/util/fullscreenShortcut.js';
import { SortableList, SortableHelpers } from '../sortable/Sortable';
import { useContentDirection } from '@/composables/content-direction';
import { markRaw } from 'vue';
import { BubbleMenu } from '@tiptap/vue-3/menus';
import { createDocument, Editor } from '@tiptap/core';
import { EditorState, TextSelection } from '@tiptap/pm/state';
import Emitter from 'tiny-emitter';
import BardToolbarButton from './bard/ToolbarButton.vue';
import LinkToolbarButton from './bard/LinkToolbarButton.vue';
import { extensions, buttons, schema, sanitize, toText, cellString } from './table/richText';

export default {
    mixins: [Fieldtype, SortableHelpers],

    components: {
        SortableList,
        BubbleMenu,
        BardToolbarButton,
        LinkToolbarButton,
    },

    setup() {
        const { direction: contentDirection } = useContentDirection();

        return { contentDirection };
    },

    data: function () {
        return {
            data: this.arrayToSortable(this.value || []),
            deletingRow: false,
            deletingColumn: false,
            fullScreenMode: false,
            editor: null,
            activeCell: null,
            pointerSelecting: false,
            editorVersion: 0,
            escBinding: null,
        };
    },

    created() {
        this.sanitizedCells = new Map();
        // The parts of a Bard instance that the link toolbar uses. Entry and asset links need Bard's meta, so only URL, email, and phone links are offered.
        this.linkHost = { editor: null, events: new Emitter(), meta: { linkTypes: {}, linkData: {} }, updateMeta() {} };
    },

    beforeUnmount() {
        this.editor?.destroy();
        this.escBinding?.destroy();
    },

    watch: {
        // Esc leaves fullscreen. The newest binding wins, so a nested field in fullscreen closes first.
        fullScreenMode(fullScreenMode) {
            if (fullScreenMode) {
                this.escBinding = this.$keys.bindGlobal('esc', () => toggleKeepingFocus(() => (this.fullScreenMode = false)));
            } else {
                this.escBinding?.destroy();
                this.escBinding = null;
            }
        },

        data: {
            deep: true,
            handler(data) {
                this.updateDebounced(this.sortableToArray(data));
            },
        },

        value(value, oldValue) {
            if (JSON.stringify(value) == JSON.stringify(oldValue)) return;
            if (JSON.stringify(value) == JSON.stringify(this.sortableToArray(this.data))) return;
            this.activeCell = null;
            this.data = this.arrayToSortable(value);
        },

        // A field can turn read-only while a cell is being edited, such as when a field lock arrives.
        isReadOnly(readOnly) {
            this.editor?.setEditable(!readOnly, false);
            if (readOnly) this.activeCell = null;
        },

        schema() {
            this.sanitizedCells.clear();
        },
    },

    computed: {
        maxRows() {
            return this.config.max_rows || null;
        },

        maxColumns() {
            return this.config.max_columns || null;
        },

        rowCount() {
            return this.data.length;
        },

        columnCount() {
            return data_get(this, 'data.0.value.cells.length', 0);
        },

        atRowMax() {
            return this.maxRows ? this.rowCount >= this.maxRows : false;
        },

        atColumnMax() {
            return this.maxColumns ? this.columnCount >= this.maxColumns : false;
        },

        canAddRows() {
            return !this.isReadOnly;
        },

        canDeleteRows() {
            return !this.isReadOnly;
        },

        canAddColumns() {
            return !this.isReadOnly && this.rowCount > 0;
        },

        showAddColumnControl() {
            return this.config.show_add_column !== false;
        },

        canDeleteColumns() {
            return !this.isReadOnly && this.columnCount > 1;
        },

        addRowButtonText() {
            return this.config.add_row_text ? __(this.config.add_row_text) : __('Add Row');
        },

        showHeader() {
            return this.config.show_header !== false;
        },

        richText() {
            return this.config.rich_text === true;
        },

        buttonNames() {
            return this.config.buttons ?? [];
        },

        richTextButtons() {
            return buttons(this.buttonNames);
        },

        schema() {
            return schema(this.buttonNames);
        },

        replicatorPreview() {
            if (!this.showFieldPreviews) return;

            // Join all values with commas. Exclude any empties.
            return this.data
                .map((row) =>
                    row.value.cells
                        .map((cell) => (this.richText ? toText(cell) : cell))
                        .filter((cell) => !!cell)
                        .join(', '),
                )
                .filter((row) => !!row)
                .join(', ');
        },

        internalFieldActions() {
            return [
                {
                    title: fullscreenActionTitle(this.fullScreenMode),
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
        addRow() {
            this.data.push(
                this.newSortableValue({
                    cells: new Array(this.columnCount || 1),
                }),
            );
        },

        addColumn() {
            var rows = this.data.length;

            for (var i = 0; i < rows; i++) {
                this.data[i].value.cells.push('');
            }
        },

        confirmDeleteRow(index) {
            this.deletingRow = index;
        },

        confirmDeleteColumn(index) {
            this.deletingColumn = index;
        },

        cellHtml(html) {
            if (!this.sanitizedCells.has(html)) this.sanitizedCells.set(html, sanitize(html, this.schema));
            return this.sanitizedCells.get(html);
        },

        buttonIsActive(button) {
            this.editorVersion;
            return this.editor.isActive(button.activeName || button.name);
        },

        isActiveCell(row, cellIndex) {
            return this.activeCell?.rowId === row._id && this.activeCell.cellIndex === cellIndex;
        },

        // The browser selects text in the static cell as usual, so a click, drag, or double-click
        // works from the first press. On release, the editor takes over that selection.
        selectInCell(row, cellIndex, event) {
            if (this.isReadOnly || event.button > 0) return;
            const cell = event.currentTarget;
            this.pointerSelecting = true;

            window.addEventListener(
                'mouseup',
                () => {
                    this.pointerSelecting = false;
                    const selection = window.getSelection();
                    if (!selection.anchorNode) return this.activateCell(row, cellIndex);
                    this.activateCell(row, cellIndex, {
                        anchor: this.offsetInCell(cell, selection.anchorNode, selection.anchorOffset),
                        head: this.offsetInCell(cell, selection.focusNode, selection.focusOffset),
                    });
                },
                { once: true },
            );
        },

        // Counts what comes before a DOM point the way the editor counts positions: one per
        // character and one per line break. A point outside the cell clamps to its start or end.
        offsetInCell(cell, node, offset) {
            const range = document.createRange();
            range.selectNodeContents(cell);
            if (cell.contains(node)) {
                range.setEnd(node, offset);
            } else if (cell.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_PRECEDING) {
                return 0;
            }
            const before = range.cloneContents();
            return before.textContent.length + before.querySelectorAll('br').length;
        },

        // Every cell renders static HTML. The one editor moves into the cell being edited,
        // so a table of any size runs a single ProseMirror view.
        activateCell(row, cellIndex, selection = null) {
            if (this.isReadOnly) return;
            if (this.isActiveCell(row, cellIndex)) return;

            this.editor ??= this.createEditor();
            this.loadIntoEditor(row.value.cells[cellIndex]);
            this.activeCell = { rowId: row._id, cellIndex };

            this.$nextTick(() => {
                this.$refs.cells.querySelector('[data-table-editor-host]').appendChild(this.editor.options.element);
                // The cell holds only inline content, so a character offset is also an editor position.
                const state = this.editor.view.state;
                const size = state.doc.content.size;
                const { anchor, head } = selection ?? { anchor: size, head: size };
                this.editor.view.dispatch(
                    state.tr.setSelection(TextSelection.create(state.doc, Math.min(anchor, size), Math.min(head, size))),
                );
                this.editor.commands.focus();
            });
        },

        createEditor() {
            // The core editor, whose state always reads the live view. The toolbar re-renders through editorVersion.
            const editor = markRaw(new Editor({
                element: document.createElement('div'),
                editable: !this.isReadOnly,
                extensions: extensions(this.buttonNames, this.linkHost),
                editorProps: {
                    attributes: { class: 'table-rich-text', dir: this.contentDirection },
                    // The first click of a double or triple click lands on the static cell, so ProseMirror
                    // only sees the rest. The browser's click count still covers all of them.
                    handleDOMEvents: { mousedown: (view, event) => this.selectByClickCount(view, event) },
                },
                onUpdate: ({ editor }) => this.editorUpdated(editor.getHTML()),
                onTransaction: () => this.editorVersion++,
            }));
            this.linkHost.editor = editor;
            return editor;
        },

        selectByClickCount(view, event) {
            if (event.button !== 0 || event.detail < 2) return false;
            const { doc } = view.state;
            let from = 0;
            let to = doc.content.size;

            if (event.detail === 2) {
                const pos = view.posAtCoords({ left: event.clientX, top: event.clientY })?.pos;
                if (pos == null) return false;
                // One character per position, line breaks included, so string indexes are positions.
                const text = doc.textBetween(0, to, '\n', '\n');
                const isWord = (char) => /[\p{L}\p{N}_']/u.test(char ?? '');
                from = to = pos;
                while (isWord(text[from - 1])) from--;
                while (isWord(text[to])) to++;
            }

            event.preventDefault();
            view.dispatch(view.state.tr.setSelection(TextSelection.create(doc, from, to)));
            view.focus();
            return true;
        },

        // A fresh state per cell, so undo never brings back another cell's content.
        loadIntoEditor(html) {
            const state = EditorState.create({
                doc: createDocument(cellString(html), this.editor.schema),
                plugins: this.editor.view.state.plugins,
            });
            this.editor.view.updateState(state);
            this.editorVersion++;
        },

        editorUpdated(html) {
            const row = this.data.find((row) => row._id === this.activeCell?.rowId);
            if (row) row.value.cells[this.activeCell.cellIndex] = html;
        },

        deleteRow(index) {
            this.deletingRow = false;
            this.activeCell = null;

            this.data.splice(index, 1);
        },

        deleteColumn(index) {
            this.deletingColumn = false;
            this.activeCell = null;

            var rows = this.data.length;

            for (var i = 0; i < rows; i++) {
                this.data[i].value.cells.splice(index, 1);
            }
        },

        deleteCancelled() {
            this.deletingRow = false;
            this.deletingColumn = false;
        },

        fullscreenShortcut(e) {
            toggleFullscreenOnShortcut(e, this.config.fullscreen, this.toggleFullscreen);
        },

        toggleFullscreen() {
            this.fullScreenMode = !this.fullScreenMode;
        },
    },
};
</script>
