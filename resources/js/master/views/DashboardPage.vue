<template>
  <MasterLayout @logout="handleLogout">
    <div class="p-4 sm:p-6">
      <div class="max-w-6xl mx-auto space-y-5">
        <!-- Error Banner -->
        <div
          v-if="fetchError"
          class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl shadow-sm"
          role="alert"
          aria-live="polite"
        >
          {{ fetchError }}
        </div>

        <!-- KPI Cards -->
        <div
          v-if="stats"
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4"
        >
          <Card class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-xl bg-indigo-600/10 text-indigo-700 flex items-center justify-center ring-1 ring-indigo-600/15" aria-hidden="true">
                🏢
              </div>
              <div class="min-w-0">
                <p class="text-sm text-gray-500 font-medium">Total Tenants</p>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ stats.total_tenants }}</p>
              </div>
            </div>
          </Card>

          <Card class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-xl bg-green-600/10 text-green-700 flex items-center justify-center ring-1 ring-green-600/15" aria-hidden="true">
                ✅
              </div>
              <div class="min-w-0">
                <p class="text-sm text-gray-500 font-medium">Ativos</p>
                <p class="text-2xl font-bold text-green-700 tabular-nums">{{ stats.active_tenants }}</p>
              </div>
            </div>
          </Card>

          <Card class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-xl bg-yellow-600/10 text-yellow-700 flex items-center justify-center ring-1 ring-yellow-600/15" aria-hidden="true">
                ⏸
              </div>
              <div class="min-w-0">
                <p class="text-sm text-gray-500 font-medium">Suspensos</p>
                <p class="text-2xl font-bold text-yellow-700 tabular-nums">{{ stats.suspended_tenants }}</p>
              </div>
            </div>
          </Card>

          <Card class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-xl bg-gray-600/10 text-gray-700 flex items-center justify-center ring-1 ring-gray-600/15" aria-hidden="true">
                ⛔
              </div>
              <div class="min-w-0">
                <p class="text-sm text-gray-500 font-medium">Cancelados</p>
                <p class="text-2xl font-bold text-gray-700 tabular-nums">{{ stats.cancelled_tenants }}</p>
              </div>
            </div>
          </Card>

          <Card class="p-4">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-xl bg-indigo-500/10 text-indigo-700 flex items-center justify-center ring-1 ring-indigo-500/15" aria-hidden="true">
                👥
              </div>
              <div class="min-w-0">
                <p class="text-sm text-gray-500 font-medium">Total Users</p>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ stats.total_users }}</p>
              </div>
            </div>
          </Card>
        </div>

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
          <div>
            <h1 class="text-2xl font-bold text-gray-900">Tenants</h1>
            <p class="text-sm text-gray-500 mt-1">Visao geral do SaaS e acao rapida para ativar/suspender.</p>
          </div>

          <RouterLink
            to="/master/tenants/new"
            class="inline-flex items-center justify-center rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white px-5 py-2.5 text-sm font-semibold shadow-sm transition-colors"
          >
            + Novo Tenant
          </RouterLink>
        </div>

        <!-- Search -->
        <div class="flex flex-col sm:flex-row sm:items-end gap-3 sm:gap-4">
          <div class="flex-1">
            <label for="tenant-search" class="block text-xs font-medium text-gray-500 mb-1">Buscar</label>
            <input
              id="tenant-search"
              v-model="search"
              @input="debouncedFetch"
              type="text"
              placeholder="Buscar por nome..."
              class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500"
            />
          </div>
        </div>

        <!-- Table Card -->
        <Card>
          <div class="overflow-x-auto">
            <div v-if="loading" class="min-h-[240px] flex items-center justify-center p-6" role="status" aria-live="polite">
              <div class="w-10 h-10 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin" aria-hidden="true"></div>
              <span class="ml-3 text-sm text-gray-600 font-medium">Carregando...</span>
            </div>

            <template v-else>
              <table class="w-full text-left min-w-[920px]">
                <thead class="bg-gray-50 border-b border-gray-200">
                  <tr>
                    <th class="px-5 py-3 text-sm font-semibold text-gray-600">Nome</th>
                    <th class="px-5 py-3 text-sm font-semibold text-gray-600">Slug</th>
                    <th class="px-5 py-3 text-sm font-semibold text-gray-600">Plano</th>
                    <th class="px-5 py-3 text-sm font-semibold text-gray-600">Status</th>
                    <th class="px-5 py-3 text-sm font-semibold text-gray-600">Pedidos</th>
                    <th class="px-5 py-3 text-sm font-semibold text-gray-600">Users</th>
                    <th class="px-5 py-3 text-sm font-semibold text-gray-600">Ações</th>
                  </tr>
                </thead>

                <tbody>
                  <tr
                    v-for="tenant in tenants"
                    :key="tenant.id"
                    class="border-b last:border-b-0 odd:bg-white even:bg-gray-50 hover:bg-gray-100/80 transition-colors"
                  >
                    <td class="px-5 py-4">
                      <RouterLink
                        :to="`/master/tenants/${tenant.id}`"
                        class="text-indigo-700 hover:text-indigo-600 font-semibold transition-colors"
                      >
                        {{ tenant.name }}
                      </RouterLink>
                    </td>
                    <td class="px-5 py-4 text-gray-600 font-mono text-xs">{{ tenant.slug }}</td>
                    <td class="px-5 py-4">
                      <Badge :label="tenant.plan" tone="info" />
                    </td>
                    <td class="px-5 py-4">
                      <Badge :label="tenant.status" :tone="statusTone(tenant.status)" />
                    </td>
                    <td class="px-5 py-4 text-gray-700 tabular-nums">{{ tenant.orders_count ?? 0 }}</td>
                    <td class="px-5 py-4 text-gray-700 tabular-nums">{{ tenant.users_count ?? 0 }}</td>
                    <td class="px-5 py-4">
                      <div class="flex items-center gap-2">
                        <Button
                          v-if="tenant.status === 'active'"
                          size="sm"
                          variant="danger"
                          :disabled="togglingId === tenant.id"
                          @click="toggleStatus(tenant, 'suspend')"
                        >
                          {{ togglingId === tenant.id ? 'Aguarde...' : 'Suspender' }}
                        </Button>
                        <Button
                          v-else
                          size="sm"
                          variant="primary"
                          :disabled="togglingId === tenant.id"
                          @click="toggleStatus(tenant, 'activate')"
                        >
                          {{ togglingId === tenant.id ? 'Aguarde...' : 'Ativar' }}
                        </Button>
                      </div>
                    </td>
                  </tr>

                  <tr v-if="!tenants.length">
                    <td colspan="7" class="px-5 py-14 text-center">
                      <div class="mx-auto max-w-sm">
                        <div class="text-5xl mb-3" aria-hidden="true">🏷️</div>
                        <p class="text-gray-900 font-bold">Nenhum tenant encontrado</p>
                        <p class="text-sm text-gray-500 mt-1">Tente ajustar o termo de busca ou crie um novo tenant.</p>
                        <div class="mt-4">
                          <RouterLink
                            to="/master/tenants/new"
                            class="inline-flex items-center justify-center rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 text-sm font-semibold shadow-sm transition-colors"
                          >
                            + Criar Tenant
                          </RouterLink>
                        </div>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </template>
          </div>
        </Card>

        <!-- Pagination -->
        <div v-if="meta?.last_page > 1" class="flex items-center justify-between gap-3 pt-1">
          <p class="text-sm text-gray-600">{{ meta.total }} tenants</p>
          <div class="flex items-center gap-2">
            <Button
              size="sm"
              variant="secondary"
              :disabled="meta.current_page <= 1"
              @click="fetchTenants(meta.current_page - 1)"
            >
              ← Anterior
            </Button>
            <span class="text-sm font-semibold text-gray-700 tabular-nums">
              {{ meta.current_page }} / {{ meta.last_page }}
            </span>
            <Button
              size="sm"
              variant="secondary"
              :disabled="meta.current_page >= meta.last_page"
              @click="fetchTenants(meta.current_page + 1)"
            >
              Próximo →
            </Button>
          </div>
        </div>
      </div>
    </div>
  </MasterLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import MasterLayout from '../components/MasterLayout.vue';
import Card from '../components/ui/Card.vue';
import Button from '../components/ui/Button.vue';
import Badge from '../components/ui/Badge.vue';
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

function statusTone(status) {
  if (status === 'active') return 'success';
  if (status === 'suspended') return 'warning';
  if (status === 'cancelled') return 'danger';
  return 'neutral';
}
</script>
