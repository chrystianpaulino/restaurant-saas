import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '../../shared/api.js';

const ACTIVE_STATUSES = ['pending', 'in_progress', 'ready'];
const DELIVERED_FADE_DELAY_MS = 3000;

export const useDisplayStore = defineStore('display', () => {
  const orders = ref([]);
  const loading = ref(false);
  const error = ref(null);
  const connected = ref(false);

  /** Track order IDs that just became ready, for blink highlight. */
  const recentlyReadyIds = ref(new Set());

  const pendingOrders = computed(() =>
    orders.value.filter((o) => o.status === 'pending'),
  );

  const inProgressOrders = computed(() =>
    orders.value.filter((o) => o.status === 'in_progress'),
  );

  const readyOrders = computed(() =>
    orders.value.filter((o) => o.status === 'ready'),
  );

  /** Combined pending + in_progress for "Em preparacao" section. */
  const preparingOrders = computed(() =>
    orders.value.filter(
      (o) => o.status === 'pending' || o.status === 'in_progress',
    ),
  );

  const hasOrders = computed(() =>
    orders.value.some((o) => ACTIVE_STATUSES.includes(o.status)),
  );

  async function fetchOrders() {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get('/kds/orders');
      const items = data.data || data;
      orders.value = items.filter((o) => ACTIVE_STATUSES.includes(o.status));
    } catch (e) {
      error.value = 'Falha ao carregar pedidos.';
    } finally {
      loading.value = false;
    }
  }

  function handleOrderCreated(orderData) {
    if (!orders.value.find((o) => o.id === orderData.id)) {
      orders.value.unshift(orderData);
    }
  }

  function handleOrderStatusUpdated(data) {
    const order = orders.value.find((o) => o.id === data.id);

    if (order) {
      const wasPreviouslyNotReady = order.status !== 'ready';
      Object.assign(order, data);

      if (data.status === 'ready' && wasPreviouslyNotReady) {
        markAsRecentlyReady(data.id);
      }

      if (data.status === 'delivered') {
        scheduleRemoval(data.id);
      }

      if (data.status === 'cancelled') {
        removeOrder(data.id);
      }
    } else if (ACTIVE_STATUSES.includes(data.status)) {
      orders.value.unshift(data);
      if (data.status === 'ready') {
        markAsRecentlyReady(data.id);
      }
    }
  }

  function markAsRecentlyReady(orderId) {
    recentlyReadyIds.value = new Set([...recentlyReadyIds.value, orderId]);
    setTimeout(() => {
      const next = new Set(recentlyReadyIds.value);
      next.delete(orderId);
      recentlyReadyIds.value = next;
    }, 10000);
  }

  function scheduleRemoval(orderId) {
    setTimeout(() => {
      removeOrder(orderId);
    }, DELIVERED_FADE_DELAY_MS);
  }

  function removeOrder(orderId) {
    orders.value = orders.value.filter((o) => o.id !== orderId);
  }

  function setConnected(value) {
    connected.value = value;
  }

  return {
    orders,
    loading,
    error,
    connected,
    recentlyReadyIds,
    pendingOrders,
    inProgressOrders,
    readyOrders,
    preparingOrders,
    hasOrders,
    fetchOrders,
    handleOrderCreated,
    handleOrderStatusUpdated,
    setConnected,
  };
});
