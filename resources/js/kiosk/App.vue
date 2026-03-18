<template>
  <div class="h-screen overflow-hidden bg-gray-900 font-sans select-none">
    <ConnectionBlocker :is-online="orderStore.isOnline" />

    <!-- Step: Order Type -->
    <OrderTypeSelector
      v-if="step === 'order-type'"
      @select="onSelectOrderType"
    />

    <!-- Step: Customer Name -->
    <CustomerNameInput
      v-else-if="step === 'customer-name'"
      @confirm="onConfirmName"
      @back="step = 'order-type'"
    />

    <!-- Step: Menu -->
    <MenuBrowser
      v-else-if="step === 'menu'"
      @checkout="onCheckout"
      @restart="restart"
    />

    <!-- Step: Payment Method -->
    <PaymentMethodSelector
      v-else-if="step === 'payment-method'"
      :total="cart.totalAmount"
      @select="onSelectPaymentMethod"
      @back="step = 'menu'"
    />

    <!-- Step: PIX QR Code -->
    <div v-else-if="step === 'payment-pix'" class="h-screen bg-gray-900">
      <PixQrModal
        :order="orderStore.currentOrder"
        :pix-qr-code="orderStore.pixQrCode"
        :payment-status="orderStore.paymentStatus"
        @cancel="onCancelOrder"
      />
    </div>

    <!-- Step: Pinpad / Card -->
    <div v-else-if="step === 'payment-pinpad'" class="h-screen bg-gray-900">
      <PinpadModal
        :order="orderStore.currentOrder"
        :payment-status="orderStore.paymentStatus"
        @cancel="onCancelOrder"
        @retry="onRetryPinpad"
      />
    </div>

    <!-- Step: Confirmation -->
    <OrderConfirmation
      v-else-if="step === 'confirmation'"
      :order="orderStore.currentOrder"
      @restart="restart"
    />
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useCartStore } from './stores/cart.js';
import { useOrderStore } from './stores/order.js';
import ConnectionBlocker from './components/ConnectionBlocker.vue';
import OrderTypeSelector from './components/OrderTypeSelector.vue';
import CustomerNameInput from './components/CustomerNameInput.vue';
import MenuBrowser from './components/MenuBrowser.vue';
import PaymentMethodSelector from './components/PaymentMethodSelector.vue';
import PixQrModal from './components/PixQrModal.vue';
import PinpadModal from './components/PinpadModal.vue';
import OrderConfirmation from './components/OrderConfirmation.vue';

const PAYMENT_BYPASS = import.meta.env.VITE_ALL_PAYMENT_SUCCESS === 'true';

const cart = useCartStore();
const orderStore = useOrderStore();
const step = ref('order-type');

// Idle timer — reset after 2 minutes without interaction
let idleTimer = null;
function resetIdleTimer() {
    clearTimeout(idleTimer);
    if (step.value !== 'order-type') {
        idleTimer = setTimeout(restart, 2 * 60 * 1000);
    }
}

onMounted(() => {
    window.addEventListener('touchstart', resetIdleTimer);
    window.addEventListener('click', resetIdleTimer);
    resetIdleTimer();
});

onUnmounted(() => {
    window.removeEventListener('touchstart', resetIdleTimer);
    window.removeEventListener('click', resetIdleTimer);
    clearTimeout(idleTimer);
    orderStore.stopPolling();
});

function onSelectOrderType(type) {
    cart.setOrderType(type);
    step.value = 'customer-name';
}

function onConfirmName(name) {
    cart.setCustomerName(name);
    step.value = 'menu';
}

async function onCheckout() {
    if (cart.isEmpty) return;
    try {
        await orderStore.placeOrder(cart);

        // Bypass: skip payment entirely in dev mode
        if (PAYMENT_BYPASS) {
            step.value = 'confirmation';
            return;
        }

        step.value = 'payment-method';
    } catch {
        // Error shown in order store
    }
}

async function onSelectPaymentMethod(method) {
    if (method === 'pix') {
        step.value = 'payment-pix';
        orderStore.startPolling(orderStore.currentOrder.id, () => {
            step.value = 'confirmation';
        });
    } else if (method === 'pinpad') {
        step.value = 'payment-pinpad';
        const result = await orderStore.initiatePinpadPayment(orderStore.currentOrder.id);
        if (result?.status === 'approved' || orderStore.paymentStatus === 'paid') {
            step.value = 'confirmation';
        } else {
            // Stay on pinpad screen — polling will detect approval
            orderStore.startPolling(orderStore.currentOrder.id, () => {
                step.value = 'confirmation';
            });
        }
    }
}

async function onRetryPinpad() {
    orderStore.paymentStatus = null;
    const result = await orderStore.initiatePinpadPayment(orderStore.currentOrder.id);
    if (result?.status === 'approved' || orderStore.paymentStatus === 'paid') {
        step.value = 'confirmation';
    }
}

function onCancelOrder() {
    orderStore.stopPolling();
    orderStore.reset();
    step.value = 'menu';
}

function restart() {
    clearTimeout(idleTimer);
    orderStore.stopPolling();
    orderStore.reset();
    cart.clear();
    step.value = 'order-type';
}
</script>
