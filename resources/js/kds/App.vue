<template>
  <div class="min-h-screen bg-gray-900 text-white font-sans">
    <!-- Login Screen -->
    <div
      v-if="!isAuthenticated"
      class="min-h-screen flex items-center justify-center bg-gray-900"
    >
      <form
        class="bg-gray-800 rounded-2xl p-8 w-full max-w-sm shadow-2xl border border-gray-700"
        @submit.prevent="handleLogin"
      >
        <h1 class="text-2xl font-bold text-center mb-6">Kitchen Display</h1>
        <p class="text-gray-400 text-sm text-center mb-6">
          Autentique-se para acessar o painel da cozinha.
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

    <!-- KDS Board -->
    <template v-else>
      <!-- Header -->
      <header
        class="bg-gray-800 border-b border-gray-700 px-6 py-4 flex items-center justify-between"
      >
        <h1 class="text-2xl font-bold">Kitchen Display</h1>
        <div class="flex items-center gap-3">
          <span
            :class="[
              'w-3 h-3 rounded-full',
              store.connected ? 'bg-green-400' : 'bg-red-400 animate-pulse',
            ]"
            :aria-label="store.connected ? 'Conectado' : 'Desconectado'"
            role="status"
          ></span>
          <span class="text-sm text-gray-400">
            {{ store.connected ? 'Online' : 'Reconectando...' }}
          </span>
          <span class="text-sm text-gray-500 ml-4">{{ currentTime }}</span>
          <button
            type="button"
            class="ml-4 text-xs text-gray-500 hover:text-gray-300 transition-colors"
            @click="handleLogout"
          >
            Sair
          </button>
        </div>
      </header>

      <!-- Error toast -->
      <div
        v-if="store.error"
        class="bg-red-900 border border-red-600 text-red-200 px-6 py-3 text-sm flex items-center justify-between"
        role="alert"
      >
        <span>{{ store.error }}</span>
        <button
          type="button"
          class="ml-4 hover:text-white"
          @click="store.error = null"
          aria-label="Fechar alerta"
        >
          X
        </button>
      </div>

      <!-- Loading -->
      <div
        v-if="store.loading"
        class="flex items-center justify-center h-64"
        role="status"
        aria-label="Carregando pedidos"
      >
        <div class="text-gray-500 text-lg">Carregando pedidos...</div>
      </div>

      <!-- Columns -->
      <div v-else class="grid grid-cols-3 gap-0 h-[calc(100vh-65px)]">
        <!-- Pending -->
        <div class="border-r border-gray-700 flex flex-col">
          <div
            class="px-4 py-3 bg-gray-800 border-b border-gray-700 flex items-center justify-between"
          >
            <h2 class="font-bold text-lg">Pendente</h2>
            <span class="bg-gray-700 text-sm px-3 py-1 rounded-full">
              {{ store.pendingOrders.length }}
            </span>
          </div>
          <div class="flex-1 overflow-y-auto p-3 space-y-3">
            <OrderCard
              v-for="order in store.pendingOrders"
              :key="order.id"
              :order="order"
              :is-updating="updatingIds.has(order.id)"
              @update-status="handleUpdateStatus"
            />
          </div>
        </div>

        <!-- In Progress -->
        <div class="border-r border-gray-700 flex flex-col">
          <div
            class="px-4 py-3 bg-yellow-900/50 border-b border-gray-700 flex items-center justify-between"
          >
            <h2 class="font-bold text-lg text-yellow-300">Em preparo</h2>
            <span class="bg-yellow-800 text-yellow-200 text-sm px-3 py-1 rounded-full">
              {{ store.inProgressOrders.length }}
            </span>
          </div>
          <div class="flex-1 overflow-y-auto p-3 space-y-3">
            <OrderCard
              v-for="order in store.inProgressOrders"
              :key="order.id"
              :order="order"
              :is-updating="updatingIds.has(order.id)"
              @update-status="handleUpdateStatus"
            />
          </div>
        </div>

        <!-- Ready -->
        <div class="flex flex-col">
          <div
            class="px-4 py-3 bg-green-900/50 border-b border-gray-700 flex items-center justify-between"
          >
            <h2 class="font-bold text-lg text-green-300">Prontos</h2>
            <span class="bg-green-800 text-green-200 text-sm px-3 py-1 rounded-full">
              {{ store.readyOrders.length }}
            </span>
          </div>
          <div class="flex-1 overflow-y-auto p-3 space-y-3">
            <OrderCard
              v-for="order in store.readyOrders"
              :key="order.id"
              :order="order"
              :is-updating="updatingIds.has(order.id)"
              @update-status="handleUpdateStatus"
            />
          </div>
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
import { useKdsStore } from './stores/kds.js';
import OrderCard from './components/OrderCard.vue';

const store = useKdsStore();
const { connected } = storeToRefs(store);

const isAuthenticated = ref(false);
const loginEmail = ref('');
const loginPassword = ref('');
const loginLoading = ref(false);
const loginError = ref(null);
const updatingIds = ref(new Set());
const currentTime = ref('');
const tenantId = ref(null);

let clockInterval = null;
let echoChannel = null;

function tickClock() {
  currentTime.value = new Date().toLocaleTimeString('pt-BR');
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
  tickClock();
  clockInterval = setInterval(tickClock, 1000);

  await store.fetchOrders();

  const token = localStorage.getItem('auth_token');
  if (!token) return;

  // Resolve tenantId: try localStorage, then fetch from /auth/me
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
      // If we cannot resolve tenant, WebSocket subscription will not work,
      // but the app still works via polling.
    }
  }

  setupEcho(token);
}

function setupEcho(authToken) {
  if (!tenantId.value) return;

  const echo = createEcho(authToken);

  const channelName = `tenant.${tenantId.value}.kds`;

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

  // Monitor connection state via Pusher connector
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

    // Set initial state
    store.setConnected(pusherConnection.state === 'connected');
  } else {
    // No Pusher connection available yet, assume connected after subscription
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

async function handleUpdateStatus(orderId, newStatus) {
  updatingIds.value = new Set([...updatingIds.value, orderId]);
  try {
    await store.updateStatus(orderId, newStatus);
  } catch {
    // Error already handled by the store
  } finally {
    const next = new Set(updatingIds.value);
    next.delete(orderId);
    updatingIds.value = next;
  }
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
