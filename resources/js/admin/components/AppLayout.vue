<template>
  <div class="min-h-screen bg-gray-50 flex flex-col">
    <!-- Mobile top bar -->
    <div class="lg:hidden sticky top-0 z-30 bg-white border-b">
      <div class="flex items-center justify-between px-4 py-3">
        <div class="flex items-center gap-3">
          <div class="h-9 w-9 rounded-xl bg-orange-500/15 border border-orange-500/30 flex items-center justify-center">
            <span class="text-orange-500 font-bold">A</span>
          </div>
          <div class="min-w-0">
            <p class="text-sm font-bold text-gray-900 leading-tight">Admin</p>
            <p class="text-xs text-gray-500 truncate leading-tight">{{ tenantName }}</p>
          </div>
        </div>
        <button
          type="button"
          class="inline-flex items-center justify-center rounded-xl border border-gray-200 w-10 h-10 bg-white hover:bg-gray-50"
          :aria-expanded="sidebarOpen"
          aria-label="Abrir menu"
          @click="sidebarOpen = true"
        >
          ☰
        </button>
      </div>
    </div>

    <div class="flex flex-1 min-h-0">
      <!-- Sidebar -->
      <aside
        class="hidden lg:flex w-72 bg-gray-950 text-white flex-col shrink-0 border-r border-white/5"
      >
        <div class="px-6 py-5 border-b border-white/5">
          <div class="flex items-center justify-between gap-4">
            <div class="min-w-0">
              <h1 class="text-xl font-bold text-orange-400 leading-tight">🍔 Admin</h1>
              <p class="text-sm text-gray-400 mt-1 truncate">{{ tenantName }}</p>
            </div>
          </div>
        </div>

        <nav class="flex-1 p-4 space-y-1">
          <RouterLink
            v-for="item in navItems"
            :key="item.to"
            :to="item.to"
            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all text-gray-300 hover:bg-white/5 hover:text-white"
            :class="isActive(item.to) ? 'bg-white/5 text-white shadow-sm ring-1 ring-white/10' : ''"
          >
            <span class="text-xl w-8 h-8 rounded-xl flex items-center justify-center"
              :class="isActive(item.to) ? 'bg-orange-500/20 ring-1 ring-orange-500/30' : 'bg-white/0 ring-1 ring-transparent'">
              {{ item.icon }}
            </span>
            <span class="font-semibold text-sm">{{ item.label }}</span>
          </RouterLink>
        </nav>

        <div class="p-4 border-t border-white/5">
          <button
            type="button"
            @click="logout"
            class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:bg-white/5 hover:text-white transition-colors"
          >
            <span class="text-xl w-8 h-8 rounded-xl flex items-center justify-center bg-white/0 ring-1 ring-white/10">🚪</span>
            <span class="font-semibold text-sm">Sair</span>
          </button>
        </div>
      </aside>

      <!-- Mobile drawer -->
      <div v-if="sidebarOpen" class="lg:hidden fixed inset-0 z-40">
        <div class="absolute inset-0 bg-black/50" @click="sidebarOpen = false" />
        <aside class="absolute left-0 top-0 bottom-0 w-80 bg-gray-950 text-white border-r border-white/5">
          <div class="px-6 py-5 border-b border-white/5">
            <h1 class="text-xl font-bold text-orange-400 leading-tight">🍔 Admin</h1>
            <p class="text-sm text-gray-400 mt-1 truncate">{{ tenantName }}</p>
          </div>
          <nav class="p-4 space-y-1 overflow-y-auto">
            <RouterLink
              v-for="item in navItems"
              :key="item.to"
              :to="item.to"
              class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all text-gray-300 hover:bg-white/5 hover:text-white"
              :class="isActive(item.to) ? 'bg-white/5 text-white ring-1 ring-white/10 shadow-sm' : ''"
              @click="sidebarOpen = false"
            >
              <span class="text-xl w-8 h-8 rounded-xl flex items-center justify-center"
                :class="isActive(item.to) ? 'bg-orange-500/20 ring-1 ring-orange-500/30' : 'bg-white/0 ring-1 ring-transparent'">
                {{ item.icon }}
              </span>
              <span class="font-semibold text-sm">{{ item.label }}</span>
            </RouterLink>
          </nav>
          <div class="p-4 border-t border-white/5">
            <button
              type="button"
              @click="logout"
              class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:bg-white/5 hover:text-white transition-colors"
            >
              <span class="text-xl w-8 h-8 rounded-xl flex items-center justify-center bg-white/0 ring-1 ring-white/10">🚪</span>
              <span class="font-semibold text-sm">Sair</span>
            </button>
          </div>
        </aside>
      </div>

      <!-- Main -->
      <main class="flex-1 min-h-0 overflow-auto">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, RouterLink, RouterView } from 'vue-router';
import { useAdminStore } from '../stores/admin.js';

const admin = useAdminStore();
const tenantName = admin.user?.name ?? 'Restaurante';

const navItems = [
  { to: '/admin/orders',     icon: '📋', label: 'Pedidos' },
  { to: '/admin/products',   icon: '🍔', label: 'Produtos' },
  { to: '/admin/categories', icon: '📂', label: 'Categorias' },
  { to: '/admin/reports',    icon: '📊', label: 'Relatórios' },
];

const route = useRoute();
const sidebarOpen = ref(false);

function isActive(to) {
  // Active for base paths only (no nested children in current router config).
  return route.path === to || route.path.startsWith(`${to}/`);
}

async function logout() {
    await admin.logout();
    window.location.href = '/admin/login';
}
</script>
