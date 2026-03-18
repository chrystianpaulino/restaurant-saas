import { defineStore } from 'pinia';
import api from '../../shared/api.js';

export const useOrderStore = defineStore('order', {
    state: () => ({
        currentOrder: null,
        paymentStatus: null,
        pixQrCode: null,
        pixCode: null,
        isOnline: true,
        isLoading: false,
        error: null,
        pollInterval: null,
    }),

    actions: {
        async placeOrder(cart) {
            this.isLoading = true;
            this.error = null;
            try {
                const payload = {
                    customer_name: cart.customerName,
                    order_type: cart.orderType,
                    notes: cart.notes || null,
                    items: cart.items.map(i => ({
                        product_id: i.id,
                        quantity: i.quantity,
                        notes: null,
                    })),
                };
                const { data } = await api.post('/kiosk/orders', payload);
                this.currentOrder = data.data;
                return data.data;
            } catch (e) {
                this.error = e.response?.data?.message ?? 'Erro ao realizar pedido.';
                throw e;
            } finally {
                this.isLoading = false;
            }
        },

        async initiatePinpadPayment(orderId) {
            try {
                const { data } = await api.post(`/kiosk/orders/${orderId}/payment/pinpad`);
                if (data.data?.status === 'approved') {
                    this.paymentStatus = 'paid';
                }
                return data.data;
            } catch (e) {
                this.error = e.response?.data?.message ?? 'Erro ao processar cartão.';
                return null;
            }
        },

        async pollPaymentStatus(orderId) {
            try {
                const { data } = await api.get(`/kiosk/orders/${orderId}/payment-status`);
                this.paymentStatus = data.payment_status;
                return data.payment_status;
            } catch {
                return null;
            }
        },

        startPolling(orderId, onPaid) {
            this.stopPolling();
            this.pollInterval = setInterval(async () => {
                const status = await this.pollPaymentStatus(orderId);
                if (status === 'paid') {
                    this.stopPolling();
                    onPaid?.();
                }
            }, 3000);
        },

        stopPolling() {
            if (this.pollInterval) {
                clearInterval(this.pollInterval);
                this.pollInterval = null;
            }
        },

        setOnline(value) { this.isOnline = value; },

        reset() {
            this.stopPolling();
            this.currentOrder = null;
            this.paymentStatus = null;
            this.pixQrCode = null;
            this.pixCode = null;
            this.error = null;
        },
    },
});
