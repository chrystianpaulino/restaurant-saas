<template>
  <Transition name="tile" @after-leave="$emit('removed')">
    <div
      v-if="visible"
      :class="[
        'rounded-3xl p-6 flex flex-col items-center justify-center gap-2 transition-all duration-500',
        isReady ? 'bg-green-700 ring-4 ring-green-400' : 'bg-gray-800',
        isRecentlyReady ? 'animate-blink' : '',
      ]"
    >
      <div class="text-5xl font-black tracking-widest" :class="isReady ? 'text-white' : 'text-orange-400'">
        {{ order.public_identifier }}
      </div>
      <div class="text-gray-300 text-lg font-medium truncate max-w-full">{{ order.customer_name }}</div>
      <CountdownTimer
        :created-at="order.created_at"
        :preparation-time="order.preparation_time"
        :status="order.status"
        class="text-4xl mt-1"
      />
      <div v-if="isReady" class="text-2xl font-bold text-green-200 mt-1">✓ PRONTO</div>
    </div>
  </Transition>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import CountdownTimer from './CountdownTimer.vue';

const props = defineProps({
    order: { type: Object, required: true },
    isRecentlyReady: { type: Boolean, default: false },
});
defineEmits(['removed']);

const visible = ref(true);
const isReady = computed(() => props.order.status === 'ready');

// Auto-hide 5 seconds after delivered
watch(() => props.order.status, (status) => {
    if (status === 'delivered') {
        setTimeout(() => { visible.value = false; }, 5000);
    }
});
</script>

<style scoped>
.tile-leave-active { transition: all 0.6s ease; }
.tile-leave-to { opacity: 0; transform: scale(0.8); }

@keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}
.animate-blink {
    animation: blink 0.8s ease-in-out 10; /* 10 blinks = ~8s */
}
</style>
