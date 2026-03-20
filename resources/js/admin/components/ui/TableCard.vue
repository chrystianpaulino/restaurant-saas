<template>
  <div
    :class="[
      'bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden',
      $attrs.class,
    ]"
  >
    <slot />
  </div>
</template>

<script setup>
// Pure UI wrapper (no logic).
</script>

