import _ from 'underscore';

export default {
    created() {
        this.updateDebounced = _.debounce(value => this.update(value), 150);
    },

    beforeDestroy() {
        this.updateDebounced.cancel();
    },

    watch: {
        json(json, oldJson) {
            if (!this.mounted) return;
            if (JSON.stringify(json) === JSON.stringify(oldJson)) return;

            this.updateDebounced(json);
        },

        value(value) {
            const oldContent = this.editor.getJSON();
            const content = this.valueToContent(value);

            if (JSON.stringify(content) !== JSON.stringify(oldContent)) {
                // ProseMirror would look up the dragged node in the empty document.
                if (this.editor.view.dragging?.node) this.editor.view.dragging = null;

                this.editor.commands.clearContent();
                this.editor.commands.setContent(content, true);
            }
        },
    },
};
