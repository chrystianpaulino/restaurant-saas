<template>
  <div class="flex flex-col h-full overflow-hidden bg-gray-900 text-white">
    <!-- Top bar -->
    <header class="shrink-0 bg-gray-800 border-b border-gray-700 px-8 py-5 flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold">Cardápio</h1>
        <p class="text-gray-400">{{ cart.customerName }} · {{ orderTypeLabel }}</p>
      </div>
      <button
        type="button"
        @click="$emit('restart')"
        class="text-gray-500 hover:text-white text-sm underline"
      >
        Recomeçar
      </button>
    </header>

    <!-- Category tabs -->
    <nav
      class="flex gap-2 px-6 py-4 overflow-x-auto border-b border-gray-700 bg-gray-800 shrink-0"
      aria-label="Categorias"
    >
      <button
        v-for="cat in categories"
        :key="cat.id"
        @click="activeCategory = cat.id"
        type="button"
        role="tab"
        :aria-selected="activeCategory === cat.id"
        :class="[
          'px-6 py-3 rounded-full font-semibold whitespace-nowrap transition-all text-lg',
          activeCategory === cat.id
            ? 'bg-orange-500 text-white'
            : 'bg-gray-700 text-gray-300 hover:bg-gray-600'
        ]"
      >
        {{ cat.name }}
      </button>
    </nav>

    <!-- Products grid -->
    <div class="flex flex-1 overflow-hidden">
      <div class="flex-1 overflow-y-auto p-6">
        <div
          v-if="isLoading"
          class="flex items-center justify-center h-64"
          role="status"
          aria-live="polite"
          aria-label="Carregando menu"
        >
          <div class="w-12 h-12 border-4 border-orange-500 border-t-transparent rounded-full animate-spin"></div>
        </div>
        <div v-else class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
          <ProductCard
            v-for="product in filteredProducts"
            :key="product.id"
            :product="product"
            :quantity="cartQuantity(product.id)"
            @add="cart.addItem(product)"
          />
        </div>
      </div>

      <!-- Cart sidebar -->
      <CartSidebar @checkout="$emit('checkout')" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '../../shared/api.js';
import { useCartStore } from '../stores/cart.js';
import ProductCard from './ProductCard.vue';
import CartSidebar from './CartSidebar.vue';

defineEmits(['checkout', 'restart']);

const cart = useCartStore();
const categories = ref([]);
const products = ref([]);
const activeCategory = ref(null);
const isLoading = ref(true);

const orderTypeLabel = cart.orderType === 'dine_in' ? 'Comer aqui' : 'Para levar';

const filteredProducts = computed(() =>
    activeCategory.value
        ? products.value.filter(p => p.category_id === activeCategory.value)
        : products.value
);

function cartQuantity(productId) {
    return cart.items.find(i => i.id === productId)?.quantity ?? 0;
}

onMounted(async () => {
    try {
        const [menuRes, catRes] = await Promise.all([
            api.get('/kiosk/menu'),
            api.get('/kiosk/menu/categories'),
        ]);

        // GET /kiosk/menu returns categories (each with nested products).
        // This component expects a flat list of products for the grid.
        const menuData = menuRes.data.data;
        if (Array.isArray(menuData) && menuData.length && 'category_id' in menuData[0]) {
            // Backward/compat: if API ever returns a product list, keep working.
            products.value = menuData;
        } else {
            products.value = (menuData ?? []).flatMap((cat) => cat.products ?? []);
        }

        categories.value = catRes.data.data;
        if (categories.value.length > 0) {
            activeCategory.value = categories.value[0].id;
        }
    } finally {
        isLoading.value = false;
    }
});
</script>
