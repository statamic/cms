import { afterEach, expect, test, vi } from 'vitest';
import heightAsCssVariable from '@/util/height-as-css-variable.js';

let callback;
const disconnect = vi.fn();

vi.stubGlobal(
    'ResizeObserver',
    class {
        constructor(cb) {
            callback = cb;
        }
        observe() {}
        disconnect() {
            disconnect();
        }
    },
);

afterEach(() => disconnect.mockClear());

test('it writes the rounded height to the variable on the target', () => {
    const el = document.createElement('div');
    const target = document.createElement('table');

    heightAsCssVariable(el, () => target, '--grid-header-height');
    callback([{ borderBoxSize: [{ blockSize: 56.6 }] }]);

    expect(target.style.getPropertyValue('--grid-header-height')).toBe('57px');
});

test('the returned function stops watching', () => {
    const stop = heightAsCssVariable(document.createElement('div'), () => null, '--x');

    stop();

    expect(disconnect).toHaveBeenCalledOnce();
});
