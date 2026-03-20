<template>
  <div class="p-4 sm:p-6">
    <div class="max-w-6xl mx-auto space-y-4">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h2 class="text-2xl font-bold text-gray-900">Categorias</h2>
          <p class="text-sm text-gray-500 mt-1">Organize o cardápio por categorias e status.</p>
        </div>

        <Button variant="primary" size="md" type="button" @click="openForm()">
          + Nova categoria
        </Button>
      </div>

      <TableCard>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[820px] text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
              <tr>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Nome</th>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Slug</th>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Ordem</th>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Status</th>
                <th class="px-5 py-3"></th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="cat in categories"
                :key="cat.id"
                class="odd:bg-white even:bg-gray-50 hover:bg-gray-100/70 transition-colors"
              >
                <td class="px-5 py-4 font-semibold text-gray-900">{{ cat.name }}</td>
                <td class="px-5 py-4 text-gray-500 font-mono text-xs">{{ cat.slug }}</td>
                <td class="px-5 py-4 text-gray-600">{{ cat.sort_order }}</td>
                <td class="px-5 py-4">
                  <Badge
                    :tone="cat.is_active ? 'success' : 'neutral'"
                    :label="cat.is_active ? 'Ativa' : 'Inativa'"
                  />
                </td>
                <td class="px-5 py-4 text-right whitespace-nowrap">
                  <button
                    type="button"
                    @click="openForm(cat)"
                    class="text-sm text-blue-700 hover:text-blue-900 font-semibold px-2 py-1 rounded-lg hover:bg-blue-50 transition-colors"
                  >
                    Editar
                  </button>
                  <button
                    type="button"
                    @click="deleteCategory(cat.id)"
                    class="text-sm text-red-700 hover:text-red-900 font-semibold px-2 py-1 rounded-lg hover:bg-red-50 transition-colors ml-1"
                  >
                    Excluir
                  </button>
                </td>
              </tr>

              <tr v-if="categories.length === 0">
                <td colspan="5" class="px-5 py-16 text-center">
                  <div class="mx-auto max-w-sm">
                    <div class="text-4xl mb-2">📂</div>
                    <p class="text-gray-900 font-bold">Nenhuma categoria cadastrada</p>
                    <p class="text-sm text-gray-500 mt-1">Crie uma categoria para organizar seu menu.</p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </TableCard>

    <!-- Modal -->
    <div
      v-if="showForm"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
      role="dialog"
      aria-modal="true"
    >
      <div class="bg-white rounded-2xl p-8 w-full max-w-md shadow-xl border border-gray-200">
        <div class="flex items-start justify-between gap-4 mb-6">
          <h3 class="text-xl font-bold text-gray-900">{{ form.id ? 'Editar categoria' : 'Nova categoria' }}</h3>
          <span class="text-sm text-gray-500">{{ form.id ? 'Atualize os dados' : 'Cadastre uma nova categoria' }}</span>
        </div>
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
          <p v-if="formError" class="text-red-500 text-sm" role="alert" aria-live="polite">{{ formError }}</p>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="showForm = false" class="flex-1 py-3 border rounded-xl font-semibold hover:bg-gray-50 text-gray-700">Cancelar</button>
            <button type="submit" :disabled="isSaving" class="flex-1 py-3 bg-orange-500 hover:bg-orange-400 text-white font-bold rounded-xl disabled:opacity-50">
              {{ isSaving ? 'Salvando...' : 'Salvar' }}
            </button>
          </div>
        </form>
      </div>
    </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '../../shared/api.js';
import Button from '../components/ui/Button.vue';
import Badge from '../components/ui/Badge.vue';
import TableCard from '../components/ui/TableCard.vue';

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
