import { expect, test, vi } from 'vitest';
import { nextTick } from 'vue';
import { isFullscreenShortcut, toggleFullscreenOnShortcut } from '@/util/fullscreenShortcut.js';

const key = (init) => new KeyboardEvent('keydown', { key: 'Enter', shiftKey: true, ...init });

test('matches Cmd or Ctrl with Shift and Enter', () => {
    expect(isFullscreenShortcut(key({ metaKey: true }))).toBe(true);
    expect(isFullscreenShortcut(key({ ctrlKey: true }))).toBe(true);
});

test('ignores other combinations', () => {
    expect(isFullscreenShortcut(key({}))).toBe(false);
    expect(isFullscreenShortcut(key({ metaKey: true, shiftKey: false }))).toBe(false);
    expect(isFullscreenShortcut(key({ metaKey: true, altKey: true }))).toBe(false);
    expect(isFullscreenShortcut(key({ metaKey: true, key: 'F' }))).toBe(false);
});

test('a field holding other fields toggles on the shortcut and keeps focus', async () => {
    const input = document.body.appendChild(document.createElement('input'));
    input.focus();
    const toggle = vi.fn(() => document.body.focus());
    const event = key({ metaKey: true, cancelable: true });

    toggleFullscreenOnShortcut(event, true, toggle);
    await nextTick();

    expect(toggle).toHaveBeenCalled();
    expect(event.defaultPrevented).toBe(true);
    expect(document.activeElement).toBe(input);
    input.remove();
});

test('a field holding other fields stops the shortcut reaching the fields around it', () => {
    const event = key({ metaKey: true, cancelable: true });
    const stopPropagation = vi.spyOn(event, 'stopPropagation');

    toggleFullscreenOnShortcut(event, true, vi.fn());

    expect(stopPropagation).toHaveBeenCalled();
});

test('a field holding other fields ignores the shortcut when fullscreen is turned off', () => {
    const toggle = vi.fn();

    toggleFullscreenOnShortcut(key({ metaKey: true, cancelable: true }), false, toggle);

    expect(toggle).not.toHaveBeenCalled();
});

test('a field holding other fields puts the cursor back in an input', async () => {
    const input = document.body.appendChild(document.createElement('input'));
    input.value = 'hello world';
    input.focus();
    input.setSelectionRange(3, 5);
    const toggle = () => {
        document.body.appendChild(input); // moved, as the fullscreen portal does
        input.setSelectionRange(0, 0);
    };

    toggleFullscreenOnShortcut(key({ metaKey: true, cancelable: true }), true, toggle);
    await nextTick();

    expect(document.activeElement).toBe(input);
    expect([input.selectionStart, input.selectionEnd]).toEqual([3, 5]);
    input.remove();
});
