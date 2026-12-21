import { defineStore } from 'pinia';
import api from '../api';

let pollHandle = null;

export const useOrdersStore = defineStore('orders', {
    state: () => ({
        items: [],          // pending orders
        count: 0,           // pending count (for the badge)
        loading: false,
        busyId: null,       // order id currently being confirmed/cancelled
        isOpen: false,      // sidebar open?
        lastUpdated: null,
    }),

    getters: {
        hasPending: (s) => s.count > 0,
    },

    actions: {
        async fetch() {
            this.loading = true;
            try {
                const { data } = await api.get('/admin/orders', { params: { status: 'pending' } });
                this.items = data.data ?? [];
                this.count = data.pending_count ?? this.items.length;
                this.lastUpdated = new Date();
            } catch {
                // silent — caller may not be authed yet
            } finally {
                this.loading = false;
            }
        },

        async confirm(id) {
            this.busyId = id;
            try {
                const { data } = await api.post(`/admin/orders/${id}/confirm`);
                this.items = this.items.filter((o) => o.id !== id);
                this.count = data.pending_count ?? this.items.length;
                return true;
            } catch {
                return false;
            } finally {
                this.busyId = null;
            }
        },

        async cancel(id) {
            this.busyId = id;
            try {
                const { data } = await api.post(`/admin/orders/${id}/cancel`);
                this.items = this.items.filter((o) => o.id !== id);
                this.count = data.pending_count ?? this.items.length;
                return true;
            } catch {
                return false;
            } finally {
                this.busyId = null;
            }
        },

        open() { this.isOpen = true; this.fetch(); },
        close() { this.isOpen = false; },
        toggle() { this.isOpen ? this.close() : this.open(); },

        startPolling(intervalMs = 30000) {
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
