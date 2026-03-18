<template>
  <div class="p-6">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-2xl font-bold text-gray-800">Produtos</h2>
      <button @click="openForm()" class="px-5 py-2.5 bg-orange-500 hover:bg-orange-400 text-white font-bold rounded-xl transition-all">
        + Novo produto
      </button>
    </div>

    <div v-if="isLoading" class="flex justify-center py-20">
      <div class="w-10 h-10 border-4 border-orange-500 border-t-transparent rounded-full animate-spin"></div>
    </div>

    <div v-else class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <div v-for="product in products" :key="product.id"
        class="bg-white rounded-2xl shadow overflow-hidden hover:shadow-md transition-shadow">
        <div class="aspect-video bg-gray-100 flex items-center justify-center text-4xl">
          <img v-if="product.image_path" :src="`/storage/${product.image_path}`" class="w-full h-full object-cover" />
          <span v-else>🍔</span>
        </div>
        <div class="p-4">
          <div class="flex items-start justify-between gap-2 mb-1">
            <h3 class="font-bold text-gray-800 leading-tight">{{ product.name }}</h3>
            <span :class="['text-xs px-2 py-0.5 rounded-full shrink-0', product.is_available ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700']">
              {{ product.is_available ? 'Ativo' : 'Inativo' }}
            </span>
          </div>
          <p class="text-sm text-gray-500 mb-2">{{ product.category?.name }}</p>
          <div class="flex items-center justify-between">
            <span class="text-lg font-bold text-orange-500">{{ formatPrice(product.price) }}</span>
            <div class="flex gap-2">
              <button @click="openForm(product)" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Editar</button>
              <button @click="deleteProduct(product.id)" class="text-sm text-red-500 hover:text-red-700 font-medium">Excluir</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
      <div class="bg-white rounded-3xl p-8 w-full max-w-lg shadow-2xl max-h-[90vh] overflow-y-auto">
        <h3 class="text-xl font-bold mb-6">{{ form.id ? 'Editar produto' : 'Novo produto' }}</h3>
        <form @submit.prevent="saveProduct" class="space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Nome *</label>
              <input v-model="form.name" required class="input" placeholder="Ex: X-Burguer" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Categoria *</label>
              <select v-model="form.category_id" required class="input">
                <option value="">Selecionar...</option>
                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Preço *</label>
              <input v-model="form.price" type="number" step="0.01" min="0" required class="input" placeholder="0.00" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Tempo preparo (min)</label>
              <input v-model="form.preparation_time" type="number" min="1" class="input" placeholder="15" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Ordem</label>
              <input v-model="form.sort_order" type="number" min="0" class="input" placeholder="0" />
            </div>
            <div class="col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
              <textarea v-model="form.description" rows="3" class="input resize-none" placeholder="Descrição do produto..."></textarea>
            </div>
            <div class="col-span-2 flex items-center gap-3">
              <input v-model="form.is_available" type="checkbox" id="available" class="w-5 h-5 accent-orange-500" />
              <label for="available" class="text-sm font-medium text-gray-700">Disponível para venda</label>
            </div>
          </div>
          <p v-if="formError" class="text-red-500 text-sm">{{ formError }}</p>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="showForm = false" class="flex-1 py-3 border rounded-xl font-semibold hover:bg-gray-50 transition-colors">Cancelar</button>
            <button type="submit" :disabled="isSaving" class="flex-1 py-3 bg-orange-500 hover:bg-orange-400 text-white font-bold rounded-xl disabled:opacity-50 transition-all">
              {{ isSaving ? 'Salvando...' : 'Salvar' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '../../shared/api.js';

const products = ref([]);
const categories = ref([]);
const isLoading = ref(false);
const showForm = ref(false);
const isSaving = ref(false);
const formError = ref('');
const form = ref(defaultForm());

function defaultForm() {
    return { id: null, name: '', category_id: '', price: '', description: '', preparation_time: 15, sort_order: 0, is_available: true };
}

async function load() {
    isLoading.value = true;
    try {
        const [prodRes, catRes] = await Promise.all([
            api.get('/admin/products'),
            api.get('/admin/categories'),
        ]);
        products.value = prodRes.data.data;
        categories.value = catRes.data.data;
    } finally {
        isLoading.value = false;
    }
}

function openForm(product = null) {
    formError.value = '';
    form.value = product
        ? { ...product, category_id: product.category?.id ?? product.category_id }
        : defaultForm();
    showForm.value = true;
}

async function saveProduct() {
    formError.value = '';
    isSaving.value = true;
    try {
        if (form.value.id) {
            const { data } = await api.put(`/admin/products/${form.value.id}`, form.value);
            const idx = products.value.findIndex(p => p.id === form.value.id);
            if (idx !== -1) products.value[idx] = data.data;
        } else {
            const { data } = await api.post('/admin/products', form.value);
            products.value.unshift(data.data);
        }
        showForm.value = false;
    } catch (e) {
        formError.value = e.response?.data?.message ?? 'Erro ao salvar produto.';
    } finally {
        isSaving.value = false;
    }
}

async function deleteProduct(id) {
    if (!confirm('Excluir este produto?')) return;
    await api.delete(`/admin/products/${id}`);
    products.value = products.value.filter(p => p.id !== id);
}

function formatPrice(v) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v);
}

onMounted(load);
</script>

<style scoped>
@reference "../../../css/app.css";
.input { @apply w-full border rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-orange-500 outline-none; }
</style>
