<template>
  <select
    :id="id"
    :value="modelValue"
    :disabled="disabled"
    :class="classes"
    @change="onChange"
  >
    <slot />
  </select>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  id: { type: String, default: undefined },
  modelValue: { type: [String, Number], default: '' },
  disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const classes = computed(() => {
  return 'w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm outline-none focus:ring-2 focus:ring-orange-500/60 focus:border-orange-500/60 disabled:bg-gray-50 disabled:text-gray-400';
});

function onChange(e) {
  emit('update:modelValue', e.target.value);
}
</script>

