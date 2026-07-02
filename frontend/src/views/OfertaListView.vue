<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'

interface Oferta {
  id: number
  consecutivo: string
  objeto: string
  descripcion: string
  fecha_inicio: string
  fecha_cierre: string
  estado: string
  moneda: string
  presupuesto: number
}

const router = useRouter()
const ofertas = ref<Oferta[]>([])
const filtros = ref({ consecutive: '', objeto: '', descripcion: '' })
const currentPage = ref(1)
const perPage = ref(15)
const totalItems = ref(0)
const cargando = ref(false)
const error = ref('')
const filtrosExpandidos = ref(false)

const fetchOfertas = async () => {
  cargando.value = true
  error.value = ''
  try {
    const response = await api.get('/ofertas', {
      params: {
        page: currentPage.value,
        per_page: perPage.value,
        consecutivo: filtros.value.consecutive,
        objeto: filtros.value.objeto,
        descripcion: filtros.value.descripcion,
      },
    })
    ofertas.value = response.data.data ?? response.data ?? []
    totalItems.value = response.data.meta?.total ?? ofertas.value.length
  } catch {
    error.value = 'No se pudieron cargar las ofertas. Intenta de nuevo.'
  } finally {
    cargando.value = false
  }
}

const totalPages = computed(() => Math.ceil(totalItems.value / perPage.value) || 1)

const visiblePages = computed(() => {
  const pages: number[] = []
  const maxVisible = 5
  let start = Math.max(1, currentPage.value - Math.floor(maxVisible / 2))
  const end = Math.min(totalPages.value, start + maxVisible - 1)
  if (end - start + 1 < maxVisible) {
    start = Math.max(1, end - maxVisible + 1)
  }
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  return pages
})

const changePage = (page: number) => {
  if (page < 1 || page > totalPages.value) return
  currentPage.value = page
  fetchOfertas()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const filtrar = () => {
  currentPage.value = 1
  fetchOfertas()
}

const limpiarFiltros = () => {
  filtros.value = { consecutive: '', objeto: '', descripcion: '' }
  currentPage.value = 1
  fetchOfertas()
}

const exportarExcel = async () => {
  try {
    const response = await api.get('/ofertas/export', {
      params: {
        consecutivo: filtros.value.consecutive,
        objeto: filtros.value.objeto,
        descripcion: filtros.value.descripcion,
      },
      responseType: 'blob',
    })
    const url = window.URL.createObjectURL(new Blob([response.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', 'ofertas.xlsx')
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)
  } catch {
    error.value = 'Error al exportar el archivo.'
  }
}

const verDetalle = (id: number) => {
  router.push(`/ofertas/${id}`)
}

const nuevaOferta = () => {
  router.push('/ofertas/crear')
}

const cancelando = ref<number | null>(null)

const cancelarOferta = async (id: number) => {
  if (!confirm('¿Deseas cancelar esta oferta? El estado cambiara a Cancelada.')) return
  cancelando.value = id
  try {
    await api.put(`/ofertas/${id}/cancelar`)
    await fetchOfertas()
  } catch {
    error.value = 'No se pudo cancelar la oferta. Intenta de nuevo.'
  } finally {
    cancelando.value = null
  }
}

const estadoConfig: Record<string, { label: string; class: string }> = {
  Activa: { label: 'Activa', class: 'badge-success' },
  activa: { label: 'Activa', class: 'badge-success' },
  activo: { label: 'Activa', class: 'badge-success' },
  Cerrada: { label: 'Cerrada', class: 'badge-default' },
  cerrada: { label: 'Cerrada', class: 'badge-default' },
  Cancelada: { label: 'Cancelada', class: 'badge-destructive' },
  cancelada: { label: 'Cancelada', class: 'badge-destructive' },
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

const formatearMoneda = (valor: number, moneda: string) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: moneda,
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(valor)
}

onMounted(() => {
  fetchOfertas()
})
</script>

<template>
  <div class="animate-fade-in">
    <!-- Page Header -->
    <div class="mb-8">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-2">
        <div>
          <h1 class="text-2xl font-bold text-foreground tracking-tight">Ofertas</h1>
          <p class="text-foreground-muted text-sm mt-1">Gestiona las licitaciones y ofertas</p>
        </div>
        <div class="flex items-center gap-3">
          <button class="btn btn-outline" @click="exportarExcel">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span class="hidden sm:inline">Exportar</span>
          </button>
          <button class="btn btn-primary" @click="nuevaOferta">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Nueva Oferta
          </button>
        </div>
      </div>

      <!-- Stats -->
      <div class="flex items-center gap-6 text-sm">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-success"></span>
          <span class="text-foreground-muted">Activas</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-foreground-subtle"></span>
          <span class="text-foreground-muted">Cerradas</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-destructive"></span>
          <span class="text-foreground-muted">Canceladas</span>
        </div>
      </div>
    </div>

    <!-- Error Alert -->
    <div v-if="error" class="mb-6">
      <div class="alert alert-destructive">
        <svg class="alert-icon w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
        </svg>
        <div class="alert-content">
          <p class="alert-title">Error</p>
          <p class="alert-description">{{ error }}</p>
        </div>
        <button class="btn btn-ghost btn-sm" @click="error = ''">Cerrar</button>
      </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-6">
      <button 
        class="w-full flex items-center justify-between p-4 text-left hover:bg-white/5 transition-colors"
        @click="filtrosExpandidos = !filtrosExpandidos"
      >
        <div class="flex items-center gap-3">
          <svg class="w-4 h-4 text-foreground-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
          </svg>
          <span class="font-medium text-foreground">Filtros</span>
          <span v-if="filtros.consecutive || filtros.objeto || filtros.descripcion" class="badge badge-primary">Activos</span>
        </div>
        <svg 
          class="w-4 h-4 text-foreground-muted transition-transform"
          :class="{ 'rotate-180': filtrosExpandidos }"
          fill="none" stroke="currentColor" viewBox="0 0 24 24"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </button>

      <div v-show="filtrosExpandidos" class="px-4 pb-4 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div>
            <label class="label" for="filtroConsecutivo">Consecutivo</label>
            <input
              id="filtroConsecutivo"
              v-model="filtros.consecutive"
              type="text"
              class="input"
              placeholder="O-0001-25"
              @keyup.enter="filtrar"
            />
          </div>
          <div>
            <label class="label" for="filtroObjeto">Objeto</label>
            <input
              id="filtroObjeto"
              v-model="filtros.objeto"
              type="text"
              class="input"
              placeholder="Buscar por objeto..."
              @keyup.enter="filtrar"
            />
          </div>
          <div>
            <label class="label" for="filtroDescripcion">Descripción</label>
            <input
              id="filtroDescripcion"
              v-model="filtros.descripcion"
              type="text"
              class="input"
              placeholder="Buscar por descripción..."
              @keyup.enter="filtrar"
            />
          </div>
          <div class="flex items-end gap-2">
            <button class="btn btn-primary flex-1" @click="filtrar">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              Buscar
            </button>
            <button class="btn btn-outline" @click="limpiarFiltros">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Table Card -->
    <div class="card p-0 overflow-hidden">
      <!-- Loading State -->
      <div v-if="cargando" class="p-8 space-y-4">
        <div v-for="i in 5" :key="i" class="flex items-center gap-4">
          <div class="skeleton h-4 w-24 rounded"></div>
          <div class="skeleton h-4 flex-1 rounded"></div>
          <div class="skeleton h-4 w-32 rounded"></div>
          <div class="skeleton h-4 w-20 rounded"></div>
          <div class="skeleton h-8 w-24 rounded"></div>
        </div>
      </div>

      <!-- Table -->
      <div v-else class="table-container border-0 rounded-none">
        <table class="table">
          <thead>
            <tr>
              <th>Consecutivo</th>
              <th>Objeto</th>
              <th class="hidden md:table-cell">Presupuesto</th>
              <th class="hidden lg:table-cell">Fecha Cierre</th>
              <th>Estado</th>
              <th class="text-right">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr 
              v-for="oferta in ofertas" 
              :key="oferta.id"
              class="cursor-pointer"
              @click="verDetalle(oferta.id)"
            >
              <td>
                <span class="font-mono text-sm text-primary font-medium">{{ oferta.consecutivo || '—' }}</span>
              </td>
              <td>
                <div class="max-w-md">
                  <p class="font-medium text-foreground truncate">{{ oferta.objeto }}</p>
                  <p class="text-sm text-foreground-muted truncate">{{ oferta.descripcion }}</p>
                </div>
              </td>
              <td class="hidden md:table-cell">
                <span class="text-foreground font-medium">{{ formatearMoneda(oferta.presupuesto, oferta.moneda) }}</span>
              </td>
              <td class="hidden lg:table-cell">
                <span class="text-foreground-muted text-sm">{{ formatearFecha(oferta.fecha_cierre) }}</span>
              </td>
              <td>
                <span class="badge" :class="estadoConfig[oferta.estado]?.class || 'badge-default'">
                  {{ estadoConfig[oferta.estado]?.label || oferta.estado }}
                </span>
              </td>
              <td class="text-right" @click.stop>
                <div class="flex items-center justify-end gap-1">
                  <button 
                    class="btn btn-ghost btn-sm"
                    @click="verDetalle(oferta.id)"
                  >
                    Ver
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                  </button>
                  <button
                    v-if="oferta.estado === 'Activa' || oferta.estado === 'activa' || oferta.estado === 'activo'"
                    class="btn btn-ghost btn-sm text-destructive hover:text-destructive"
                    :disabled="cancelando === oferta.id"
                    @click="cancelarOferta(oferta.id)"
                  >
                    <div v-if="cancelando === oferta.id" class="spinner w-3 h-3"></div>
                    <template v-else>Cancelar</template>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Empty State -->
      <div v-if="!cargando && ofertas.length === 0" class="empty-state py-16">
        <svg class="empty-state-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <h3 class="empty-state-title">No hay ofertas</h3>
        <p class="empty-state-description">
          {{ filtros.consecutive || filtros.objeto || filtros.descripcion 
            ? 'No se encontraron ofertas con los filtros seleccionados.' 
            : 'Comienza creando tu primera oferta de licitación.' }}
        </p>
        <button v-if="!(filtros.consecutive || filtros.objeto || filtros.descripcion)" class="btn btn-primary mt-4" @click="nuevaOferta">
          Crear Oferta
        </button>
        <button v-else class="btn btn-outline mt-4" @click="limpiarFiltros">
          Limpiar Filtros
        </button>
      </div>

      <!-- Pagination -->
      <div v-if="totalPages > 1" class="flex items-center justify-between px-4 py-3 border-t border-[rgba(255,255,255,0.08)]">
        <p class="text-sm text-foreground-muted">
          Mostrando {{ (currentPage - 1) * perPage + 1 }} - {{ Math.min(currentPage * perPage, totalItems) }} de {{ totalItems }}
        </p>
        <div class="flex items-center gap-1">
          <button
            class="pagination-btn"
            :disabled="currentPage === 1"
            @click="changePage(currentPage - 1)"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
          </button>
          <button
            v-for="page in visiblePages"
            :key="page"
            class="pagination-btn"
            :class="{ active: currentPage === page }"
            @click="changePage(page)"
          >
            {{ page }}
          </button>
          <button
            class="pagination-btn"
            :disabled="currentPage === totalPages"
            @click="changePage(currentPage + 1)"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
