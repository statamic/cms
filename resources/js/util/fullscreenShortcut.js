import { nextTick } from 'vue';
import { __ } from '@/bootstrap/globals.js';
import shortcutLabel from '@/util/shortcutLabel.js';

const fullscreenShortcut = 'mod+shift+enter';

export function isFullscreenShortcut(e) {
    return (e.metaKey || e.ctrlKey) && e.shiftKey && !e.altKey && e.key === 'Enter';
}

export function fullscreenActionTitle() {
    return __('Fullscreen (:shortcut)', { shortcut: shortcutLabel(fullscreenShortcut) });
}

// For fields holding other fields. The innermost field with fullscreen takes the shortcut and stops it there,
// so the fields around it don't toggle too.
export function toggleFullscreenOnShortcut(e, enabled, toggle) {
    if (!enabled || !isFullscreenShortcut(e)) return;

    e.preventDefault();
    e.stopPropagation();
    const focused = document.activeElement;
    toggle();

    // Moving in or out of the fullscreen portal drops focus, so put it back where it was
    nextTick(() => {
        if (focused?.isConnected && document.activeElement !== focused) focused.focus({ preventScroll: true });
    });
}
