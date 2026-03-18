import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '../../shared/api.js';

const ACTIVE_STATUSES = ['pending', 'in_progress', 'ready'];

export const useKdsStore = defineStore('kds', () => {
  const orders = ref([]);
  const loading = ref(false);
  const error = ref(null);
  const connected = ref(false);

  const pendingOrders = computed(() =>
    orders.value.filter((o) => o.status === 'pending'),
  );

  const inProgressOrders = computed(() =>
    orders.value.filter((o) => o.status === 'in_progress'),
  );

  const readyOrders = computed(() =>
    orders.value.filter((o) => o.status === 'ready'),
  );

  async function fetchOrders() {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get('/kds/orders');
      orders.value = data.data || data;
    } catch (e) {
      error.value = 'Falha ao carregar pedidos.';
    } finally {
      loading.value = false;
    }
  }

  async function updateStatus(orderId, newStatus) {
    const order = orders.value.find((o) => o.id === orderId);
    if (!order) return;

    const previousStatus = order.status;
    order.status = newStatus;

    try {
      await api.patch(`/kds/orders/${orderId}/status`, { status: newStatus });
    } catch (e) {
      order.status = previousStatus;
      error.value =
        e.response?.data?.message ??
        'Falha ao atualizar status. Tente novamente.';
      throw e;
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
      Object.assign(order, data);
      // Remove if status is no longer active
      if (!ACTIVE_STATUSES.includes(data.status)) {
        orders.value = orders.value.filter((o) => o.id !== data.id);
      }
    } else if (ACTIVE_STATUSES.includes(data.status)) {
      // Only add if it's an active status (reconnect scenario)
      orders.value.unshift(data);
    }
  }

  function setConnected(value) {
    connected.value = value;
  }

  return {
    orders,
    loading,
    error,
    connected,
    pendingOrders,
    inProgressOrders,
    readyOrders,
    fetchOrders,
    updateStatus,
    handleOrderCreated,
    handleOrderStatusUpdated,
    setConnected,
  };
});
