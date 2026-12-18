import { nextTick } from 'vue';
import { __ } from '@/bootstrap/globals.js';
import shortcutLabel from '@/util/shortcutLabel.js';

const fullscreenShortcut = 'mod+shift+enter';

export function isFullscreenShortcut(e) {
    return (e.metaKey || e.ctrlKey) && e.shiftKey && !e.altKey && e.key === 'Enter';
}

export function fullscreenActionTitle(isFullscreen = false) {
    const shortcut = shortcutLabel(fullscreenShortcut);

    return isFullscreen ? __('Exit Fullscreen (:shortcut or Esc)', { shortcut }) : __('Fullscreen (:shortcut)', { shortcut });
}

// For fields holding other fields. The innermost field with fullscreen takes the shortcut and stops it there,
// so the fields around it don't toggle too.
export function toggleFullscreenOnShortcut(e, enabled, toggle) {
    if (!enabled || !isFullscreenShortcut(e)) return;

    e.preventDefault();
    e.stopPropagation();
    toggleKeepingFocus(toggle);
}

// Esc that closes a menu or dropdown inside the field leaves fullscreen alone
export function unlessClosingMenu(callback) {
    return () => {
        if (document.querySelector('[data-dismissable-layer]')) return;
        callback();
    };
}

export function leaveFullscreenOnEsc(leave) {
    return unlessClosingMenu(() => toggleKeepingFocus(leave));
}

// Moving in or out of the fullscreen portal drops focus and the cursor, so put them back
export function toggleKeepingFocus(toggle) {
    const focused = document.activeElement;
    const restoreCursor = rememberCursor(focused);
    toggle();

    nextTick(() => {
        if (!focused?.isConnected) return;
        if (document.activeElement !== focused) focused.focus({ preventScroll: true });

        try {
            restoreCursor();
        } catch {
            // The editor rewrote its text in the meantime, so the saved position no longer exists
        }
    });
}

// The cursor in an input, or in an editable element such as a nested Markdown or Bard editor
function rememberCursor(el) {
    if (el && 'selectionStart' in el && el.selectionStart !== null) {
        const { selectionStart, selectionEnd, selectionDirection } = el;
        return () => el.setSelectionRange(selectionStart, selectionEnd, selectionDirection);
    }

    const { anchorNode, anchorOffset, focusNode, focusOffset } = document.getSelection();
    if (!el?.closest('[contenteditable]:not([contenteditable="false"])') || !el.contains(anchorNode)) return () => {};

    return () => document.getSelection().setBaseAndExtent(anchorNode, anchorOffset, focusNode, focusOffset);
}
