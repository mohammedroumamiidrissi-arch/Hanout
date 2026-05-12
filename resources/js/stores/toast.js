import { defineStore } from 'pinia';

let nextId = 1;

export const useToastStore = defineStore('toast', {
    state: () => ({ items: [] }),

    actions: {
        push(message, type = 'info', timeout = 3500) {
            const id = nextId++;
            this.items.push({ id, message, type });
            setTimeout(() => this.dismiss(id), timeout);
        },
        success(msg) { this.push(msg, 'success'); },
        error(msg) { this.push(msg, 'error', 5000); },
        info(msg) { this.push(msg, 'info'); },
        dismiss(id) {
            this.items = this.items.filter((i) => i.id !== id);
        },
    },
});
