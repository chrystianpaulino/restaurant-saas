<template>
  <div class="min-h-screen bg-gray-50">
    <div class="flex">
      <!-- Sidebar -->
      <aside class="w-64 min-h-screen bg-indigo-800 text-white p-6">
        <h2 class="text-xl font-bold mb-8">Master Admin</h2>
        <nav class="space-y-2">
          <RouterLink to="/master/dashboard" class="block px-3 py-2 rounded hover:bg-indigo-700">
            Tenants
          </RouterLink>
        </nav>
      </aside>

      <!-- Main -->
      <main class="flex-1 p-8">
        <div class="max-w-2xl">
          <h1 class="text-2xl font-bold text-gray-800 mb-6">Novo Tenant</h1>

          <div v-if="error" class="bg-red-50 text-red-600 p-3 rounded mb-4 text-sm">
            {{ error }}
          </div>

          <div v-if="validationErrors" class="bg-red-50 text-red-600 p-3 rounded mb-4 text-sm">
            <ul class="list-disc pl-4">
              <li v-for="(msgs, field) in validationErrors" :key="field">
                {{ msgs[0] }}
              </li>
            </ul>
          </div>

          <form @submit.prevent="handleSubmit" class="bg-white rounded-lg shadow p-6 space-y-4">
            <h2 class="text-lg font-semibold text-gray-700 mb-2">Dados do Restaurante</h2>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Nome</label>
              <input
                v-model="form.name"
                type="text"
                required
                class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Slug</label>
              <input
                v-model="form.slug"
                type="text"
                required
                placeholder="meu-restaurante"
                class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Plano</label>
              <select
                v-model="form.plan"
                required
                class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="">Selecionar...</option>
                <option value="starter">Starter</option>
                <option value="professional">Professional</option>
                <option value="enterprise">Enterprise</option>
              </select>
            </div>

            <hr class="my-4" />
            <h2 class="text-lg font-semibold text-gray-700 mb-2">Admin do Restaurante</h2>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Nome do Admin</label>
              <input
                v-model="form.admin_name"
                type="text"
                required
                class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">E-mail do Admin</label>
              <input
                v-model="form.admin_email"
                type="email"
                required
                class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Senha do Admin</label>
              <input
                v-model="form.admin_password"
                type="password"
                required
                minlength="8"
                class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div class="flex space-x-3 pt-4">
              <button
                type="submit"
                :disabled="loading"
                class="bg-indigo-600 text-white px-6 py-2 rounded hover:bg-indigo-700 disabled:opacity-50"
              >
                {{ loading ? 'Criando...' : 'Criar Tenant' }}
              </button>
              <RouterLink
                to="/master/dashboard"
                class="bg-gray-200 text-gray-700 px-6 py-2 rounded hover:bg-gray-300"
              >
                Cancelar
              </RouterLink>
            </div>
          </form>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { api } from '../stores/auth.js';

const router = useRouter();

const form = ref({
  name: '',
  slug: '',
  plan: '',
  admin_name: '',
  admin_email: '',
  admin_password: '',
});

const error = ref('');
const validationErrors = ref(null);
const loading = ref(false);

async function handleSubmit() {
  error.value = '';
  validationErrors.value = null;
  loading.value = true;

  try {
    await api.post('/master/tenants', form.value);
    router.push('/master/dashboard');
  } catch (e) {
    if (e.response?.status === 422) {
      validationErrors.value = e.response.data.errors;
    } else {
      error.value = e.response?.data?.message || 'Erro ao criar tenant.';
    }
  } finally {
    loading.value = false;
  }
}
</script>
