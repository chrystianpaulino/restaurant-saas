<template>
  <button
    :type="type"
    :disabled="disabled"
    :class="[classes, $attrs.class]"
    @click="onClick"
  >
    <span v-if="$slots.icon" class="mr-2 inline-flex items-center" aria-hidden="true">
      <slot name="icon" />
    </span>
    <slot />
  </button>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  type: { type: String, default: 'button' },
  variant: {
    type: String,
    default: 'primary', // primary | secondary | danger | ghost
  },
  size: {
    type: String,
    default: 'md', // sm | md | lg
    validator: (v) => ['sm', 'md', 'lg'].includes(v),
  },
  disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['click']);

function onClick(event) {
  if (props.disabled) return;
  emit('click', event);
}

const classes = computed(() => {
  const sizeClass =
    props.size === 'sm'
      ? 'px-3 py-2 text-xs rounded-lg'
      : props.size === 'lg'
        ? 'px-5 py-3 text-base rounded-2xl'
        : 'px-4 py-2 text-sm rounded-xl';

  const base =
    'inline-flex items-center justify-center transition-all focus:outline-none focus:ring-2 focus:ring-orange-500/40 disabled:opacity-50 disabled:cursor-not-allowed ' +
    sizeClass +
    ' font-semibold';

  if (props.variant === 'secondary') {
    return `${base} bg-white border border-gray-200 text-gray-700 hover:bg-gray-50`;
  }
  if (props.variant === 'danger') {
    return `${base} bg-red-600 hover:bg-red-500 text-white border border-transparent`;
  }
  if (props.variant === 'ghost') {
    return `${base} bg-transparent text-gray-700 hover:bg-gray-100 border border-transparent`;
  }
  // primary default
  return `${base} bg-orange-500 hover:bg-orange-400 text-white border border-transparent`;
});
</script>

