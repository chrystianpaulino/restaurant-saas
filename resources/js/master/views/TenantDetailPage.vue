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
        <div v-if="tenant" class="max-w-2xl">
          <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-800">{{ tenant.name }}</h1>
            <span
              class="px-3 py-1 text-sm rounded-full"
              :class="tenant.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
            >
              {{ tenant.status }}
            </span>
          </div>

          <div class="bg-white rounded-lg shadow p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div>
                <p class="text-sm text-gray-500">Slug</p>
                <p class="font-medium">{{ tenant.slug }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">Plano</p>
                <p class="font-medium">{{ tenant.plan }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">Pedidos</p>
                <p class="font-medium">{{ tenant.orders_count ?? 0 }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">Usuarios</p>
                <p class="font-medium">{{ tenant.users_count ?? 0 }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">Criado em</p>
                <p class="font-medium">{{ tenant.created_at ? new Date(tenant.created_at).toLocaleDateString('pt-BR') : '-' }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500">Trial expira em</p>
                <p class="font-medium">{{ tenant.trial_ends_at ? new Date(tenant.trial_ends_at).toLocaleDateString('pt-BR') : '-' }}</p>
              </div>
            </div>

            <div class="flex space-x-3 pt-4 border-t">
              <button
                type="button"
                v-if="tenant.status === 'active'"
                @click="toggleStatus('suspend')"
                class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700"
              >
                Suspender
              </button>
              <button
                type="button"
                v-else
                @click="toggleStatus('activate')"
                class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700"
              >
                Ativar
              </button>
              <RouterLink
                to="/master/dashboard"
                class="bg-gray-200 text-gray-700 px-4 py-2 rounded hover:bg-gray-300"
              >
                Voltar
              </RouterLink>
            </div>
          </div>
        </div>

        <div v-else class="text-gray-400" role="status" aria-live="polite">
          Carregando...
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import { api } from '../stores/auth.js';

const route = useRoute();
const tenant = ref(null);

async function fetchTenant() {
  const { data } = await api.get(`/master/tenants/${route.params.id}`);
  tenant.value = data.data;
}

async function toggleStatus(action) {
  await api.post(`/master/tenants/${route.params.id}/${action}`);
  await fetchTenant();
}

onMounted(fetchTenant);
</script>
