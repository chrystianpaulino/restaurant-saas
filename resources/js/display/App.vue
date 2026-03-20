<template>
  <div class="h-screen overflow-hidden bg-gray-950 text-white font-sans">
    <!-- Login Screen -->
    <div
      v-if="!isAuthenticated"
      class="min-h-screen flex items-center justify-center bg-gray-950"
    >
      <form
        class="bg-gray-800 rounded-2xl p-8 w-full max-w-sm shadow-2xl border border-gray-700"
        @submit.prevent="handleLogin"
      >
        <h1 class="text-2xl font-bold text-center mb-6 text-orange-400">
          Display TV
        </h1>
        <p class="text-gray-400 text-sm text-center mb-6">
          Autentique-se para ativar o painel de pedidos.
        </p>

        <div
          v-if="loginError"
          class="bg-red-900/60 border border-red-600 text-red-200 rounded-xl px-4 py-3 text-sm mb-4"
          role="alert"
        >
          {{ loginError }}
        </div>

        <div class="mb-4">
          <label for="login-email" class="block text-sm font-medium text-gray-300 mb-1">
            E-mail
          </label>
          <input
            id="login-email"
            v-model="loginEmail"
            type="email"
            required
            autocomplete="email"
            class="w-full bg-gray-700 border border-gray-600 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
            placeholder="equipe@restaurante.com"
          />
        </div>

        <div class="mb-6">
          <label for="login-password" class="block text-sm font-medium text-gray-300 mb-1">
            Senha
          </label>
          <input
            id="login-password"
            v-model="loginPassword"
            type="password"
            required
            autocomplete="current-password"
            class="w-full bg-gray-700 border border-gray-600 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
            placeholder="********"
          />
        </div>

        <button
          type="submit"
          :disabled="loginLoading"
          class="w-full bg-orange-500 hover:bg-orange-400 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold py-3 rounded-xl transition-colors"
        >
          {{ loginLoading ? 'Entrando...' : 'Entrar' }}
        </button>
      </form>
    </div>

    <!-- Display Board -->
    <template v-else>
      <div class="h-full flex flex-col p-4 sm:p-6 gap-4">
        <!-- Header -->
        <header class="flex items-start justify-between">
          <div class="flex flex-col gap-2">
            <div class="flex items-center gap-4">
              <h1 class="text-[clamp(1.6rem,2.6vw,2.5rem)] font-black text-orange-400 leading-none">
                Pedidos
              </h1>
              <span
                :class="[
                  'w-4 h-4 sm:w-5 sm:h-5 rounded-full',
                  store.connected ? 'bg-green-400' : 'bg-red-400 animate-pulse',
                ]"
                :aria-label="store.connected ? 'Conectado' : 'Desconectado'"
                role="status"
              ></span>
            </div>
            <p class="text-gray-400 text-sm sm:text-base">
              Atualizacao em tempo real • {{ boardOrders.length }} pedidos ativos
            </p>
          </div>

          <div class="text-right flex flex-col items-end gap-1">
            <p class="text-[clamp(1.5rem,2.2vw,2.3rem)] font-bold tabular-nums leading-none">
              {{ time }}
            </p>
            <p class="text-gray-500 text-sm">{{ date }}</p>
          </div>
        </header>

        <!-- Grid -->
        <div class="flex-1 overflow-hidden">
          <!-- Empty state -->
          <div
            v-if="!store.hasOrders && !store.loading"
            class="h-full flex items-center justify-center text-gray-400"
            role="status"
            aria-label="Nenhum pedido ativo"
          >
            <div class="text-center">
              <div class="text-6xl mb-3">🍽️</div>
              <p class="text-3xl font-bold text-white/80">Nenhum pedido ativo</p>
              <p class="text-sm mt-2">Quando um pedido chegar, ele aparecerá aqui.</p>
            </div>
          </div>

          <!-- Loading -->
          <div
            v-else-if="store.loading"
            class="h-full flex items-center justify-center"
            role="status"
            aria-label="Carregando pedidos"
          >
            <div class="flex flex-col items-center">
              <div class="w-14 h-14 border-4 border-orange-500 border-t-transparent rounded-full animate-spin"></div>
              <p class="text-gray-400 mt-4 text-lg">Carregando pedidos...</p>
            </div>
          </div>

          <!-- Orders board -->
          <div v-else class="h-full overflow-y-auto pr-1">
            <div class="grid grid-cols-[repeat(auto-fit,minmax(280px,1fr))] gap-4 sm:gap-6 items-start pb-6">
              <OrderTile
                v-for="order in boardOrders"
                :key="order.id"
                :order="order"
                :is-recently-ready="store.recentlyReadyIds.has(order.id)"
              />
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { storeToRefs } from 'pinia';
import api from '../shared/api.js';
import { createEcho, disconnectEcho } from '../shared/useEcho.js';
import { useDisplayStore } from './stores/display.js';
import OrderTile from './components/OrderTile.vue';

const store = useDisplayStore();
const { connected, pendingOrders, inProgressOrders, readyOrders } = storeToRefs(store);

const isAuthenticated = ref(false);
const loginEmail = ref('');
const loginPassword = ref('');
const loginLoading = ref(false);
const loginError = ref(null);
const time = ref('');
const date = ref('');
const tenantId = ref(null);

let clockInterval = null;
let echoChannel = null;

const boardOrders = computed(() => {
  // Priority: Ready first, then in progress, then pending.
  return [...readyOrders.value, ...inProgressOrders.value, ...pendingOrders.value];
});

function tick() {
  const now = new Date();
  time.value = now.toLocaleTimeString('pt-BR', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  });
  date.value = now.toLocaleDateString('pt-BR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
  });
}

async function handleLogin() {
  loginLoading.value = true;
  loginError.value = null;

  try {
    const { data } = await api.post('/auth/login', {
      email: loginEmail.value,
      password: loginPassword.value,
    });

    const token = data.token || data.data?.token || data.access_token;
    const tenant =
      data.tenant_id || data.data?.tenant_id || data.user?.tenant_id || data.data?.user?.tenant_id;

    if (!token) {
      loginError.value = 'Resposta inesperada do servidor. Token nao encontrado.';
      return;
    }

    localStorage.setItem('auth_token', token);
    if (tenant) {
      localStorage.setItem('tenant_id', String(tenant));
    }

    tenantId.value = tenant;
    isAuthenticated.value = true;
    loginEmail.value = '';
    loginPassword.value = '';

    await initializeApp();
  } catch (e) {
    loginError.value =
      e.response?.data?.message ?? 'Credenciais invalidas. Tente novamente.';
  } finally {
    loginLoading.value = false;
  }
}

function handleLogout() {
  teardownEcho();
  localStorage.removeItem('auth_token');
  localStorage.removeItem('tenant_id');
  isAuthenticated.value = false;
  store.$reset();
}

async function initializeApp() {
  if (clockInterval) {
    clearInterval(clockInterval);
    clockInterval = null;
  }
  tick();
  clockInterval = setInterval(tick, 1000);

  await store.fetchOrders();

  const token = localStorage.getItem('auth_token');
  if (!token) return;

  if (!tenantId.value) {
    tenantId.value = localStorage.getItem('tenant_id');
  }

  if (!tenantId.value) {
    try {
      const { data } = await api.get('/auth/me');
      const tid = data.tenant_id || data.data?.tenant_id || data.user?.tenant_id;
      if (tid) {
        tenantId.value = tid;
        localStorage.setItem('tenant_id', String(tid));
      }
    } catch {
      // Display still works via polling if tenant resolution fails
    }
  }

  setupEcho(token);
}

function setupEcho(authToken) {
  if (!tenantId.value) return;

  const echo = createEcho(authToken);

  const channelName = `tenant.${tenantId.value}.display`;

  echoChannel = echo
    .private(channelName)
    .listen('.order.created', (event) => {
      const orderData = event.order || event.data || event;
      store.handleOrderCreated(orderData);
    })
    .listen('.order.status_updated', (event) => {
      const orderData = event.order || event.data || event;
      store.handleOrderStatusUpdated(orderData);
    });

  const pusherConnection = echo.connector?.pusher?.connection;
  if (pusherConnection) {
    pusherConnection.bind('connected', () => {
      store.setConnected(true);
    });
    pusherConnection.bind('disconnected', () => {
      store.setConnected(false);
    });
    pusherConnection.bind('connecting', () => {
      store.setConnected(false);
    });
    store.setConnected(pusherConnection.state === 'connected');
  } else {
    store.setConnected(true);
  }
}

function teardownEcho() {
  if (clockInterval) {
    clearInterval(clockInterval);
    clockInterval = null;
  }
  echoChannel = null;
  disconnectEcho();
  store.setConnected(false);
}

onMounted(() => {
  const token = localStorage.getItem('auth_token');
  if (token) {
    isAuthenticated.value = true;
    tenantId.value = localStorage.getItem('tenant_id') || null;
    initializeApp();
  }
});

onUnmounted(() => {
  teardownEcho();
});
</script>
