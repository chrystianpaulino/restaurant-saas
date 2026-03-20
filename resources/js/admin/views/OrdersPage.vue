<template>
  <div class="p-4 sm:p-6">
    <div class="max-w-6xl mx-auto space-y-4">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <div class="flex items-center gap-2">
            <h2 class="text-2xl font-bold text-gray-900">Pedidos</h2>
            <span
              v-if="connected"
              class="inline-block w-2.5 h-2.5 rounded-full bg-green-500 animate-pulse"
              title="Atualização em tempo real ativa"
              aria-label="Conectado em tempo real"
            ></span>
          </div>
          <p class="text-sm text-gray-500 mt-1">
            Acompanhe status, cliente e total com filtros rápidos.
          </p>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
          <div class="flex flex-col">
            <label class="text-xs text-gray-500 mb-1" for="order-status">Status</label>
            <Select
              id="order-status"
              v-model="filters.status"
              @update:modelValue="load"
            >
              <option value="">Todos os status</option>
              <option value="pending">Pendente</option>
              <option value="in_progress">Em preparo</option>
              <option value="ready">Pronto</option>
              <option value="delivered">Entregue</option>
              <option value="cancelled">Cancelado</option>
            </Select>
          </div>

          <div class="flex flex-col">
            <label class="text-xs text-gray-500 mb-1" for="order-date">Data</label>
            <Input
              id="order-date"
              type="date"
              v-model="filters.date"
              @update:modelValue="load"
            />
          </div>
        </div>
      </div>

      <div v-if="isLoading" class="flex justify-center py-20" role="status" aria-live="polite">
        <div class="w-12 h-12 border-4 border-orange-500 border-t-transparent rounded-full animate-spin"></div>
      </div>

      <div
        v-else-if="error"
        class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-5"
        role="alert"
        aria-live="polite"
      >
        <div class="flex items-start justify-between gap-4">
          <div class="min-w-0">
            <div class="text-sm font-bold mb-1">Não foi possível carregar os pedidos</div>
            <div class="text-sm text-red-700 break-words">{{ error }}</div>
          </div>
          <Button variant="secondary" size="sm" type="button" @click="load()">Tentar novamente</Button>
        </div>
      </div>

      <TableCard v-else>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[900px] text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
              <tr>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Pedido</th>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Cliente</th>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Tipo</th>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Status</th>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Total</th>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Data</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="order in orders"
                :key="order.id"
                class="odd:bg-white even:bg-gray-50 hover:bg-gray-100/70 transition-colors"
              >
                <td class="px-5 py-4 font-bold text-orange-600">{{ order.public_identifier }}</td>
                <td class="px-5 py-4 text-gray-800">{{ order.customer_name }}</td>
                <td class="px-5 py-4 text-gray-600">{{ order.order_type === 'dine_in' ? 'Mesa' : 'Viagem' }}</td>
                <td class="px-5 py-4">
                  <Badge :tone="statusTone(order.status)" :label="statusLabel(order.status)" />
                </td>
                <td class="px-5 py-4 font-semibold text-gray-900">{{ formatPrice(order.total_amount) }}</td>
                <td class="px-5 py-4 text-gray-500 text-xs">{{ formatDate(order.created_at) }}</td>
              </tr>

              <tr v-if="orders.length === 0">
                <td colspan="6" class="px-5 py-14 text-center">
                  <div class="mx-auto max-w-sm">
                    <div class="text-4xl mb-2">🧾</div>
                    <p class="text-gray-800 font-bold">Nenhum pedido encontrado</p>
                    <p class="text-sm text-gray-500 mt-1">Ajuste seus filtros para ver resultados.</p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="flex items-center justify-between px-5 py-4 border-t bg-gray-50">
          <p class="text-sm text-gray-600">{{ meta.total }} pedidos</p>

          <div class="flex items-center gap-3">
            <Button
              variant="secondary"
              :disabled="meta.current_page <= 1"
              @click="changePage(meta.current_page - 1)"
            >
              ← Anterior
            </Button>

            <span class="text-sm text-gray-600 font-semibold">
              {{ meta.current_page }} / {{ meta.last_page }}
            </span>

            <Button
              variant="secondary"
              :disabled="meta.current_page >= meta.last_page"
              @click="changePage(meta.current_page + 1)"
            >
              Próximo →
            </Button>
          </div>
        </div>
      </TableCard>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import api from '../../shared/api.js';
import { createEcho, disconnectEcho } from '../../shared/useEcho.js';
import { useAdminStore } from '../stores/admin.js';
import Button from '../components/ui/Button.vue';
import Input from '../components/ui/Input.vue';
import Select from '../components/ui/Select.vue';
import Badge from '../components/ui/Badge.vue';
import TableCard from '../components/ui/TableCard.vue';

const adminStore = useAdminStore();
const { token, user } = adminStore;
const connected = ref(false);

const orders = ref([]);
const meta = ref({ total: 0, current_page: 1, last_page: 1, per_page: 20 });
const filters = ref({ status: '', date: '' });
const isLoading = ref(false);
const error = ref(null);

async function load(page = 1) {
    isLoading.value = true;
    error.value = null;
    try {
        const params = { page, per_page: 20 };
        if (filters.value.status) params.status = filters.value.status;
        if (filters.value.date)   params.date   = filters.value.date;
        const { data } = await api.get('/admin/orders', { params });
        orders.value = data.data;
        meta.value   = data.meta;
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Falha ao carregar pedidos.';
    } finally {
        isLoading.value = false;
    }
}

function changePage(p) { if (p >= 1 && p <= meta.value.last_page) load(p); }

const statusMap = {
    pending:     { label: 'Pendente',   tone: 'warning' },
    in_progress: { label: 'Em preparo', tone: 'warning' },
    ready:       { label: 'Pronto',     tone: 'success' },
    delivered:   { label: 'Entregue',   tone: 'info' },
    cancelled:   { label: 'Cancelado',  tone: 'danger' },
};

function statusLabel(s) { return statusMap[s]?.label ?? s; }
function statusTone(s) { return statusMap[s]?.tone ?? 'neutral'; }

function formatPrice(v) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v);
}
function formatDate(d) {
    return new Date(d).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
}

onMounted(async () => {
    await load();

    if (!user?.tenant_id) return;

    const echo = createEcho(token);
    const channel = echo.private(`tenant.${user.tenant_id}.admin`);

    channel.subscribed(() => {
        connected.value = true;
    });

    channel.listen('.order.created', (e) => {
        const isFirstPage = meta.value.current_page === 1;
        const noStatusFilter = !filters.value.status;
        if (isFirstPage && noStatusFilter) {
            orders.value.unshift(e.order);
            meta.value.total += 1;
        }
    });

    channel.listen('.order.status_updated', (e) => {
        const existing = orders.value.find((o) => o.id === e.order.id);
        if (existing) {
            existing.status = e.order.status;
        }
    });
});

onUnmounted(() => {
    disconnectEcho();
});
</script>
