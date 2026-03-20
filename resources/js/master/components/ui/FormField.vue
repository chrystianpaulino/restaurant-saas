<template>
  <div>
    <label v-if="label" :for="id" class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}
      <span v-if="required" class="text-red-500 ml-1" aria-hidden="true">*</span>
    </label>
    <div>
      <slot />
    </div>
    <p v-if="error" class="mt-1 text-xs text-red-600" role="alert" aria-live="polite">
      {{ error }}
    </p>
    <p v-else-if="helper" class="mt-1 text-xs text-gray-500">
      {{ helper }}
    </p>
  </div>
</template>

<script setup>
defineProps({
  id: { type: String, required: true },
  label: { type: String, default: '' },
  helper: { type: String, default: '' },
  error: { type: String, default: '' },
  required: { type: Boolean, default: false },
});
</script>

