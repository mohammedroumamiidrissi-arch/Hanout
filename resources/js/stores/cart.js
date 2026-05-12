import { defineStore } from 'pinia';

const STORAGE_KEY = 'hanout_cart_v2'; // bumped: shape now supports offer lines

function loadInitial() {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        return raw ? JSON.parse(raw) : [];
    } catch {
        return [];
    }
}

// Cart line shape:
//   Product:  { type: 'product', id, name, price, image, stock, quantity }
//   Offer:    { type: 'offer',   id: 'offer-{id}', offerId, name, price, image,
//                                 quantity, bundle_items: [{id,name,quantity}],
//                                 original_price (optional) }
// Total is always: sum(line.price * line.quantity).

export const useCartStore = defineStore('cart', {
    state: () => ({
        items: loadInitial(),
        isOpen: false,
    }),

    getters: {
        count: (s) => s.items.reduce((n, i) => n + i.quantity, 0),
        total: (s) =>
            s.items.reduce((sum, i) => sum + Number(i.price) * i.quantity, 0),
        isEmpty: (s) => s.items.length === 0,
        savings: (s) =>
            s.items.reduce((sum, i) => {
                if (i.type !== 'offer' || !i.original_price) return sum;
                return sum + Math.max(0, (Number(i.original_price) - Number(i.price))) * i.quantity;
            }, 0),
    },

    actions: {
        persist() {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(this.items));
        },

        open() { this.isOpen = true; },
        close() { this.isOpen = false; },
        toggle() { this.isOpen = !this.isOpen; },

        add(product, quantity = 1) {
            const lineId = product.id;
            const existing = this.items.find((i) => i.type === 'product' && i.id === lineId);
            const stock = Number(product.stock ?? 0);

            if (existing) {
                existing.quantity = stock
                    ? Math.min(existing.quantity + quantity, stock)
                    : existing.quantity + quantity;
            } else {
                this.items.push({
                    type: 'product',
                    id: lineId,
                    name: product.name,
                    price: Number(product.price),
                    image: product.image_url || product.image,
                    stock,
                    quantity: stock ? Math.min(quantity, stock) : quantity,
                });
            }
            this.persist();
        },

        /**
         * Add an offer as a single bundled line at the offer's price.
         * If the same offer is already in the cart, just increment quantity.
         */
        addOffer(offer, quantity = 1) {
            const lineId = `offer-${offer.id}`;
            const existing = this.items.find((i) => i.type === 'offer' && i.id === lineId);

            if (existing) {
                existing.quantity += quantity;
            } else {
                this.items.push({
                    type: 'offer',
                    id: lineId,
                    offerId: offer.id,
                    name: offer.title,
                    price: Number(offer.price),
                    original_price: offer.original_price ? Number(offer.original_price) : null,
                    image: offer.image_url || offer.image,
                    quantity,
                    bundle_items: (offer.expanded_items || []).map((line) => ({
                        id: line.id,
                        name: line.name,
                        quantity: line.quantity,
                    })),
                });
            }
            this.persist();
        },

        remove(id) {
            this.items = this.items.filter((i) => i.id !== id);
            this.persist();
        },

        setQuantity(id, qty) {
            const item = this.items.find((i) => i.id === id);
            if (!item) return;
            const next = Math.max(1, Math.min(Number(qty) || 1, item.stock || qty));
            item.quantity = next;
            this.persist();
        },

        increment(id) {
            const item = this.items.find((i) => i.id === id);
            if (!item) return;
            if (item.type === 'offer' || !item.stock || item.quantity < item.stock) {
                item.quantity += 1;
                this.persist();
            }
        },

        decrement(id) {
            const item = this.items.find((i) => i.id === id);
            if (!item) return;
            if (item.quantity <= 1) {
                this.remove(id);
                return;
            }
            item.quantity -= 1;
            this.persist();
        },

        clear() {
            this.items = [];
            this.persist();
        },
    },
});
