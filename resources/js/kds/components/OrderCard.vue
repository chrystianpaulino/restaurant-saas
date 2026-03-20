<template>
  <div
    :class="[
      'bg-gray-800 rounded-2xl p-4 shadow-lg border-2 transition-all',
      borderClass,
    ]"
  >
    <!-- Header -->
    <div class="flex items-center justify-between mb-3">
      <span class="text-3xl font-black text-white tracking-wider">{{ order.public_identifier }}</span>
      <div class="text-right">
        <p class="text-sm text-gray-400">{{ order.order_type === 'dine_in' ? '🍽️ Mesa' : '🥡 Viagem' }}</p>
        <p class="text-sm text-gray-300 font-medium">{{ order.customer_name }}</p>
      </div>
    </div>

    <!-- Items -->
    <ul class="space-y-1 mb-4">
      <li
        v-for="item in order.items"
        :key="item.id"
        class="flex items-start gap-2 text-sm"
      >
        <span class="font-bold text-orange-400 shrink-0">{{ item.quantity }}×</span>
        <span class="text-gray-200">{{ item.product_name }}</span>
        <span v-if="item.notes" class="text-gray-500 text-xs">– {{ item.notes }}</span>
      </li>
    </ul>

    <!-- Notes -->
    <p v-if="order.notes" class="text-gray-500 text-xs italic mb-3 border-t border-gray-700 pt-2">
      Obs: {{ order.notes }}
    </p>

    <!-- Footer -->
    <div class="flex items-center justify-between">
      <span class="text-xs text-gray-500">{{ timeAgo }}</span>
      <div class="flex gap-2">
        <button
          v-if="order.status === 'pending'"
          @click="$emit('update-status', order.id, 'in_progress')"
          :disabled="isUpdating"
          type="button"
          :aria-label="`Iniciar pedido ${order.public_identifier}`"
          class="px-4 py-2 text-sm font-bold rounded-xl bg-yellow-500 hover:bg-yellow-400 disabled:opacity-50 active:scale-95 transition-all"
        >
          Iniciar
        </button>
        <button
          v-if="order.status === 'in_progress'"
          @click="$emit('update-status', order.id, 'ready')"
          :disabled="isUpdating"
          type="button"
          :aria-label="`Marcar como pronto ${order.public_identifier}`"
          class="px-4 py-2 text-sm font-bold rounded-xl bg-green-500 hover:bg-green-400 disabled:opacity-50 active:scale-95 transition-all"
        >
          Pronto ✓
        </button>
        <button
          v-if="['pending', 'in_progress'].includes(order.status)"
          @click="$emit('update-status', order.id, 'cancelled')"
          :disabled="isUpdating"
          type="button"
          :aria-label="`Cancelar pedido ${order.public_identifier}`"
          class="px-3 py-2 text-xs font-bold rounded-xl bg-gray-700 hover:bg-red-700 disabled:opacity-50 active:scale-95 transition-all text-gray-300"
        >
          ✕
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    order: { type: Object, required: true },
    isUpdating: { type: Boolean, default: false },
});
defineEmits(['update-status']);

const borderClass = computed(() => ({
    pending:     'border-gray-600',
    in_progress: 'border-yellow-500',
    ready:       'border-green-500',
    cancelled:   'border-red-700 opacity-50',
}[props.order.status] ?? 'border-gray-600'));

const timeAgo = computed(() => {
    const diff = Math.floor((Date.now() - new Date(props.order.created_at)) / 60000);
    return diff < 1 ? 'Agora' : `${diff}min atrás`;
});
</script>
