import { expect, onTestFinished, test, vi } from 'vitest';
import { nextTick } from 'vue';
import { fullscreenActionTitle, isFullscreenShortcut, leaveFullscreenOnEsc, toggleFullscreenOnShortcut, unlessClosingMenu } from '@/util/fullscreenShortcut.js';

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
    onTestFinished(() => input.remove());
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
});

test('a field holding other fields puts the cursor back in an editor', async () => {
    const editor = document.body.appendChild(document.createElement('div'));
    onTestFinished(() => editor.remove());
    editor.setAttribute('contenteditable', 'true');
    editor.tabIndex = 0; // jsdom only focuses editable elements with a tabindex
    editor.textContent = 'hello world';
    const text = editor.firstChild;
    editor.focus();
    document.getSelection().setBaseAndExtent(text, 3, text, 5);
    const toggle = () => {
        document.body.appendChild(editor);
        document.getSelection().collapse(text, 0);
    };

    toggleFullscreenOnShortcut(key({ metaKey: true, cancelable: true }), true, toggle);
    await nextTick();

    const { anchorNode, anchorOffset, focusOffset } = document.getSelection();
    expect([anchorNode, anchorOffset, focusOffset]).toEqual([text, 3, 5]);
});

test('a field holding other fields still toggles from an input without a cursor', async () => {
    const input = document.body.appendChild(document.createElement('input'));
    onTestFinished(() => input.remove());
    input.type = 'number';
    input.focus();
    const toggle = vi.fn();

    toggleFullscreenOnShortcut(key({ metaKey: true, cancelable: true }), true, toggle);
    await nextTick();

    expect(toggle).toHaveBeenCalled();
    expect(document.activeElement).toBe(input);
});

test('the action title says how to leave fullscreen once in it', () => {
    expect(fullscreenActionTitle()).toBe('Fullscreen (Ctrl+Shift+Enter)');
    expect(fullscreenActionTitle(true)).toBe('Exit Fullscreen (Ctrl+Shift+Enter or Esc)');
});

test('Esc leaves fullscreen unless it is closing a menu or dropdown', () => {
    const leave = vi.fn();
    const menu = document.body.appendChild(document.createElement('div'));
    onTestFinished(() => menu.remove());
    menu.setAttribute('data-dismissable-layer', '');

    leaveFullscreenOnEsc(leave)();
    expect(leave).not.toHaveBeenCalled();

    menu.remove();
    leaveFullscreenOnEsc(leave)();
    expect(leave).toHaveBeenCalled();
});

test('Esc handlers wait while a menu or dropdown is open', () => {
    const callback = vi.fn();
    const menu = document.body.appendChild(document.createElement('div'));
    onTestFinished(() => menu.remove());
    menu.setAttribute('data-dismissable-layer', '');

    unlessClosingMenu(callback)();
    expect(callback).not.toHaveBeenCalled();

    menu.remove();
    unlessClosingMenu(callback)();
    expect(callback).toHaveBeenCalled();
});
