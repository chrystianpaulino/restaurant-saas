<template>
  <div class="min-h-screen bg-gray-950 text-white font-sans">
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
      <div class="p-6">
        <!-- Header -->
        <header class="flex items-center justify-between mb-8">
          <div class="flex items-center gap-4">
            <h1 class="text-4xl font-black text-orange-400">Pedidos</h1>
            <span
              :class="[
                'w-3 h-3 rounded-full',
                store.connected ? 'bg-green-400' : 'bg-red-400 animate-pulse',
              ]"
              :aria-label="store.connected ? 'Conectado' : 'Desconectado'"
              role="status"
            ></span>
          </div>
          <div class="text-right">
            <p class="text-3xl font-bold tabular-nums">{{ time }}</p>
            <p class="text-gray-500 text-sm">{{ date }}</p>
          </div>
        </header>

        <!-- Section: Ready -->
        <section v-if="store.readyOrders.length" class="mb-8" aria-label="Pedidos prontos">
          <h2 class="text-2xl font-bold text-green-400 mb-4 flex items-center gap-2">
            <span
              class="w-3 h-3 rounded-full bg-green-400 animate-pulse inline-block"
              aria-hidden="true"
            ></span>
            Prontos para retirar
          </h2>
          <div class="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 gap-4">
            <OrderTile
              v-for="order in store.readyOrders"
              :key="order.id"
              :order="order"
              :is-recently-ready="store.recentlyReadyIds.has(order.id)"
            />
          </div>
        </section>

        <!-- Section: In Progress -->
        <section
          v-if="store.inProgressOrders.length"
          class="mb-8"
          aria-label="Pedidos em preparo"
        >
          <h2 class="text-xl font-bold text-yellow-300 mb-4 flex items-center gap-2">
            <span
              class="w-3 h-3 rounded-full bg-yellow-400 inline-block"
              aria-hidden="true"
            ></span>
            Em preparo
          </h2>
          <div class="grid grid-cols-4 sm:grid-cols-6 lg:grid-cols-8 gap-3">
            <OrderTile
              v-for="order in store.inProgressOrders"
              :key="order.id"
              :order="order"
              :is-recently-ready="false"
            />
          </div>
        </section>

        <!-- Section: Pending -->
        <section v-if="store.pendingOrders.length" aria-label="Pedidos aguardando">
          <h2 class="text-lg font-bold text-gray-400 mb-4">Aguardando confirmacao</h2>
          <div class="grid grid-cols-5 sm:grid-cols-8 lg:grid-cols-10 gap-2">
            <OrderTile
              v-for="order in store.pendingOrders"
              :key="order.id"
              :order="order"
              :is-recently-ready="false"
            />
          </div>
        </section>

        <!-- Empty state -->
        <div
          v-if="!store.hasOrders && !store.loading"
          class="flex flex-col items-center justify-center h-64 text-gray-700"
        >
          <p class="text-2xl font-bold">Nenhum pedido ativo</p>
        </div>

        <!-- Loading -->
        <div
          v-if="store.loading"
          class="flex items-center justify-center h-64"
          role="status"
          aria-label="Carregando pedidos"
        >
          <p class="text-gray-500 text-lg">Carregando pedidos...</p>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { storeToRefs } from 'pinia';
import api from '../shared/api.js';
import { createEcho, disconnectEcho } from '../shared/useEcho.js';
import { useDisplayStore } from './stores/display.js';
import OrderTile from './components/OrderTile.vue';

const store = useDisplayStore();
const { connected } = storeToRefs(store);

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
