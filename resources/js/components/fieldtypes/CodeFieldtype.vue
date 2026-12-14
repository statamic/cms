<template>
    <CodeEditor
        ref="codeEditor"
        :color-mode="config.color_mode"
        :rulers="config.rulers"
        :disabled="config.disabled"
        :read-only="isReadOnly"
        :key-map="config.key_map"
        :tab-size="config.indent_size"
        :indent-type="config.indent_type"
        :line-numbers="config.line_numbers"
        :line-wrapping="config.line_wrapping"
        :allow-mode-selection="config.mode_selectable"
        :show-mode-label="config.show_mode_label"
        :mode="mode"
        :model-value="value.code"
        :placeholder="config.placeholder"
        :title="config.display"
        :field-actions="fieldActions"
        @keydown="keydown"
        @update:mode="modeUpdated"
        @update:model-value="codeUpdated"
    />
</template>

<script>
import Fieldtype from './Fieldtype.vue';
import { CodeEditor } from '@/components/ui';
import { fullscreenActionTitle, isFullscreenShortcut } from '@/util/fullscreenShortcut.js';

export default {
    mixins: [Fieldtype],

    components: { CodeEditor },

    data() {
        return {
            escBinding: null,
            fullScreenMode: false,
        };
    },

    computed: {
        mode() {
            return this.value.mode || this.config.mode;
        },

        replicatorPreview() {
            if (!this.showFieldPreviews) return;

            return this.value.code ? truncate(this.value.code, 60) : '';
        },

        internalFieldActions() {
            return [
                {
                    title: fullscreenActionTitle(this.fullScreenMode),
                    icon: ({ vm }) => (vm.$refs.codeEditor.fullScreenMode ? 'fullscreen-close' : 'fullscreen-open'),
                    quick: true,
                    visible: this.config.fullscreen,
                    visibleWhenReadOnly: true,
                    run: ({ vm }) => vm.toggleFullscreen(),
                },
            ];
        },
    },

    mounted() {
        // The editor owns fullscreen, so mirror it here for the action's title
        this.$watch(() => this.$refs.codeEditor.fullScreenMode, (fullScreenMode) => (this.fullScreenMode = fullScreenMode));
    },

    methods: {
        toggleFullscreen() {
            const wasFullscreen = this.$refs.codeEditor.fullScreenMode;
            this.$refs.codeEditor.toggleFullscreen();

            if (wasFullscreen) {
                if (this.escBinding) {
                    this.escBinding.destroy();
                    this.escBinding = null;
                }
            } else {
                this.escBinding = this.$keys.bindGlobal('esc', this.toggleFullscreen);
            }
        },

        keydown(e) {
            if (!isFullscreenShortcut(e)) return;

            if (this.config.fullscreen) {
                e.preventDefault();
                e.stopPropagation();
                this.toggleFullscreen();
            } else {
                // No line inserted here, and left to bubble so a field around this one can go fullscreen
                e.preventDefault();
            }
        },

        modeUpdated(mode) {
            this.updateDebounced({ code: this.value.code, mode });
        },

        codeUpdated(code) {
            this.updateDebounced({ code, mode: this.mode });
        },
    },
};
</script>
