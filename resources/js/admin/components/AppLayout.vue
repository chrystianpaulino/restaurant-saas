<template>
  <div class="min-h-screen bg-gray-100 flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-gray-900 text-white flex flex-col shrink-0">
      <div class="px-6 py-5 border-b border-gray-700">
        <h1 class="text-xl font-bold text-orange-400">🍔 Admin</h1>
        <p class="text-sm text-gray-400 mt-1 truncate">{{ tenantName }}</p>
      </div>
      <nav class="flex-1 p-4 space-y-1">
        <RouterLink
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:bg-gray-800 hover:text-white transition-colors"
          active-class="bg-gray-800 text-white font-semibold"
        >
          <span class="text-xl">{{ item.icon }}</span>
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>
      <div class="p-4 border-t border-gray-700">
        <button
          @click="logout"
          class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-gray-400 hover:bg-gray-800 hover:text-white transition-colors"
        >
          <span class="text-xl">🚪</span>
          <span>Sair</span>
        </button>
      </div>
    </aside>

    <!-- Main -->
    <main class="flex-1 overflow-auto">
      <RouterView />
    </main>
  </div>
</template>

<script setup>
import { RouterLink, RouterView } from 'vue-router';
import { useAdminStore } from '../stores/admin.js';

const admin = useAdminStore();
const tenantName = admin.user?.name ?? 'Restaurante';

const navItems = [
  { to: '/admin/orders',     icon: '📋', label: 'Pedidos' },
  { to: '/admin/products',   icon: '🍔', label: 'Produtos' },
  { to: '/admin/categories', icon: '📂', label: 'Categorias' },
  { to: '/admin/reports',    icon: '📊', label: 'Relatórios' },
];

async function logout() {
    await admin.logout();
    window.location.href = '/admin/login';
}
</script>
