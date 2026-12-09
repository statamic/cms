import { config } from '@vue/test-utils';

config.global.directives = {
    tooltip: () => {},
};

config.global.mocks = {
    __: (key) => key,
};

// Script setup / composables call `__` as a global, not via component mocks.
globalThis.__ = (key) => key;

// jsdom has no ResizeObserver; components that measure themselves only need it to exist
globalThis.ResizeObserver ??= class {
    observe() {}
    unobserve() {}
    disconnect() {}
};
