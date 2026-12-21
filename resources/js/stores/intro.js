import { defineStore } from 'pinia';

// Coordinates the grand-entrance overlay with the storefront grid so the
// product cascade waits until the intro lifts (instead of playing hidden
// behind the overlay).
export const useIntroStore = defineStore('intro', {
    state: () => ({ playing: false }),
    actions: {
        start() { this.playing = true; },
        end() { this.playing = false; },
    },
});
