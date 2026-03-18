<template>
  <div class="p-6">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-2xl font-bold text-gray-800">Categorias</h2>
      <button @click="openForm()" class="px-5 py-2.5 bg-orange-500 hover:bg-orange-400 text-white font-bold rounded-xl transition-all">
        + Nova categoria
      </button>
    </div>

    <div class="bg-white rounded-2xl shadow overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b">
          <tr>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Nome</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Slug</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Ordem</th>
            <th class="px-4 py-3 text-left font-semibold text-gray-600">Status</th>
            <th class="px-4 py-3"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="cat in categories" :key="cat.id" class="hover:bg-gray-50">
            <td class="px-4 py-3 font-semibold text-gray-800">{{ cat.name }}</td>
            <td class="px-4 py-3 text-gray-500 font-mono text-xs">{{ cat.slug }}</td>
            <td class="px-4 py-3 text-gray-500">{{ cat.sort_order }}</td>
            <td class="px-4 py-3">
              <span :class="['px-3 py-1 rounded-full text-xs font-bold', cat.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500']">
                {{ cat.is_active ? 'Ativa' : 'Inativa' }}
              </span>
            </td>
            <td class="px-4 py-3 text-right">
              <button @click="openForm(cat)" class="text-sm text-blue-600 hover:text-blue-800 font-medium mr-3">Editar</button>
              <button @click="deleteCategory(cat.id)" class="text-sm text-red-500 hover:text-red-700 font-medium">Excluir</button>
            </td>
          </tr>
          <tr v-if="categories.length === 0">
            <td colspan="5" class="px-4 py-12 text-center text-gray-400">Nenhuma categoria cadastrada</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal -->
    <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
      <div class="bg-white rounded-3xl p-8 w-full max-w-md shadow-2xl">
        <h3 class="text-xl font-bold mb-6">{{ form.id ? 'Editar categoria' : 'Nova categoria' }}</h3>
        <form @submit.prevent="saveCategory" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nome *</label>
            <input v-model="form.name" required class="w-full border rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-orange-500 outline-none" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Descrição</label>
            <textarea v-model="form.description" rows="2" class="w-full border rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-orange-500 outline-none resize-none"></textarea>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Ordem</label>
            <input v-model="form.sort_order" type="number" min="0" class="w-full border rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-orange-500 outline-none" />
          </div>
          <div class="flex items-center gap-3">
            <input v-model="form.is_active" type="checkbox" id="active" class="w-5 h-5 accent-orange-500" />
            <label for="active" class="text-sm font-medium text-gray-700">Categoria ativa</label>
          </div>
          <p v-if="formError" class="text-red-500 text-sm">{{ formError }}</p>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="showForm = false" class="flex-1 py-3 border rounded-xl font-semibold hover:bg-gray-50">Cancelar</button>
            <button type="submit" :disabled="isSaving" class="flex-1 py-3 bg-orange-500 hover:bg-orange-400 text-white font-bold rounded-xl disabled:opacity-50">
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

const categories = ref([]);
const showForm = ref(false);
const isSaving = ref(false);
const formError = ref('');
const form = ref({ id: null, name: '', description: '', sort_order: 0, is_active: true });

async function load() {
    const { data } = await api.get('/admin/categories');
    categories.value = data.data;
}

function openForm(cat = null) {
    formError.value = '';
    form.value = cat ? { ...cat } : { id: null, name: '', description: '', sort_order: 0, is_active: true };
    showForm.value = true;
}

async function saveCategory() {
    formError.value = '';
    isSaving.value = true;
    try {
        if (form.value.id) {
            const { data } = await api.put(`/admin/categories/${form.value.id}`, form.value);
            const idx = categories.value.findIndex(c => c.id === form.value.id);
            if (idx !== -1) categories.value[idx] = data.data;
        } else {
            const { data } = await api.post('/admin/categories', form.value);
            categories.value.push(data.data);
        }
        showForm.value = false;
    } catch (e) {
        formError.value = e.response?.data?.message ?? 'Erro ao salvar categoria.';
    } finally {
        isSaving.value = false;
    }
}

async function deleteCategory(id) {
    if (!confirm('Excluir esta categoria?')) return;
    await api.delete(`/admin/categories/${id}`);
    categories.value = categories.value.filter(c => c.id !== id);
}

onMounted(load);
</script>
