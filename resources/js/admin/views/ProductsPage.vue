<template>
  <div class="p-4 sm:p-6">
    <div class="max-w-6xl mx-auto">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between mb-6">
        <div>
          <h2 class="text-2xl font-bold text-gray-900">Produtos</h2>
          <p class="text-sm text-gray-500 mt-1">Gerencie itens do cardápio e disponibilidade.</p>
        </div>
        <Button variant="primary" size="md" type="button" @click="openForm()">
          + Novo produto
        </Button>
      </div>

      <div v-if="isLoading" class="flex justify-center py-20" role="status" aria-live="polite">
        <div class="w-12 h-12 border-4 border-orange-500 border-t-transparent rounded-full animate-spin"></div>
      </div>

      <div
        v-else-if="products.length === 0"
        class="bg-white rounded-2xl shadow p-10 text-center border border-gray-200"
        role="status"
        aria-live="polite"
      >
        <div class="text-4xl mb-2">🍔</div>
        <h3 class="text-lg font-bold text-gray-900">Nenhum produto cadastrado</h3>
        <p class="text-sm text-gray-500 mt-1">Crie seu primeiro produto para começar a vender.</p>
        <div class="mt-5 flex justify-center">
          <Button variant="primary" size="md" type="button" @click="openForm()">
            + Novo produto
          </Button>
        </div>
      </div>

      <div v-else class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        <div v-for="product in products" :key="product.id"
          class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
          <div class="aspect-video bg-gray-100 flex items-center justify-center text-4xl">
            <img v-if="product.image_path" :src="`/storage/${product.image_path}`" class="w-full h-full object-cover" />
            <span v-else>🍔</span>
          </div>
          <div class="p-4">
            <div class="flex items-start justify-between gap-2 mb-1">
              <h3 class="font-bold text-gray-900 leading-tight">{{ product.name }}</h3>
              <Badge
                :tone="product.is_available ? 'success' : 'danger'"
                :label="product.is_available ? 'Ativo' : 'Inativo'"
              />
            </div>
            <p class="text-sm text-gray-500 mb-2">{{ product.category?.name }}</p>
            <div class="flex items-center justify-between">
              <span class="text-lg font-bold text-orange-600">{{ formatPrice(product.price) }}</span>
              <div class="flex gap-2">
                <button type="button" @click="openForm(product)" class="text-sm text-blue-700 hover:text-blue-900 font-semibold">Editar</button>
                <button type="button" @click="deleteProduct(product.id)" class="text-sm text-red-700 hover:text-red-900 font-semibold">Excluir</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div
      v-if="showForm"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
      role="dialog"
      aria-modal="true"
    >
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
          <p v-if="formError" class="text-red-500 text-sm" role="alert" aria-live="polite">{{ formError }}</p>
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
import Button from '../components/ui/Button.vue';
import Badge from '../components/ui/Badge.vue';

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
