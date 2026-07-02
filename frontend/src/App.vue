<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'

const route = useRoute()
const sidebarOpen = ref(false)

const navigation = [
  { name: 'Ofertas', path: '/', icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' },
]

const isActive = (path: string) => {
  if (path === '/') return route.path === '/'
  return route.path.startsWith(path)
}

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}
</script>

<template>
  <div class="min-h-screen bg-background">
    <!-- Background Effects -->
    <div class="fixed inset-0 bg-grid pointer-events-none"></div>
    <div class="fixed inset-0 bg-gradient-radial pointer-events-none"></div>
    <div class="fixed inset-0 bg-gradient-spot pointer-events-none"></div>

    <!-- Mobile Header -->
    <header class="lg:hidden sticky top-0 z-40 flex items-center justify-between h-16 px-4 border-b border-[rgba(255,255,255,0.08)] bg-[rgba(3,7,18,0.8)] backdrop-blur-xl">
      <button @click="toggleSidebar" class="btn btn-ghost btn-icon" aria-label="Abrir menú">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
      </button>
      
      <RouterLink to="/" class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-brand-500 to-brand-600 flex items-center justify-center">
          <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
          </svg>
        </div>
        <span class="font-semibold text-foreground">Suplos</span>
      </RouterLink>

      <RouterLink to="/ofertas/crear" class="btn btn-primary btn-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Nueva
      </RouterLink>
    </header>

    <!-- Sidebar (Desktop) -->
    <aside class="hidden lg:flex fixed left-0 top-0 bottom-0 w-64 flex-col z-50 bg-[rgba(3,7,18,0.95)] backdrop-blur-xl border-r border-[rgba(255,255,255,0.08)]">
      <!-- Logo -->
      <div class="flex items-center gap-3 h-16 px-6 border-b border-[rgba(255,255,255,0.08)]">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 flex items-center justify-center shadow-lg shadow-brand-500/20">
          <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
          </svg>
        </div>
        <div>
          <h1 class="font-semibold text-foreground tracking-tight">Suplos</h1>
          <p class="text-xs text-foreground-subtle">Licitaciones</p>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 p-4 space-y-1">
        <RouterLink
          v-for="item in navigation"
          :key="item.path"
          :to="item.path"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all"
          :class="isActive(item.path) 
            ? 'bg-brand-500/10 text-brand-400 border border-brand-500/20' 
            : 'text-foreground-muted hover:text-foreground hover:bg-white/5'"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" :d="item.icon" />
          </svg>
          {{ item.name }}
        </RouterLink>
      </nav>

      <!-- Footer -->
      <div class="p-4 border-t border-[rgba(255,255,255,0.08)]">
        <div class="flex items-center gap-3 px-3 py-2">
          <div class="avatar avatar-sm bg-gradient-to-br from-brand-500 to-secondary">
            <span>S</span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-foreground truncate">Usuario</p>
            <p class="text-xs text-foreground-subtle truncate">Administrador</p>
          </div>
        </div>
      </div>
    </aside>

    <!-- Mobile Sidebar Overlay -->
    <div 
      v-if="sidebarOpen" 
      class="lg:hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm"
      @click="toggleSidebar"
    ></div>

    <!-- Mobile Sidebar -->
    <aside 
      v-if="sidebarOpen"
      class="lg:hidden fixed left-0 top-0 bottom-0 w-72 z-50 bg-[rgba(3,7,18,0.98)] backdrop-blur-xl border-r border-[rgba(255,255,255,0.08)] animate-slide-in"
    >
      <div class="flex items-center justify-between h-16 px-6 border-b border-[rgba(255,255,255,0.08)]">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 flex items-center justify-center">
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
          </div>
          <h1 class="font-semibold text-foreground">Suplos</h1>
        </div>
        <button @click="toggleSidebar" class="btn btn-ghost btn-icon btn-sm">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <nav class="p-4 space-y-1">
        <RouterLink
          v-for="item in navigation"
          :key="item.path"
          :to="item.path"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all"
          :class="isActive(item.path) 
            ? 'bg-brand-500/10 text-brand-400 border border-brand-500/20' 
            : 'text-foreground-muted hover:text-foreground hover:bg-white/5'"
          @click="toggleSidebar"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" :d="item.icon" />
          </svg>
          {{ item.name }}
        </RouterLink>
      </nav>
    </aside>

    <!-- Main Content -->
    <main class="lg:ml-64 min-h-screen">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
        <RouterView />
      </div>
    </main>
  </div>
</template>

<style scoped>
@keyframes slideIn {
  from { transform: translateX(-100%); }
  to { transform: translateX(0); }
}

.animate-slide-in {
  animation: slideIn 0.2s ease-out;
}
</style>
