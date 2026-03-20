<template>
  <div
    class="fixed inset-0 z-40 flex items-center justify-center bg-black/80 p-6"
    role="dialog"
    aria-modal="true"
    aria-label="Pagamento na maquininha"
    tabindex="-1"
  >
    <div class="bg-gray-800 rounded-3xl p-8 max-w-md w-full text-white text-center shadow-2xl">

      <!-- Aprovado -->
      <div v-if="paymentStatus === 'paid'" class="py-8">
        <div class="text-8xl mb-4">✅</div>
        <h2 class="text-4xl font-bold text-green-400 mb-2">Pago!</h2>
        <p class="text-gray-300 text-xl">Pedido confirmado.</p>
      </div>

      <!-- Recusado / Erro -->
      <div v-else-if="paymentStatus === 'failed'" class="py-8">
        <div class="text-8xl mb-4">❌</div>
        <h2 class="text-4xl font-bold text-red-400 mb-2">Recusado</h2>
        <p class="text-gray-300 text-xl mb-6">Tente novamente ou escolha outro método.</p>
        <button
          type="button"
          @click="$emit('retry')"
          class="px-10 py-4 text-xl font-bold rounded-2xl bg-orange-500 hover:bg-orange-400 active:scale-95 transition-all mr-4"
        >
          Tentar novamente
        </button>
        <button
          type="button"
          @click="$emit('cancel')"
          class="text-gray-500 hover:text-white text-sm underline block mt-4 mx-auto"
        >
          Cancelar pedido
        </button>
      </div>

      <!-- Aguardando -->
      <div v-else>
        <h2 id="pinpad-modal-title" class="text-3xl font-bold mb-2">Pague na maquininha</h2>
        <p class="text-gray-400 mb-8">Insira, aproxime ou passe seu cartão na maquininha</p>

        <div class="text-8xl mb-6 animate-pulse">💳</div>

        <div class="bg-gray-700 rounded-xl p-4 mb-6">
          <p class="text-3xl font-bold text-orange-400">{{ formatPrice(order?.total_amount) }}</p>
          <p class="text-gray-400 text-sm mt-1">Pedido {{ order?.public_identifier }}</p>
        </div>

        <!-- Steps -->
        <div class="text-left space-y-3 mb-6">
          <div class="flex items-center gap-3 text-gray-300">
            <span class="w-7 h-7 rounded-full bg-blue-600 flex items-center justify-center text-sm font-bold shrink-0">1</span>
            <span>Insira, aproxime ou passe o cartão</span>
          </div>
          <div class="flex items-center gap-3 text-gray-300">
            <span class="w-7 h-7 rounded-full bg-blue-600 flex items-center justify-center text-sm font-bold shrink-0">2</span>
            <span>Digite sua senha se solicitado</span>
          </div>
          <div class="flex items-center gap-3 text-gray-300">
            <span class="w-7 h-7 rounded-full bg-blue-600 flex items-center justify-center text-sm font-bold shrink-0">3</span>
            <span>Aguarde a confirmação</span>
          </div>
        </div>

        <div class="flex items-center justify-center gap-2 text-gray-400 text-sm">
          <div class="w-2 h-2 rounded-full bg-blue-400 animate-pulse"></div>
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
defineProps({
    order: Object,
    paymentStatus: String,
});
defineEmits(['cancel', 'retry']);

function formatPrice(value) {
    if (!value) return 'R$ --';
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
}
</script>
