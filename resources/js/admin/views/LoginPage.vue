<template>
  <div class="min-h-screen bg-gray-900 flex items-center justify-center p-6">
    <div class="bg-gray-800 rounded-3xl p-10 w-full max-w-sm shadow-2xl">
      <div class="text-center mb-8">
        <div class="text-5xl mb-3">🍔</div>
        <h1 class="text-3xl font-bold text-white">Admin</h1>
        <p class="text-gray-400 mt-1">Acesso ao painel</p>
      </div>
      <form @submit.prevent="handleLogin" class="space-y-4">
        <div>
          <label class="block text-sm text-gray-400 mb-1">E-mail</label>
          <input v-model="form.email" type="email" required
            class="w-full bg-gray-700 text-white rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-orange-500"
            placeholder="admin@restaurante.com"
            autocomplete="email"
          />
        </div>
        <div>
          <label class="block text-sm text-gray-400 mb-1">Senha</label>
          <input v-model="form.password" type="password" required
            class="w-full bg-gray-700 text-white rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-orange-500"
            placeholder="••••••••"
            autocomplete="current-password"
          />
        </div>
        <p v-if="error" class="text-red-400 text-sm" role="alert" aria-live="polite">{{ error }}</p>
        <button type="submit" :disabled="isLoading"
          class="w-full py-4 font-bold rounded-2xl bg-orange-500 hover:bg-orange-400 disabled:opacity-50 transition-all text-white text-lg">
          {{ isLoading ? 'Entrando...' : 'Entrar' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAdminStore } from '../stores/admin.js';

const router = useRouter();
const admin = useAdminStore();
const form = ref({ email: '', password: '' });
const error = ref('');
const isLoading = ref(false);

async function handleLogin() {
    error.value = '';
    isLoading.value = true;
    try {
        await admin.login(form.value.email, form.value.password);
        router.push('/admin/orders');
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Credenciais inválidas.';
    } finally {
        isLoading.value = false;
    }
}
</script>
