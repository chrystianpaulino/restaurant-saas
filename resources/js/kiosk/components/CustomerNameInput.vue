<template>
  <div class="h-full w-full flex flex-col items-center justify-center bg-gray-900 text-white p-6 sm:p-8">
    <button
      type="button"
      @click="$emit('back')"
      class="absolute top-8 left-8 text-gray-400 hover:text-white text-xl"
    >
      ← Voltar
    </button>

    <div class="mb-10 text-center">
      <div class="text-6xl mb-4">👤</div>
      <h2 class="text-4xl font-bold mb-2">Qual é o seu nome?</h2>
      <p class="text-xl text-gray-400">Para chamarmos quando seu pedido ficar pronto</p>
    </div>

    <div class="w-full max-w-md">
      <label for="customer-name" class="sr-only">Nome do cliente</label>
      <input
        id="customer-name"
        v-model="name"
        @keyup.enter="confirm"
        type="text"
        autocomplete="name"
        placeholder="Digite seu nome..."
        :aria-invalid="Boolean(error)"
        :aria-describedby="error ? 'customer-name-error' : undefined"
        class="w-full text-3xl text-center py-6 px-8 rounded-2xl bg-gray-800 border-2 border-gray-600 focus:border-orange-500 outline-none transition-colors"
        autofocus
        maxlength="50"
      />
      <p
        v-if="error"
        id="customer-name-error"
        class="text-red-400 text-center mt-3"
        role="alert"
        aria-live="polite"
      >
        {{ error }}
      </p>
    </div>

    <button
      @click="confirm"
      :disabled="!name.trim()"
      type="button"
      class="mt-10 px-16 py-5 text-2xl font-bold rounded-2xl bg-orange-500 hover:bg-orange-400 disabled:opacity-40 disabled:cursor-not-allowed active:scale-95 transition-all"
    >
      Continuar →
    </button>
  </div>
</template>

<script setup>
import { ref } from 'vue';

const emit = defineEmits(['confirm', 'back']);
const name = ref('');
const error = ref('');

function confirm() {
    if (!name.value.trim()) {
        error.value = 'Por favor, informe seu nome.';
        return;
    }
    emit('confirm', name.value.trim());
}
</script>
