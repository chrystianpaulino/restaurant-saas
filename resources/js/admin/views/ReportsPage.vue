<template>
  <div class="p-6 space-y-8">
    <div class="flex items-center justify-between">
      <h2 class="text-2xl font-bold text-gray-800">Relatórios</h2>
      <div class="flex flex-col">
        <label class="text-xs text-gray-500 mb-1" for="report-days">Período</label>
        <select
          id="report-days"
          v-model="days"
          @change="load"
          class="border rounded-xl px-4 py-2 text-sm bg-white focus:ring-2 focus:ring-orange-500 outline-none"
        >
          <option :value="7">Últimos 7 dias</option>
          <option :value="14">Últimos 14 dias</option>
          <option :value="30">Últimos 30 dias</option>
        </select>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-3 gap-4">
      <div class="bg-white rounded-2xl shadow p-6">
        <p class="text-sm text-gray-500 mb-1">Total de pedidos</p>
        <p class="text-4xl font-black text-gray-800">{{ totalOrders }}</p>
      </div>
      <div class="bg-white rounded-2xl shadow p-6">
        <p class="text-sm text-gray-500 mb-1">Receita total</p>
        <p class="text-4xl font-black text-orange-500">{{ formatPrice(totalRevenue) }}</p>
      </div>
      <div class="bg-white rounded-2xl shadow p-6">
        <p class="text-sm text-gray-500 mb-1">Ticket médio</p>
        <p class="text-4xl font-black text-gray-800">{{ formatPrice(avgTicket) }}</p>
      </div>
    </div>

    <!-- Sales by Day -->
    <div class="bg-white rounded-2xl shadow p-6">
      <h3 class="font-bold text-gray-700 mb-4">Vendas por dia</h3>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="border-b">
            <tr>
              <th class="text-left py-2 font-semibold text-gray-600">Data</th>
              <th class="text-right py-2 font-semibold text-gray-600">Pedidos</th>
              <th class="text-right py-2 font-semibold text-gray-600">Receita</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="row in salesData" :key="row.date" class="hover:bg-gray-50">
              <td class="py-2 text-gray-700">{{ formatDateLabel(row.date) }}</td>
              <td class="py-2 text-right text-gray-600">{{ row.total_orders }}</td>
              <td class="py-2 text-right font-semibold text-orange-500">{{ formatPrice(row.revenue) }}</td>
            </tr>
            <tr v-if="salesData.length === 0">
              <td colspan="3" class="py-8 text-center text-gray-400">Sem dados para o período</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Top Products -->
    <div class="bg-white rounded-2xl shadow p-6">
      <h3 class="font-bold text-gray-700 mb-4">Produtos mais vendidos</h3>
      <div class="space-y-3">
        <div v-for="(item, idx) in topProducts" :key="item.product_name"
          class="flex items-center gap-4">
          <span class="text-lg font-black text-gray-300 w-6 text-center">{{ idx + 1 }}</span>
          <div class="flex-1">
            <p class="font-semibold text-gray-800">{{ item.product_name }}</p>
            <div class="mt-1 h-2 bg-gray-100 rounded-full overflow-hidden">
              <div class="h-full bg-orange-400 rounded-full" :style="{ width: barWidth(item.total_sold) + '%' }"></div>
            </div>
          </div>
          <div class="text-right shrink-0">
            <p class="font-bold text-gray-700">{{ item.total_sold }} un.</p>
            <p class="text-sm text-orange-500">{{ formatPrice(item.revenue) }}</p>
          </div>
        </div>
        <p v-if="topProducts.length === 0" class="text-center text-gray-400 py-4">Sem dados</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '../../shared/api.js';

const days = ref(7);
const salesData = ref([]);
const topProducts = ref([]);

const totalOrders  = computed(() => salesData.value.reduce((s, r) => s + Number(r.total_orders), 0));
const totalRevenue = computed(() => salesData.value.reduce((s, r) => s + Number(r.revenue), 0));
const avgTicket    = computed(() => totalOrders.value ? totalRevenue.value / totalOrders.value : 0);

const maxSold = computed(() => Math.max(...topProducts.value.map(p => p.total_sold), 1));
function barWidth(sold) { return Math.round((sold / maxSold.value) * 100); }

async function load() {
    const [salesRes, topRes] = await Promise.all([
        api.get('/admin/reports/sales', { params: { days: days.value } }),
        api.get('/admin/reports/top-products', { params: { limit: 10 } }),
    ]);
    salesData.value   = salesRes.data.data;
    topProducts.value = topRes.data.data;
}

function formatPrice(v) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v);
}
function formatDateLabel(d) {
    return new Date(d + 'T12:00:00').toLocaleDateString('pt-BR', { weekday: 'short', day: 'numeric', month: 'short' });
}

onMounted(load);
</script>
