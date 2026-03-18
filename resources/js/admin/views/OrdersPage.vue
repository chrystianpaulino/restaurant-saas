<template>
  <div class="p-6">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-2xl font-bold text-gray-800">Pedidos</h2>
      <div class="flex gap-3">
        <select v-model="filters.status" @change="load"
          class="border rounded-xl px-4 py-2 text-sm bg-white focus:ring-2 focus:ring-orange-500 outline-none">
          <option value="">Todos os status</option>
          <option value="pending">Pendente</option>
          <option value="in_progress">Em preparo</option>
          <option value="ready">Pronto</option>
          <option value="delivered">Entregue</option>
          <option value="cancelled">Cancelado</option>
        </select>
        <input v-model="filters.date" @change="load" type="date"
          class="border rounded-xl px-4 py-2 text-sm bg-white focus:ring-2 focus:ring-orange-500 outline-none" />
      </div>
    </div>

    <div v-if="isLoading" class="flex justify-center py-20">
      <div class="w-10 h-10 border-4 border-orange-500 border-t-transparent rounded-full animate-spin"></div>
    </div>

    <div v-else class="bg-white rounded-2xl shadow overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b">
          <tr>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Pedido</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Cliente</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Tipo</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Status</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Total</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Data</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="order in orders" :key="order.id" class="hover:bg-gray-50">
            <td class="px-4 py-3 font-bold text-orange-500">{{ order.public_identifier }}</td>
            <td class="px-4 py-3 text-gray-700">{{ order.customer_name }}</td>
            <td class="px-4 py-3 text-gray-500">{{ order.order_type === 'dine_in' ? 'Mesa' : 'Viagem' }}</td>
            <td class="px-4 py-3">
              <span :class="['px-3 py-1 rounded-full text-xs font-bold', statusClass(order.status)]">
                {{ statusLabel(order.status) }}
              </span>
            </td>
            <td class="px-4 py-3 font-semibold">{{ formatPrice(order.total_amount) }}</td>
            <td class="px-4 py-3 text-gray-500 text-xs">{{ formatDate(order.created_at) }}</td>
          </tr>
          <tr v-if="orders.length === 0">
            <td colspan="6" class="px-4 py-12 text-center text-gray-400">Nenhum pedido encontrado</td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div class="flex items-center justify-between px-4 py-3 border-t bg-gray-50">
        <p class="text-sm text-gray-500">{{ meta.total }} pedidos</p>
        <div class="flex gap-2">
          <button @click="changePage(meta.current_page - 1)" :disabled="meta.current_page <= 1"
            class="px-3 py-1 text-sm border rounded-lg disabled:opacity-40 hover:bg-gray-100">← Anterior</button>
          <span class="px-3 py-1 text-sm text-gray-600">{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button @click="changePage(meta.current_page + 1)" :disabled="meta.current_page >= meta.last_page"
            class="px-3 py-1 text-sm border rounded-lg disabled:opacity-40 hover:bg-gray-100">Próximo →</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '../../shared/api.js';

const orders = ref([]);
const meta = ref({ total: 0, current_page: 1, last_page: 1, per_page: 20 });
const filters = ref({ status: '', date: '' });
const isLoading = ref(false);

async function load(page = 1) {
    isLoading.value = true;
    try {
        const params = { page, per_page: 20 };
        if (filters.value.status) params.status = filters.value.status;
        if (filters.value.date)   params.date   = filters.value.date;
        const { data } = await api.get('/admin/orders', { params });
        orders.value = data.data;
        meta.value   = data.meta;
    } finally {
        isLoading.value = false;
    }
}

function changePage(p) { if (p >= 1 && p <= meta.value.last_page) load(p); }

const statusMap = {
    pending:     { label: 'Pendente',   cls: 'bg-gray-100 text-gray-700' },
    in_progress: { label: 'Em preparo', cls: 'bg-yellow-100 text-yellow-700' },
    ready:       { label: 'Pronto',     cls: 'bg-green-100 text-green-700' },
    delivered:   { label: 'Entregue',   cls: 'bg-blue-100 text-blue-700' },
    cancelled:   { label: 'Cancelado',  cls: 'bg-red-100 text-red-700' },
};

function statusLabel(s) { return statusMap[s]?.label ?? s; }
function statusClass(s)  { return statusMap[s]?.cls   ?? ''; }

function formatPrice(v) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v);
}
function formatDate(d) {
    return new Date(d).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
}

onMounted(() => load());
</script>
