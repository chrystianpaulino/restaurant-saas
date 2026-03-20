<template>
  <div
    class="fixed inset-0 z-40 flex items-center justify-center bg-black/80 p-6"
    role="dialog"
    aria-modal="true"
    aria-labelledby="pix-modal-title"
    tabindex="-1"
  >
    <div class="bg-gray-800 rounded-3xl p-8 max-w-md w-full text-white text-center shadow-2xl">
      <div v-if="paymentStatus === 'paid'" class="py-8">
        <div class="text-8xl mb-4">✅</div>
        <h2 class="text-4xl font-bold text-green-400 mb-2">Pago!</h2>
        <p class="text-gray-300 text-xl">Pedido confirmado.</p>
      </div>

      <div v-else>
        <h2 id="pix-modal-title" class="text-3xl font-bold mb-2">Pague com PIX</h2>
        <p class="text-gray-400 mb-6">Escaneie o QR Code para confirmar seu pedido</p>

        <!-- QR Code placeholder (real implementation needs gateway) -->
        <div class="bg-white rounded-2xl p-4 mx-auto w-64 h-64 flex items-center justify-center mb-6">
          <div v-if="pixQrCode" class="w-full h-full">
            <img :src="`data:image/png;base64,${pixQrCode}`" class="w-full h-full" alt="QR Code PIX" />
          </div>
          <div v-else class="text-center text-gray-800">
            <div class="text-4xl mb-2">📱</div>
            <p class="text-sm font-medium">QR Code PIX</p>
            <p class="text-xs text-gray-500 mt-1">{{ order?.public_identifier }}</p>
          </div>
        </div>

        <div class="bg-gray-700 rounded-xl p-4 mb-6">
          <p class="text-3xl font-bold text-orange-400">{{ formatPrice(order?.total_amount) }}</p>
          <p class="text-gray-400 text-sm mt-1">Pedido {{ order?.public_identifier }}</p>
        </div>

        <div class="flex items-center justify-center gap-2 text-gray-400 text-sm">
          <div class="w-2 h-2 rounded-full bg-yellow-400 animate-pulse"></div>
          Aguardando pagamento...
        </div>

        <button
          type="button"
          @click="$emit('cancel')"
          class="mt-6 text-gray-500 hover:text-white text-sm underline"
        >
          Cancelar pedido
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
const props = defineProps({
    order: Object,
    pixQrCode: String,
    paymentStatus: String,
});
defineEmits(['cancel']);

function formatPrice(value) {
    if (!value) return 'R$ --';
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
}
</script>
