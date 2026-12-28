import _ from 'underscore';

export default {
    created() {
        this.updateEditorContent = _.debounce(value => this.update(value), 150);
    },

    beforeDestroy() {
        this.updateEditorContent.cancel();
    },

    watch: {
        json(json, oldJson) {
            if (!this.mounted) return;
            if (JSON.stringify(json) === JSON.stringify(oldJson)) return;

            this.updateEditorContent(json);
        },
    },
};
