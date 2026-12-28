import Vue from 'vue';

// Underscore captures Date.now when the module loads.
jest.useFakeTimers();
const SyncsEditorContent = require('../components/fieldtypes/bard/SyncsEditorContent').default;

afterAll(() => jest.useRealTimers());

it('keeps pending changes in two Bard fields edited within the same debounce interval', async () => {
    const Bard = Vue.extend({
        mixins: [SyncsEditorContent],
        data: () => ({ mounted: true, json: [] }),
        methods: {
            update(value) {
                this.$emit('input', value);
            },
        },
    });
    const nested = new Bard();
    const parent = new Bard();
    const pasted = jest.fn();
    const edited = jest.fn();
    nested.$on('input', pasted);
    parent.$on('input', edited);

    nested.json = [{ type: 'paragraph' }];
    await Vue.nextTick();
    parent.json = [{ type: 'heading' }];
    await Vue.nextTick();
    jest.advanceTimersByTime(150);

    expect(pasted).toHaveBeenCalledWith(nested.json);
    expect(edited).toHaveBeenCalledWith(parent.json);

    nested.$destroy();
    parent.$destroy();
});
