<template>
  <aside class="w-96 bg-gray-900 border-l border-gray-700 flex flex-col h-full">
    <!-- Header -->
    <div class="p-6 border-b border-gray-700">
      <h2 class="text-2xl font-bold text-white">Seu pedido</h2>
      <p class="text-gray-400 text-sm mt-1">{{ cart.customerName }} · {{ orderTypeLabel }}</p>
    </div>

    <!-- Items -->
    <div class="flex-1 overflow-y-auto p-4 space-y-3">
      <div v-if="cart.isEmpty" class="flex flex-col items-center justify-center h-full text-gray-600">
        <span class="text-6xl mb-4">🛒</span>
        <p class="text-lg">Seu carrinho está vazio</p>
      </div>

      <div
        v-for="item in cart.items"
        :key="item.id"
        class="flex items-center gap-3 bg-gray-800 rounded-xl p-3"
      >
        <div class="flex-1 min-w-0">
          <p class="font-semibold text-white truncate">{{ item.name }}</p>
          <p class="text-orange-400 text-sm">{{ formatPrice(item.price) }}</p>
        </div>
        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="cart.removeItem(item.id)"
            class="w-8 h-8 rounded-full bg-gray-700 hover:bg-red-600 flex items-center justify-center font-bold transition-colors"
            :aria-label="`Diminuir ${item.name}`"
          >−</button>
          <span
            class="w-6 text-center font-bold text-white"
            :aria-label="`Quantidade: ${item.quantity}`"
          >{{ item.quantity }}</span>
          <button
            type="button"
            @click="cart.addItem(item)"
            class="w-8 h-8 rounded-full bg-gray-700 hover:bg-green-600 flex items-center justify-center font-bold transition-colors"
            :aria-label="`Aumentar ${item.name}`"
          >+</button>
        </div>
      </div>
    </div>

    <!-- Notes -->
    <div class="px-4 pb-2">
      <textarea
        v-model="notesValue"
        @input="cart.setNotes(notesValue)"
        placeholder="Observações (opcional)..."
        aria-label="Observações do pedido"
        rows="2"
        class="w-full bg-gray-800 text-gray-300 text-sm rounded-xl p-3 resize-none border border-gray-700 focus:border-orange-500 outline-none"
      />
    </div>

    <!-- Footer -->
    <div class="p-4 border-t border-gray-700 space-y-3">
      <div class="flex justify-between text-gray-400 text-sm">
        <span>Tempo estimado</span>
        <span>{{ cart.estimatedWait }} min</span>
      </div>
      <div class="flex justify-between text-xl font-bold text-white">
        <span>Total</span>
        <span class="text-orange-400">{{ formatPrice(cart.totalAmount) }}</span>
      </div>
      <button
        @click="$emit('checkout')"
        :disabled="cart.isEmpty"
        type="button"
        :aria-disabled="cart.isEmpty"
        class="w-full py-4 text-xl font-bold rounded-2xl bg-orange-500 hover:bg-orange-400 disabled:opacity-40 disabled:cursor-not-allowed active:scale-95 transition-all"
      >
        Finalizar pedido →
      </button>
    </div>
  </aside>
</template>

<script setup>
import { ref } from 'vue';
import { useCartStore } from '../stores/cart.js';

defineEmits(['checkout']);

const cart = useCartStore();
const notesValue = ref('');

const orderTypeLabel = cart.orderType === 'dine_in' ? 'Comer aqui' : 'Para levar';

function formatPrice(value) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
}
</script>
