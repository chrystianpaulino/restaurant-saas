<template>
  <MasterLayout @logout="handleLogout">
    <div class="p-4 sm:p-6">
      <div class="max-w-3xl mx-auto space-y-4">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Novo Tenant</h1>
          <p class="text-sm text-gray-500 mt-1">
            Provisiona um restaurante (tenant) e cria um admin inicial. O campo <span class="font-semibold">slug</span> vira o subdomínio.
          </p>
        </div>

        <div
          v-if="error"
          class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl shadow-sm"
          role="alert"
          aria-live="polite"
        >
          {{ error }}
        </div>

        <Card class="p-6 sm:p-8">
          <form @submit.prevent="handleSubmit" class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <div class="sm:col-span-1">
                <FormField
                  id="tenant-name"
                  label="Nome do Restaurante"
                  required
                  :error="fieldError('name')"
                >
                  <input
                    id="tenant-name"
                    v-model="form.name"
                    type="text"
                    required
                    autocomplete="organization-title"
                    :class="inputClass('name')"
                  />
                </FormField>
              </div>

              <div class="sm:col-span-1">
                <FormField
                  id="tenant-slug"
                  label="Slug (subdomínio)"
                  required
                  helper="Use letras minúsculas e hífen (ex.: meu-restaurante)."
                  :error="fieldError('slug')"
                >
                  <input
                    id="tenant-slug"
                    v-model="form.slug"
                    type="text"
                    required
                    placeholder="meu-restaurante"
                    autocomplete="off"
                    :class="inputClass('slug')"
                  />
                </FormField>
              </div>

              <div class="sm:col-span-2">
                <FormField
                  id="tenant-plan"
                  label="Plano"
                  required
                  :error="fieldError('plan')"
                >
                  <select
                    id="tenant-plan"
                    v-model="form.plan"
                    required
                    :class="inputClass('plan')"
                  >
                    <option value="">Selecionar...</option>
                    <option value="starter">Starter</option>
                    <option value="professional">Professional</option>
                    <option value="enterprise">Enterprise</option>
                  </select>
                </FormField>
              </div>
            </div>

            <div class="pt-5 border-t border-gray-200">
              <h2 class="text-lg font-semibold text-gray-900 mb-4">Admin do Restaurante</h2>

              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <FormField
                    id="admin-name"
                    label="Nome do Admin"
                    required
                    :error="fieldError('admin_name')"
                  >
                    <input
                      id="admin-name"
                      v-model="form.admin_name"
                      type="text"
                      required
                      autocomplete="name"
                      :class="inputClass('admin_name')"
                    />
                  </FormField>
                </div>

                <div>
                  <FormField
                    id="admin-email"
                    label="E-mail do Admin"
                    required
                    :error="fieldError('admin_email')"
                  >
                    <input
                      id="admin-email"
                      v-model="form.admin_email"
                      type="email"
                      required
                      autocomplete="email"
                      :class="inputClass('admin_email')"
                    />
                  </FormField>
                </div>

                <div class="sm:col-span-2">
                  <FormField
                    id="admin-password"
                    label="Senha do Admin"
                    required
                    helper="Mínimo de 8 caracteres."
                    :error="fieldError('admin_password')"
                  >
                    <input
                      id="admin-password"
                      v-model="form.admin_password"
                      type="password"
                      required
                      minlength="8"
                      autocomplete="current-password"
                      :class="inputClass('admin_password')"
                    />
                  </FormField>
                </div>
              </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3 pt-2">
              <RouterLink
                to="/master/dashboard"
                class="inline-flex items-center justify-center rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-800 px-5 py-2.5 text-sm font-semibold transition-colors border border-gray-200"
              >
                Cancelar
              </RouterLink>

              <Button
                type="submit"
                :disabled="loading"
              >
                {{ loading ? 'Criando...' : 'Criar Tenant' }}
              </Button>
            </div>
          </form>
        </Card>
      </div>
    </div>
  </MasterLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import MasterLayout from '../components/MasterLayout.vue';
import Card from '../components/ui/Card.vue';
import Button from '../components/ui/Button.vue';
import FormField from '../components/ui/FormField.vue';
import { api, useMasterAuthStore } from '../stores/auth.js';

const router = useRouter();
const auth = useMasterAuthStore();

const form = ref({
  name: '',
  slug: '',
  plan: '',
  admin_name: '',
  admin_email: '',
  admin_password: '',
});

const error = ref('');
const validationErrors = ref(null);
const loading = ref(false);

async function handleSubmit() {
  error.value = '';
  validationErrors.value = null;
  loading.value = true;

  try {
    await api.post('/master/tenants', form.value);
    router.push('/master/dashboard');
  } catch (e) {
    if (e.response?.status === 422) {
      validationErrors.value = e.response.data.errors;
    } else {
      error.value = e.response?.data?.message || 'Erro ao criar tenant.';
    }
  } finally {
    loading.value = false;
  }
}

function fieldError(field) {
  return validationErrors.value?.[field]?.[0] ?? '';
}

function inputClass(field) {
  const hasErr = Boolean(fieldError(field));
  return hasErr
    ? 'w-full rounded-xl border border-red-400 bg-white px-4 py-2.5 text-sm shadow-sm outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-500'
    : 'w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm shadow-sm outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500';
}

function handleLogout() {
  auth.logout();
  router.push('/master/login');
}
</script>
