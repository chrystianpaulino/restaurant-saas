<template>
  <div class="min-h-screen bg-gray-50 flex flex-col">
    <!-- Mobile top bar -->
    <div class="lg:hidden sticky top-0 z-30 bg-white border-b">
      <div class="flex items-center justify-between px-4 py-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="h-9 w-9 rounded-xl bg-indigo-600/15 border border-indigo-600/20 flex items-center justify-center shrink-0">
            <span class="text-indigo-700 font-bold">M</span>
          </div>
          <div class="min-w-0">
            <p class="text-sm font-bold text-gray-900 leading-tight">Master Admin</p>
            <p class="text-xs text-gray-500 truncate leading-tight">{{ tenantLabel }}</p>
          </div>
        </div>
        <button
          type="button"
          class="inline-flex items-center justify-center rounded-xl border border-gray-200 w-10 h-10 bg-white hover:bg-gray-50"
          aria-label="Abrir menu"
          :aria-expanded="sidebarOpen"
          @click="sidebarOpen = true"
        >
          ☰
        </button>
      </div>
    </div>

    <div class="flex flex-1 min-h-0">
      <!-- Desktop sidebar -->
      <aside class="hidden lg:flex w-72 bg-indigo-900 text-white flex-col shrink-0 border-r border-white/10">
        <div class="px-6 py-6 border-b border-white/10">
          <h2 class="text-xl font-bold leading-tight">Master Admin</h2>
          <p class="text-sm text-indigo-100/90 mt-1 truncate">{{ tenantLabel }}</p>
        </div>

        <nav class="flex-1 p-4 space-y-2">
          <RouterLink
            v-for="item in navItems"
            :key="item.to"
            :to="item.to"
            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all text-indigo-100/90 hover:bg-white/5 hover:text-white"
            :class="isActive(item.to) ? 'bg-white/10 text-white shadow-sm' : ''"
          >
            <span class="text-lg w-8 h-8 rounded-xl flex items-center justify-center bg-white/5 ring-1 ring-white/10">
              {{ item.icon }}
            </span>
            <span class="font-semibold text-sm">{{ item.label }}</span>
          </RouterLink>
        </nav>

        <div class="p-4 border-t border-white/10">
          <button
            type="button"
            class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-indigo-100/90 hover:bg-white/5 hover:text-white transition-colors"
            @click="$emit('logout')"
          >
            <span class="text-lg w-8 h-8 rounded-xl flex items-center justify-center bg-white/5 ring-1 ring-white/10">🚪</span>
            <span class="font-semibold text-sm">Sair</span>
          </button>
        </div>
      </aside>

      <!-- Mobile drawer -->
      <div v-if="sidebarOpen" class="lg:hidden fixed inset-0 z-40">
        <div class="absolute inset-0 bg-black/50" @click="sidebarOpen = false" />
        <aside class="absolute left-0 top-0 bottom-0 w-80 bg-indigo-950 text-white border-r border-white/10">
          <div class="px-6 py-5 border-b border-white/10">
            <h2 class="text-xl font-bold leading-tight">Master Admin</h2>
            <p class="text-sm text-indigo-100/90 mt-1 truncate">{{ tenantLabel }}</p>
          </div>

          <nav class="p-4 space-y-2 overflow-y-auto">
            <RouterLink
              v-for="item in navItems"
              :key="item.to"
              :to="item.to"
              class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all text-indigo-100/90 hover:bg-white/5 hover:text-white"
              :class="isActive(item.to) ? 'bg-white/10 text-white shadow-sm' : ''"
              @click="sidebarOpen = false"
            >
              <span class="text-lg w-8 h-8 rounded-xl flex items-center justify-center bg-white/5 ring-1 ring-white/10">
                {{ item.icon }}
              </span>
              <span class="font-semibold text-sm">{{ item.label }}</span>
            </RouterLink>
          </nav>

          <div class="p-4 border-t border-white/10">
            <button
              type="button"
              class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-indigo-100/90 hover:bg-white/5 hover:text-white transition-colors"
              @click="$emit('logout')"
            >
              <span class="text-lg w-8 h-8 rounded-xl flex items-center justify-center bg-white/5 ring-1 ring-white/10">🚪</span>
              <span class="font-semibold text-sm">Sair</span>
            </button>
          </div>
        </aside>
      </div>

      <!-- Main -->
      <main class="flex-1 min-h-0 overflow-auto">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, RouterLink } from 'vue-router';

defineEmits(['logout']);

const route = useRoute();
const sidebarOpen = ref(false);

// Keeps the top bar consistent; no business logic.
const tenantLabel = 'Gerencie tenants e usuários';

const navItems = [
  { to: '/master/dashboard', icon: '🏢', label: 'Tenants' },
];

function isActive(to) {
  return route.path === to || route.path.startsWith(`${to}/`);
}
</script>

