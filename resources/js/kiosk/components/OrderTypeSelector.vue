<template>
  <div class="flex flex-col items-center justify-center min-h-screen bg-gray-900 text-white p-8">
    <div class="mb-12 text-center">
      <h1 class="text-5xl font-bold mb-3">Bem-vindo!</h1>
      <p class="text-2xl text-gray-400">Como deseja seu pedido?</p>
    </div>

    <div class="flex gap-8">
      <button
        @click="$emit('select', 'dine_in')"
        class="flex flex-col items-center justify-center w-64 h-64 rounded-3xl bg-orange-500 hover:bg-orange-400 active:scale-95 transition-all shadow-2xl"
      >
        <span class="text-7xl mb-4">🍽️</span>
        <span class="text-2xl font-bold">Comer aqui</span>
      </button>

      <button
        @click="$emit('select', 'takeaway')"
        class="flex flex-col items-center justify-center w-64 h-64 rounded-3xl bg-blue-600 hover:bg-blue-500 active:scale-95 transition-all shadow-2xl"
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
