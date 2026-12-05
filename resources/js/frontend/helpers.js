import FieldConditions from './components/FieldConditions.js';
import Passkeys from './components/Passkeys.js';

class Statamic {
    constructor() {
        this.$conditions = new FieldConditions();
        this.$passkeys = new Passkeys();
    }
}

window.Statamic = new Statamic();

// Alpine's CSP build can't see window globals, and refuses to return any value that is one,
// so the $statamic magic exposes a copy rather than window.Statamic itself.
const magic = { ...window.Statamic };
const registerAlpineMagic = () => window.Alpine?.magic('statamic', () => magic);

registerAlpineMagic();
document.addEventListener('alpine:init', registerAlpineMagic);
