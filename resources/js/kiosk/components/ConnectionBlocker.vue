<template>
  <Transition name="fade">
    <div
      v-if="!isOnline"
      class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-black/90 text-white"
    >
      <div class="text-8xl mb-6">📡</div>
      <h1 class="text-4xl font-bold mb-4">Sem conexão</h1>
      <p class="text-xl text-gray-300 text-center max-w-md">
        O kiosk perdeu a conexão com o servidor.<br>
        Aguarde enquanto reconectamos...
      </p>
      <div class="mt-8 flex gap-2">
        <span class="w-3 h-3 rounded-full bg-red-400 animate-bounce" style="animation-delay:0ms"></span>
        <span class="w-3 h-3 rounded-full bg-red-400 animate-bounce" style="animation-delay:150ms"></span>
        <span class="w-3 h-3 rounded-full bg-red-400 animate-bounce" style="animation-delay:300ms"></span>
      </div>
    </div>
  </Transition>
</template>

<script setup>
const props = defineProps({ isOnline: { type: Boolean, required: true } });
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.4s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
