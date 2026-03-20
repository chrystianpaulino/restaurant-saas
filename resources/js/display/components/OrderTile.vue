<template>
  <Transition name="tile" @after-leave="$emit('removed')">
    <div
      v-if="visible"
      role="group"
      :aria-label="`Pedido ${order.public_identifier}`"
      :class="[
        'rounded-3xl p-4 sm:p-6 flex flex-col items-center justify-center gap-3 transition-all duration-500',
        order.status === 'ready'
          ? 'bg-green-900/25 border border-green-500/20'
          : order.status === 'in_progress'
            ? 'bg-amber-900/20 border border-amber-400/20'
            : 'bg-yellow-900/15 border border-yellow-400/15',
        isRecentlyReady ? 'animate-blink-ring' : '',
      ]"
    >
      <div class="w-full flex items-start justify-between gap-4">
        <StatusBadge :variant="order.status" />
        <div class="text-right text-gray-300/90 text-xs sm:text-sm font-medium">
          {{ order.order_type === 'dine_in' ? 'MESA' : 'VIAGEM' }}
        </div>
      </div>

      <div
        class="text-[clamp(2.1rem,4vw,3.6rem)] font-black tracking-widest tabular-nums leading-none text-white/95 text-center"
      >
        {{ order.public_identifier }}
      </div>

      <div class="w-full text-center text-[clamp(1.05rem,1.6vw,1.45rem)] font-semibold text-gray-200 truncate">
        {{ order.customer_name }}
      </div>

      <TimerDisplay
        :created-at="order.created_at"
        :preparation-time="order.preparation_time"
        :status="order.status"
      />
    </div>
  </Transition>
</template>

<script setup>
import { ref, watch } from 'vue';
import StatusBadge from './StatusBadge.vue';
import TimerDisplay from './TimerDisplay.vue';

const props = defineProps({
    order: { type: Object, required: true },
    isRecentlyReady: { type: Boolean, default: false },
});
defineEmits(['removed']);

const visible = ref(true);

// Auto-hide 5 seconds after delivered
watch(() => props.order.status, (status) => {
    if (status === 'delivered') {
        setTimeout(() => {
            visible.value = false;
        }, 5000);
    }
});
</script>

<style scoped>
.tile-enter-active { transition: all 0.35s ease; }
.tile-enter-from { opacity: 0; transform: translateY(6px) scale(0.98); }

.tile-leave-active { transition: all 0.25s ease; }
.tile-leave-to { opacity: 0; transform: scale(0.92); }

@keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

@keyframes blinkRing {
    0%, 100% { box-shadow: 0 0 0 rgba(251, 146, 60, 0); }
    50% { box-shadow: 0 0 0 6px rgba(251, 146, 60, 0.22); }
}

.animate-blink-ring {
    animation: blinkRing 0.85s ease-in-out 10; /* ~8.5s */
}
</style>
