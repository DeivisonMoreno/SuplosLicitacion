<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../api'

interface Actividad {
  id: number
  codigo_producto: string
  producto: string
  segmento: string
  familia: string
  clase: string
}

interface Documento {
  id: number
  titulo: string
  descripcion: string
  archivo: string
  creado_en: string
}

interface Oferta {
  id: number
  consecutivo: string
  objeto: string
  descripcion: string
  moneda: string
  presupuesto: number
  actividad_id: number | null
  actividad: Actividad | null
  fecha_inicio: string
  hora_inicio: string
  fecha_cierre: string
  hora_cierre: string
  estado: string
  documentos: Documento[]
}

const route = useRoute()
const router = useRouter()
const id = Number(route.params.id)

const oferta = ref<Oferta | null>(null)
const activeTab = ref('info')
const cargando = ref(false)
const error = ref('')

const tabs = [
  { key: 'info', label: 'Información', icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' },
  { key: 'schedule', label: 'Cronograma', icon: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z' },
  { key: 'documents', label: 'Documentos', icon: 'M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z' },
]

const fetchOferta = async () => {
  cargando.value = true
  error.value = ''
  try {
    const response = await api.get(`/ofertas/${id}`)
    oferta.value = response.data
  } catch {
    error.value = 'No se pudo cargar la oferta. Verifica la conexión e intenta de nuevo.'
  } finally {
    cargando.value = false
  }
}

const editar = () => {
  router.push(`/ofertas/${id}/editar`)
}

const descargarDocumento = (docId: number) => {
  window.open(`/api/documentos/${docId}/download`, '_blank')
}

const formatearFecha = (fecha: string) => {
  if (!fecha) return '—'
  return new Date(fecha).toLocaleDateString('es-CO', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
  })
}

const formatearHora = (hora: string) => {
  if (!hora) return '—'
  return hora.substring(0, 5)
}

const formatearMoneda = (valor: number, moneda: string) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: moneda,
    minimumFractionDigits: 2,
  }).format(valor)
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

onMounted(() => {
  fetchOferta()
})
</script>

<template>
  <div class="animate-fade-in max-w-4xl mx-auto">
    <!-- Back -->
    <button 
      class="flex items-center gap-2 text-sm text-foreground-muted hover:text-foreground mb-6 transition-colors"
      @click="router.push('/')"
    >
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
      </svg>
      Volver a ofertas
    </button>

    <!-- Loading -->
    <div v-if="cargando" class="flex flex-col items-center justify-center py-20">
      <div class="spinner spinner-lg mb-4"></div>
      <p class="text-foreground-muted">Cargando oferta...</p>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="card p-8 text-center">
      <svg class="w-16 h-16 mx-auto text-destructive mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
      </svg>
      <h3 class="text-lg font-semibold text-foreground mb-2">Error al cargar</h3>
      <p class="text-foreground-muted mb-4">{{ error }}</p>
      <div class="flex items-center justify-center gap-3">
        <button class="btn btn-outline" @click="router.push('/')">Volver</button>
        <button class="btn btn-primary" @click="fetchOferta">Reintentar</button>
      </div>
    </div>

    <!-- Content -->
    <template v-else-if="oferta">
      <!-- Header -->
      <div class="mb-8">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-4">
          <div>
            <div class="flex items-center gap-3 mb-2">
              <span class="font-mono text-sm bg-brand-500/10 text-brand-400 px-3 py-1 rounded-full border border-brand-500/20">
                {{ oferta.consecutivo || 'Sin código' }}
              </span>
              <span class="badge" :class="estadoConfig[oferta.estado]?.class || 'badge-default'">
                {{ estadoConfig[oferta.estado]?.label || oferta.estado }}
              </span>
            </div>
            <h1 class="text-2xl font-bold text-foreground tracking-tight">{{ oferta.objeto }}</h1>
          </div>
          <button class="btn btn-outline self-start" @click="editar">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
            Editar
          </button>
        </div>

        <!-- Tabs -->
        <div class="tabs">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            class="tab"
            :class="{ active: activeTab === tab.key }"
            @click="activeTab = tab.key"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="tab.icon" />
            </svg>
            {{ tab.label }}
            <span v-if="tab.key === 'documents' && oferta.documentos?.length" class="ml-1 text-xs opacity-60">({{ oferta.documentos.length }})</span>
          </button>
        </div>
      </div>

      <!-- Tab: Info -->
      <div v-show="activeTab === 'info'" class="space-y-6 animate-fade-in">
        <!-- Description -->
        <div class="card p-6">
          <h3 class="text-sm font-semibold text-foreground-muted uppercase tracking-wide mb-4">Descripción</h3>
          <p class="text-foreground leading-relaxed">{{ oferta.descripcion }}</p>
        </div>

        <!-- Details Grid -->
        <div class="card p-6">
          <h3 class="text-sm font-semibold text-foreground-muted uppercase tracking-wide mb-4">Detalles</h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
              <p class="text-xs text-foreground-subtle uppercase tracking-wide mb-1">Moneda</p>
              <p class="font-medium text-foreground">{{ oferta.moneda }}</p>
            </div>
            <div>
              <p class="text-xs text-foreground-subtle uppercase tracking-wide mb-1">Presupuesto</p>
              <p class="font-semibold text-lg text-foreground">{{ formatearMoneda(oferta.presupuesto, oferta.moneda) }}</p>
            </div>
            <div class="sm:col-span-2">
              <p class="text-xs text-foreground-subtle uppercase tracking-wide mb-1">Actividad UNSPSC</p>
              <div v-if="oferta.actividad" class="mt-1">
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-brand-500/10 border border-brand-500/20">
                  <span class="font-mono text-xs text-brand-400">{{ oferta.actividad.codigo_producto }}</span>
                  <span class="text-sm text-foreground">{{ oferta.actividad.producto }}</span>
                </span>
                <p class="text-xs text-foreground-muted mt-2">
                  {{ oferta.actividad.segmento }} › {{ oferta.actividad.familia }} › {{ oferta.actividad.clase }}
                </p>
              </div>
              <p v-else class="text-foreground-muted">ID: {{ oferta.actividad_id }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab: Schedule -->
      <div v-show="activeTab === 'schedule'" class="space-y-6 animate-fade-in">
        <div class="card p-6">
          <h3 class="text-sm font-semibold text-foreground-muted uppercase tracking-wide mb-6">Cronograma de la Licitación</h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-8">
            <!-- Start -->
            <div class="relative">
              <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-success/10 border border-success/20 flex items-center justify-center">
                  <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  </svg>
                </div>
                <div>
                  <p class="text-xs text-foreground-subtle uppercase tracking-wide">Inicio</p>
                  <p class="text-sm font-medium text-foreground">Fecha y Hora de Apertura</p>
                </div>
              </div>
              <div class="ml-[4.5rem]">
                <p class="text-2xl font-bold text-foreground">{{ formatearFecha(oferta.fecha_inicio) }}</p>
                <p class="text-foreground-muted">{{ formatearHora(oferta.hora_inicio) }}</p>
              </div>
            </div>

            <!-- End -->
            <div class="relative">
              <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-destructive/10 border border-destructive/20 flex items-center justify-center">
                  <svg class="w-5 h-5 text-destructive" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                </div>
                <div>
                  <p class="text-xs text-foreground-subtle uppercase tracking-wide">Cierre</p>
                  <p class="text-sm font-medium text-foreground">Fecha y Hora de Cierre</p>
                </div>
              </div>
              <div class="ml-[4.5rem]">
                <p class="text-2xl font-bold text-foreground">{{ formatearFecha(oferta.fecha_cierre) }}</p>
                <p class="text-foreground-muted">{{ formatearHora(oferta.hora_cierre) }}</p>
              </div>
            </div>
          </div>

          <!-- Timeline Visual -->
          <div class="mt-8 pt-8 border-t border-[rgba(255,255,255,0.08)]">
            <div class="relative">
              <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-[rgba(255,255,255,0.08)]"></div>
              </div>
              <div class="relative flex justify-between">
                <div class="w-4 h-4 rounded-full bg-success border-4 border-background ring-4 ring-success/20"></div>
                <div class="w-4 h-4 rounded-full bg-destructive border-4 border-background ring-4 ring-destructive/20"></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab: Documents -->
      <div v-show="activeTab === 'documents'" class="space-y-6 animate-fade-in">
        <div v-if="oferta.documentos && oferta.documentos.length > 0" class="space-y-3">
          <div
            v-for="doc in oferta.documentos"
            :key="doc.id"
            class="card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-white/5 transition-colors"
          >
            <div class="flex items-center gap-4 flex-1 min-w-0">
              <div class="w-12 h-12 rounded-xl bg-brand-500/10 border border-brand-500/20 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
              </div>
              <div class="flex-1 min-w-0">
                <p class="font-medium text-foreground truncate">{{ doc.titulo }}</p>
                <p class="text-sm text-foreground-muted truncate">{{ doc.descripcion }}</p>
                <div class="flex items-center gap-3 mt-1.5 text-xs text-foreground-subtle">
                  <span class="flex items-center gap-1">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    {{ doc.archivo }}
                  </span>
                  <span>•</span>
                  <span>{{ doc.creado_en }}</span>
                </div>
              </div>
            </div>
            <button 
              class="btn btn-outline btn-sm shrink-0"
              @click="descargarDocumento(doc.id)"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
              </svg>
              Descargar
            </button>
          </div>
        </div>

        <!-- Empty State -->
        <div v-else class="card p-12 text-center">
          <svg class="w-16 h-16 mx-auto text-foreground-subtle opacity-30 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
          </svg>
          <h3 class="text-lg font-semibold text-foreground mb-2">Sin documentos</h3>
          <p class="text-foreground-muted text-sm max-w-md mx-auto">
            Esta oferta no tiene documentos adjuntos.
          </p>
        </div>
      </div>
    </template>
  </div>
</template>
