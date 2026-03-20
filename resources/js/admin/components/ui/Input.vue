<template>
  <input
    :id="id"
    :type="type"
    :value="modelValue"
    :placeholder="placeholder"
    :disabled="disabled"
    :class="classes"
    :autocomplete="autocomplete"
    @input="onInput"
  />
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  id: { type: String, default: undefined },
  type: { type: String, default: 'text' },
  modelValue: { type: [String, Number], default: '' },
  placeholder: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
  autocomplete: { type: String, default: undefined },
});

const emit = defineEmits(['update:modelValue']);

const classes = computed(() => {
  return 'w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm outline-none focus:ring-2 focus:ring-orange-500/60 focus:border-orange-500/60 disabled:bg-gray-50 disabled:text-gray-400';
});

function onInput(e) {
  emit('update:modelValue', e.target.value);
}
</script>

