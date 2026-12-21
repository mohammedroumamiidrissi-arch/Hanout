import { defineStore } from 'pinia';
import api from '../api';

// Keep the <meta name="whatsapp-number"> tag in sync with the admin-managed
// number so all existing checkout code (services/whatsapp.js, JSON-LD) uses it
// without changes. Falls back to the .env value baked into the tag at load.
function syncWhatsAppMeta(number) {
    if (!number) return;
    let meta = document.querySelector('meta[name="whatsapp-number"]');
    if (!meta) {
        meta = document.createElement('meta');
        meta.setAttribute('name', 'whatsapp-number');
        document.head.appendChild(meta);
    }
    meta.setAttribute('content', number);
}

export const useSettingsStore = defineStore('settings', {
    state: () => ({
        whatsapp_number: '',
        facebook_url: '',
        instagram_url: '',
        loaded: false,
    }),

    actions: {
        async fetch() {
            try {
                const { data } = await api.get('/settings');
                this.whatsapp_number = data.whatsapp_number || '';
                this.facebook_url = data.facebook_url || '';
                this.instagram_url = data.instagram_url || '';
                syncWhatsAppMeta(this.whatsapp_number);
            } catch {
                // silent — these are optional
            } finally {
                this.loaded = true;
            }
        },
    },
});
