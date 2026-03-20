<template>
  <span
    class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold border"
    :class="toneClass"
    :aria-label="label"
    role="status"
  >
    <span class="h-2.5 w-2.5 rounded-full" :class="dotClass" aria-hidden="true"></span>
    <span class="whitespace-nowrap">{{ label }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  label: { type: String, required: true },
  tone: {
    type: String,
    default: 'neutral', // success | warning | danger | info | neutral
  },
});

const toneClass = computed(() => {
  if (props.tone === 'success') return 'bg-green-50 text-green-700 border-green-200';
  if (props.tone === 'warning') return 'bg-yellow-50 text-yellow-800 border-yellow-200';
  if (props.tone === 'danger') return 'bg-red-50 text-red-700 border-red-200';
  if (props.tone === 'info') return 'bg-indigo-50 text-indigo-700 border-indigo-200';
  return 'bg-gray-50 text-gray-700 border-gray-200';
});

const dotClass = computed(() => {
  if (props.tone === 'success') return 'bg-green-500';
  if (props.tone === 'warning') return 'bg-yellow-500';
  if (props.tone === 'danger') return 'bg-red-500';
  if (props.tone === 'info') return 'bg-indigo-500';
  return 'bg-gray-400';
});
</script>

