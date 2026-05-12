import { defineStore } from 'pinia';
import api from '../api';

let pollHandle = null;

export const useNotificationStore = defineStore('notifications', {
    state: () => ({
        threshold: 10,
        count: 0,
        outOfStock: 0,
        items: [],
        loading: false,
        lastUpdated: null,
    }),

    getters: {
        hasAlerts: (s) => s.count > 0,
    },

    actions: {
        async fetch() {
            this.loading = true;
            try {
                const { data } = await api.get('/admin/notifications/low-stock');
                this.threshold = data.threshold;
                this.count = data.count;
                this.outOfStock = data.out_of_stock;
                this.items = data.items;
                this.lastUpdated = new Date();
            } catch {
                // silent — caller may not be authed yet
            } finally {
                this.loading = false;
            }
        },

        startPolling(intervalMs = 60000) {
            this.stopPolling();
            this.fetch();
            pollHandle = setInterval(() => this.fetch(), intervalMs);
        },

        stopPolling() {
            if (pollHandle) {
                clearInterval(pollHandle);
                pollHandle = null;
            }
        },
    },
});
