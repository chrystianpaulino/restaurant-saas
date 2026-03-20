<template>
  <div
    class="h-full w-full flex flex-col items-center justify-center bg-gray-900 text-white p-6 sm:p-8 text-center"
    role="status"
    aria-live="polite"
  >
    <div class="text-9xl mb-6 animate-bounce">🎉</div>
    <h1 class="text-5xl font-bold text-green-400 mb-4">Pedido confirmado!</h1>

    <div class="bg-gray-800 rounded-3xl px-12 py-8 mb-8 shadow-xl">
      <p class="text-gray-400 text-xl mb-2">Seu número é</p>
      <p class="text-8xl font-bold text-orange-400 tracking-wider">{{ order?.public_identifier }}</p>
    </div>

    <div class="flex gap-8 text-center mb-10">
      <div class="bg-gray-800 rounded-2xl p-6">
        <p class="text-gray-400 text-sm mb-1">Tempo estimado</p>
        <p class="text-4xl font-bold text-white">{{ order?.preparation_time }}<span class="text-xl text-gray-400">min</span></p>
      </div>
      <div class="bg-gray-800 rounded-2xl p-6">
        <p class="text-gray-400 text-sm mb-1">Total pago</p>
        <p class="text-4xl font-bold text-orange-400">{{ formatPrice(order?.total_amount) }}</p>
      </div>
    </div>

    <p class="text-gray-400 text-xl mb-8">Fique de olho no painel para saber quando seu pedido ficar pronto!</p>

    <div class="text-gray-600 text-sm" aria-live="polite">
      Voltando ao início em {{ countdown }}s...
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({ order: Object });
const emit = defineEmits(['restart']);
const countdown = ref(10);
let timer = null;

onMounted(() => {
    timer = setInterval(() => {
        countdown.value--;
        if (countdown.value <= 0) emit('restart');
    }, 1000);
});

onUnmounted(() => clearInterval(timer));

function formatPrice(value) {
    if (!value) return 'R$ --';
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
}
</script>
