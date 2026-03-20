<template>
  <div
    class="w-full"
    :class="containerClass"
    role="status"
    aria-live="polite"
  >
    <div class="flex flex-col items-center justify-center">
      <div v-if="statusLabel" class="text-xs sm:text-sm font-bold tracking-wide mb-1">
        {{ statusLabel }}
      </div>
      <div class="font-mono font-black tabular-nums text-[clamp(2rem,3.2vw,3.6rem)] leading-none">
        {{ formatted }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
  createdAt: { type: String, required: true },
  preparationTime: { type: Number, required: true }, // minutes
  status: { type: String, required: true }, // ready | pending | in_progress
});

const remaining = ref(0);
const interval = ref(null);

function computeRemaining() {
  const readyAt = new Date(props.createdAt).getTime() + props.preparationTime * 60_000;
  remaining.value = Math.max(0, Math.floor((readyAt - Date.now()) / 1000));
}

const formatted = computed(() => {
  if (props.status === 'ready') return 'PRONTO';
  const m = Math.floor(remaining.value / 60);
  const s = remaining.value % 60;
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
});

const tone = computed(() => {
  if (props.status === 'ready') return 'ready';
  if (remaining.value === 0) return 'delayed';
  if (remaining.value < 60) return 'warning';
  return 'normal';
});

const statusLabel = computed(() => {
  if (tone.value === 'delayed') return 'ATRASADO';
  if (tone.value === 'warning') return 'ATENCAO';
  return '';
});

const containerClass = computed(() => {
  if (tone.value === 'ready') return 'rounded-3xl bg-green-900/25 border border-green-500/20 px-4 py-3';
  if (tone.value === 'delayed') return 'rounded-3xl bg-red-900/30 border border-red-500/30 px-4 py-3 animate-pulse';
  if (tone.value === 'warning') return 'rounded-3xl bg-yellow-900/25 border border-yellow-400/25 px-4 py-3';
  return 'rounded-3xl bg-gray-800/40 border border-gray-700 px-4 py-3';
});

onMounted(() => {
  computeRemaining();
  interval.value = setInterval(computeRemaining, 1000);
});

onUnmounted(() => {
  if (interval.value) clearInterval(interval.value);
});
</script>

