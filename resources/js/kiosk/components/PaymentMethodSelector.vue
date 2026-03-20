<template>
  <div class="flex flex-col items-center justify-center h-full bg-gray-900 text-white p-6 sm:p-8">
    <button
      type="button"
      @click="$emit('back')"
      class="absolute top-8 left-8 text-gray-400 hover:text-white text-xl"
    >
      ← Voltar
    </button>

    <div class="mb-12 text-center">
      <div class="text-6xl mb-4">💳</div>
      <h1 class="text-4xl font-bold mb-2">Como deseja pagar?</h1>
      <p class="text-xl text-gray-400">Total: {{ formatPrice(total) }}</p>
    </div>

    <div class="flex flex-col sm:flex-row items-center gap-6 sm:gap-8">
      <!-- PIX -->
      <button
        @click="$emit('select', 'pix')"
        type="button"
        aria-label="Pagar com PIX"
        class="flex flex-col items-center justify-center w-64 h-64 rounded-3xl bg-green-600 hover:bg-green-500 active:scale-95 transition-all shadow-2xl"
      >
        <span class="text-7xl mb-4">📱</span>
        <span class="text-2xl font-bold">PIX</span>
        <span class="text-green-200 text-sm mt-1">QR Code</span>
      </button>

      <!-- Pinpad / Cartão -->
      <button
        @click="$emit('select', 'pinpad')"
        type="button"
        aria-label="Pagar com Cartão na maquininha"
        class="flex flex-col items-center justify-center w-64 h-64 rounded-3xl bg-blue-600 hover:bg-blue-500 active:scale-95 transition-all shadow-2xl"
      >
        <span class="text-7xl mb-4">💳</span>
        <span class="text-2xl font-bold">Cartão</span>
        <span class="text-blue-200 text-sm mt-1">Débito / Crédito</span>
      </button>
    </div>
  </div>
</template>

<script setup>
defineProps({ total: { type: Number, default: 0 } });
defineEmits(['select', 'back']);

function formatPrice(value) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
}
</script>
