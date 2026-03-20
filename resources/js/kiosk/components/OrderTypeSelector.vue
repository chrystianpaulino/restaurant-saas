<template>
  <div class="h-full w-full flex flex-col items-center justify-center bg-gray-900 text-white p-6 sm:p-8">
    <div class="mb-10 sm:mb-12 text-center">
      <h1 class="text-4xl sm:text-5xl font-bold mb-3">Bem-vindo!</h1>
      <p class="text-xl sm:text-2xl text-gray-400">Como deseja seu pedido?</p>
    </div>

    <div class="flex flex-col sm:flex-row items-center gap-6 sm:gap-8">
      <button
        @click="$emit('select', 'dine_in')"
        type="button"
        class="flex flex-col items-center justify-center w-56 h-56 sm:w-64 sm:h-64 rounded-3xl bg-orange-500 hover:bg-orange-400 active:scale-95 transition-all shadow-2xl"
      >
        <span class="text-7xl mb-4">🍽️</span>
        <span class="text-2xl font-bold">Comer aqui</span>
      </button>

      <button
        @click="$emit('select', 'takeaway')"
        type="button"
        class="flex flex-col items-center justify-center w-56 h-56 sm:w-64 sm:h-64 rounded-3xl bg-blue-600 hover:bg-blue-500 active:scale-95 transition-all shadow-2xl"
      >
        <span class="text-7xl mb-4">🥡</span>
        <span class="text-2xl font-bold">Para levar</span>
      </button>
    </div>
  </div>
</template>

<script setup>
defineEmits(['select']);
</script>
