<template>
  <div
    class="shrink-0 flex items-center gap-2 px-3 py-2 rounded-2xl border text-sm font-bold"
    :class="badgeClass"
    :aria-label="ariaLabel"
    role="status"
  >
    <span class="text-lg leading-none" aria-hidden="true">{{ icon }}</span>
    <span v-if="label" class="tracking-wide whitespace-nowrap">{{ label }}</span>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  variant: { type: String, required: true }, // ready | pending | in_progress
});

const icon = computed(() => {
  if (props.variant === 'ready') return '✅';
  if (props.variant === 'in_progress') return '🔥';
  return '⏳';
});

const label = computed(() => {
  if (props.variant === 'ready') return ''; // avoid duplicating PRONTO text
  if (props.variant === 'in_progress') return 'EM PREPARO';
  return 'AGUARDANDO';
});

const badgeClass = computed(() => {
  if (props.variant === 'ready') return 'bg-green-900/30 border-green-500/30 text-green-200';
  if (props.variant === 'in_progress') return 'bg-amber-900/30 border-amber-400/30 text-amber-200';
  return 'bg-yellow-900/30 border-yellow-400/30 text-yellow-200';
});

const ariaLabel = computed(() => {
  if (props.variant === 'ready') return 'Pedido pronto';
  if (props.variant === 'in_progress') return 'Pedido em preparo';
  return 'Pedido aguardando';
});
</script>

