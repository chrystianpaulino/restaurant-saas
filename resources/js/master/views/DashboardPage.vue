<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Sidebar + Content -->
    <div class="flex">
      <!-- Sidebar -->
      <aside class="w-64 min-h-screen bg-indigo-800 text-white p-6">
        <h2 class="text-xl font-bold mb-8">Master Admin</h2>
        <nav class="space-y-2">
          <RouterLink to="/master/dashboard" class="block px-3 py-2 rounded hover:bg-indigo-700">
            Tenants
          </RouterLink>
          <button @click="handleLogout" class="block w-full text-left px-3 py-2 rounded hover:bg-indigo-700 mt-8">
            Sair
          </button>
        </nav>
      </aside>

      <!-- Main -->
      <main class="flex-1 p-8">
        <!-- Error Banner -->
        <div v-if="fetchError" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4" role="alert">
          {{ fetchError }}
        </div>

        <!-- Stats -->
        <div v-if="stats" class="grid grid-cols-5 gap-4 mb-8">
          <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Total Tenants</p>
            <p class="text-2xl font-bold">{{ stats.tenants_count }}</p>
          </div>
          <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Ativos</p>
            <p class="text-2xl font-bold text-green-600">{{ stats.active_tenants_count }}</p>
          </div>
          <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Suspensos</p>
            <p class="text-2xl font-bold text-red-600">{{ stats.suspended_tenants_count }}</p>
          </div>
          <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Cancelados</p>
            <p class="text-2xl font-bold text-gray-600">{{ stats.cancelled_tenants_count ?? 0 }}</p>
          </div>
          <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Total Users</p>
            <p class="text-2xl font-bold">{{ stats.users_count }}</p>
          </div>
        </div>

        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
          <h1 class="text-2xl font-bold text-gray-800">Tenants</h1>
          <RouterLink
            to="/master/tenants/new"
            class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700"
          >
            Novo Tenant
          </RouterLink>
        </div>

        <!-- Search -->
        <div class="mb-4">
          <input
            v-model="search"
            @input="debouncedFetch"
            type="text"
            placeholder="Buscar por nome..."
            class="w-full max-w-md border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          />
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
          <table class="w-full text-left">
            <thead class="bg-gray-50 border-b">
              <tr>
                <th class="px-4 py-3 text-sm font-medium text-gray-500">Nome</th>
                <th class="px-4 py-3 text-sm font-medium text-gray-500">Slug</th>
                <th class="px-4 py-3 text-sm font-medium text-gray-500">Plano</th>
                <th class="px-4 py-3 text-sm font-medium text-gray-500">Status</th>
                <th class="px-4 py-3 text-sm font-medium text-gray-500">Pedidos</th>
                <th class="px-4 py-3 text-sm font-medium text-gray-500">Users</th>
                <th class="px-4 py-3 text-sm font-medium text-gray-500">Ações</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="tenant in tenants" :key="tenant.id" class="border-b hover:bg-gray-50">
                <td class="px-4 py-3">
                  <RouterLink :to="`/master/tenants/${tenant.id}`" class="text-indigo-600 hover:underline">
                    {{ tenant.name }}
                  </RouterLink>
                </td>
                <td class="px-4 py-3 text-gray-600">{{ tenant.slug }}</td>
                <td class="px-4 py-3">
                  <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">{{ tenant.plan }}</span>
                </td>
                <td class="px-4 py-3">
                  <span
                    class="px-2 py-1 text-xs rounded-full"
                    :class="tenant.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                  >
                    {{ tenant.status }}
                  </span>
                </td>
                <td class="px-4 py-3 text-gray-600">{{ tenant.orders_count ?? 0 }}</td>
                <td class="px-4 py-3 text-gray-600">{{ tenant.users_count ?? 0 }}</td>
                <td class="px-4 py-3">
                  <button
                    v-if="tenant.status === 'active'"
                    @click="toggleStatus(tenant, 'suspend')"
                    :disabled="togglingId === tenant.id"
                    class="text-red-600 hover:underline text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    {{ togglingId === tenant.id ? 'Aguarde...' : 'Suspender' }}
                  </button>
                  <button
                    v-else
                    @click="toggleStatus(tenant, 'activate')"
                    :disabled="togglingId === tenant.id"
                    class="text-green-600 hover:underline text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    {{ togglingId === tenant.id ? 'Aguarde...' : 'Ativar' }}
                  </button>
                </td>
              </tr>
              <tr v-if="tenants.length === 0">
                <td colspan="7" class="px-4 py-8 text-center text-gray-400">Nenhum tenant encontrado.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="meta.last_page > 1" class="flex justify-center mt-6 space-x-2">
          <button
            v-for="page in meta.last_page"
            :key="page"
            @click="fetchTenants(page)"
            class="px-3 py-1 rounded text-sm"
            :class="page === meta.current_page ? 'bg-indigo-600 text-white' : 'bg-white border text-gray-600 hover:bg-gray-50'"
          >
            {{ page }}
          </button>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { api, useMasterAuthStore } from '../stores/auth.js';

const auth = useMasterAuthStore();
const router = useRouter();

const tenants = ref([]);
const meta = ref({});
const stats = ref(null);
const search = ref('');
const loading = ref(false);
const fetchError = ref(null);
const togglingId = ref(null);

let debounceTimer = null;

function debouncedFetch() {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => fetchTenants(1), 300);
}

function handleAuthError(e) {
  if (e.response?.status === 401) {
    auth.logout();
    router.push('/master/login');
    return true;
  }
  return false;
}

async function fetchTenants(page = 1) {
  loading.value = true;
  fetchError.value = null;
  try {
    const params = { page };
    if (search.value) params.search = search.value;

    const { data } = await api.get('/master/tenants', { params });
    tenants.value = data.data;
    meta.value = data.meta;
  } catch (e) {
    if (handleAuthError(e)) return;
    fetchError.value = 'Falha ao carregar tenants. Tente novamente.';
  } finally {
    loading.value = false;
  }
}

async function fetchStats() {
  try {
    const { data } = await api.get('/master/stats');
    stats.value = data;
  } catch (e) {
    if (handleAuthError(e)) return;
    fetchError.value = 'Falha ao carregar estatisticas. Tente novamente.';
  }
}

async function toggleStatus(tenant, action) {
  if (togglingId.value === tenant.id) return;
  togglingId.value = tenant.id;
  try {
    await api.post(`/master/tenants/${tenant.id}/${action}`);
    await fetchTenants(meta.value.current_page);
    await fetchStats();
  } catch (e) {
    if (handleAuthError(e)) return;
    fetchError.value = `Falha ao ${action === 'suspend' ? 'suspender' : 'ativar'} tenant. Tente novamente.`;
  } finally {
    togglingId.value = null;
  }
}

function handleLogout() {
  auth.logout();
  router.push('/master/login');
}

onMounted(() => {
  fetchTenants();
  fetchStats();
});
</script>
