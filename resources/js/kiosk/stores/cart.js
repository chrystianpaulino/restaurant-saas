import { defineStore } from 'pinia';

export const useCartStore = defineStore('cart', {
    state: () => ({
        items: [],
        orderType: null,     // 'dine_in' | 'takeaway'
        customerName: '',
        notes: '',
    }),

    getters: {
        totalItems: (state) => state.items.reduce((sum, i) => sum + i.quantity, 0),
        totalAmount: (state) => state.items.reduce((sum, i) => sum + i.price * i.quantity, 0),
        estimatedWait: (state) => state.items.length
            ? Math.max(...state.items.map(i => i.preparation_time))
            : 0,
        isEmpty: (state) => state.items.length === 0,
    },

    actions: {
        addItem(product) {
            const existing = this.items.find(i => i.id === product.id);
            if (existing) {
                existing.quantity++;
            } else {
                this.items.push({ ...product, quantity: 1 });
            }
        },
        removeItem(productId) {
            const idx = this.items.findIndex(i => i.id === productId);
            if (idx !== -1) {
                if (this.items[idx].quantity > 1) {
                    this.items[idx].quantity--;
                } else {
                    this.items.splice(idx, 1);
                }
            }
        },
        clear() {
            this.items = [];
            this.orderType = null;
            this.customerName = '';
            this.notes = '';
        },
        setOrderType(type) { this.orderType = type; },
        setCustomerName(name) { this.customerName = name; },
        setNotes(notes) { this.notes = notes; },
    },
});
