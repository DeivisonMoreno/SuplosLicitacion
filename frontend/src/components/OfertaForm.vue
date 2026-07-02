<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'
import DocumentoModal from './DocumentoModal.vue'

const props = defineProps<{
  isEdit: boolean
  ofertaId?: number | null
}>()

const router = useRouter()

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

const actividades = ref<Actividad[]>([])
const cargandoActividades = ref(false)
const documentos = ref<Documento[]>([])
const showModal = ref(false)
const guardando = ref(false)
const cargando = ref(false)
const error = ref('')
const exito = ref('')

const form = ref({
  objeto: '',
  descripcion: '',
  moneda: 'COP',
  presupuesto: 0,
  actividad_id: null as number | null,
  fecha_inicio: '',
  hora_inicio: '',
  fecha_cierre: '',
  hora_cierre: '',
})

const errores = ref<Record<string, string>>({})

const maxObjeto = 150
const maxDescripcion = 400

const objetoLength = computed(() => form.value.objeto.length)
const descripcionLength = computed(() => form.value.descripcion.length)

const buscarActividad = ref('')
const actividadesFiltradas = computed(() => {
  if (!buscarActividad.value) return actividades.value.slice(0, 50)
  const q = buscarActividad.value.toLowerCase()
  return actividades.value
    .filter(a =>
      a.codigo_producto.toLowerCase().includes(q) ||
      a.producto.toLowerCase().includes(q) ||
      a.segmento.toLowerCase().includes(q)
    )
    .slice(0, 50)
})

const selectAbierto = ref(false)

const validar = (): boolean => {
  const e: Record<string, string> = {}

  if (!form.value.objeto.trim()) e.objeto = 'El objeto es requerido'
  else if (form.value.objeto.length > maxObjeto) e.objeto = `Máximo ${maxObjeto} caracteres`

  if (!form.value.descripcion.trim()) e.descripcion = 'La descripción es requerida'
  else if (form.value.descripcion.length > maxDescripcion) e.descripcion = `Máximo ${maxDescripcion} caracteres`

  if (!form.value.moneda) e.moneda = 'La moneda es requerida'

  if (!form.value.presupuesto || form.value.presupuesto <= 0) {
    e.presupuesto = 'El presupuesto debe ser mayor a 0'
  } else {
    const parts = form.value.presupuesto.toString().split('.')
    if (parts[1] && parts[1].length > 2) {
      e.presupuesto = 'Máximo 2 decimales'
    }
  }

  if (!form.value.actividad_id) e.actividad_id = 'Selecciona una actividad'

  if (!form.value.fecha_inicio) e.fecha_inicio = 'La fecha de inicio es requerida'
  if (!form.value.hora_inicio) e.hora_inicio = 'La hora de inicio es requerida'
  if (!form.value.fecha_cierre) e.fecha_cierre = 'La fecha de cierre es requerida'
  if (!form.value.hora_cierre) e.hora_cierre = 'La hora de cierre es requerida'

  if (form.value.fecha_inicio && form.value.fecha_cierre) {
    const fi = new Date(`${form.value.fecha_inicio}T${form.value.hora_inicio || '00:00'}`)
    const fc = new Date(`${form.value.fecha_cierre}T${form.value.hora_cierre || '00:00'}`)
    if (fc <= fi) {
      e.fecha_cierre = 'La fecha de cierre debe ser posterior a la de inicio'
    }
  }

  if (props.isEdit && documentos.value.length === 0) {
    e.documentos = 'Debes adjuntar al menos un documento'
  }

  errores.value = e
  return Object.keys(e).length === 0
}

const formValido = computed(() => validar())

const cargarActividades = async () => {
  cargandoActividades.value = true
  try {
    const response = await api.get('/actividades')
    actividades.value = response.data
  } catch {
    error.value = 'Error al cargar las actividades.'
  } finally {
    cargandoActividades.value = false
  }
}

const cargarOferta = async () => {
  if (!props.isEdit || !props.ofertaId) return
  cargando.value = true
  try {
    const response = await api.get(`/ofertas/${props.ofertaId}`)
    const data = response.data
    form.value.objeto = data.objeto ?? ''
    form.value.descripcion = data.descripcion ?? ''
    form.value.moneda = data.moneda ?? 'COP'
    form.value.presupuesto = data.presupuesto ?? 0
    form.value.actividad_id = data.actividad_id ?? null
    form.value.fecha_inicio = data.fecha_inicio ?? ''
    form.value.hora_inicio = data.hora_inicio ?? ''
    form.value.fecha_cierre = data.fecha_cierre ?? ''
    form.value.hora_cierre = data.hora_cierre ?? ''
    if (data.documentos) {
      documentos.value = data.documentos
    }
    if (data.actividad) {
      buscarActividad.value = `${data.actividad.codigo_producto} - ${data.actividad.producto}`
    }
  } catch {
    error.value = 'Error al cargar la oferta.'
  } finally {
    cargando.value = false
  }
}

const guardar = async () => {
  if (!validar()) return
  guardando.value = true
  error.value = ''
  try {
    const payload = { ...form.value }
    if (props.isEdit && props.ofertaId) {
      await api.put(`/ofertas/${props.ofertaId}`, payload)
      exito.value = 'Oferta actualizada correctamente'
    } else {
      await api.post('/ofertas', payload)
      exito.value = 'Oferta creada correctamente'
    }
    setTimeout(() => router.push('/'), 1500)
  } catch (err) {
    const message = (err as { response?: { data?: { message?: string } } }).response?.data?.message
    error.value = message ?? 'Error al guardar la oferta.'
  } finally {
    guardando.value = false
  }
}

const onDocumentoAgregado = () => {
  showModal.value = false
  if (props.isEdit && props.ofertaId) {
    api.get(`/ofertas/${props.ofertaId}`).then((response) => {
      if (response.data.documentos) {
        documentos.value = response.data.documentos
      }
    })
  }
}

const seleccionarActividad = (act: Actividad) => {
  form.value.actividad_id = act.id
  buscarActividad.value = `${act.codigo_producto} - ${act.producto}`
  selectAbierto.value = false
}

const cerrarSelect = () => {
  setTimeout(() => { selectAbierto.value = false }, 150)
}

onMounted(() => {
  cargarActividades()
  cargarOferta()
})

watch(() => props.ofertaId, (newId, oldId) => {
  if (newId && newId !== oldId) {
    cargarOferta()
  }
})
</script>

<template>
  <div class="animate-fade-in max-w-3xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
      <button 
        class="flex items-center gap-2 text-sm text-foreground-muted hover:text-foreground mb-4 transition-colors"
        @click="router.push('/')"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
        Volver a ofertas
      </button>

      <h1 class="text-2xl font-bold text-foreground tracking-tight">
        {{ isEdit ? 'Editar Oferta' : 'Nueva Oferta' }}
      </h1>
      <p class="text-foreground-muted text-sm mt-1">
        {{ isEdit ? 'Modifica los datos de la licitação' : 'Completa la información para crear una nova licitação' }}
      </p>
    </div>

    <!-- Alerts -->
    <div v-if="error" class="mb-6">
      <div class="alert alert-destructive">
        <svg class="alert-icon w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
        </svg>
        <div class="alert-content">
          <p class="alert-title">Error</p>
          <p class="alert-description">{{ error }}</p>
        </div>
      </div>
    </div>

    <div v-if="exito" class="mb-6">
      <div class="alert alert-success">
        <svg class="alert-icon w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div class="alert-content">
          <p class="alert-title">Éxito</p>
          <p class="alert-description">{{ exito }}</p>
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="cargando" class="flex justify-center py-12">
      <div class="spinner spinner-lg"></div>
    </div>

    <template v-else>
      <!-- Step 1: Basic Info -->
      <div class="card mb-4">
        <div class="flex items-center gap-4 p-5 border-b border-[rgba(255,255,255,0.08)]">
          <div class="w-8 h-8 rounded-full bg-brand-500/10 border border-brand-500/20 flex items-center justify-center">
            <span class="text-sm font-semibold text-brand-400">1</span>
          </div>
          <div>
            <h2 class="font-semibold text-foreground">Información Básica</h2>
            <p class="text-sm text-foreground-muted">Datos generales de la oferta</p>
          </div>
        </div>

        <div class="p-5 space-y-5">
          <!-- Objeto -->
          <div>
            <label class="label label-required" for="objeto">Objeto</label>
            <input
              id="objeto"
              v-model="form.objeto"
              type="text"
              class="input"
              :class="{ 'input-error': errores.objeto }"
              maxlength="150"
              placeholder="Describe brevemente el objeto de la licitação"
            />
            <div class="flex justify-between mt-1.5">
              <span v-if="errores.objeto" class="text-xs text-destructive">{{ errores.objeto }}</span>
              <span class="text-xs text-foreground-subtle ml-auto">{{ objetoLength }}/{{ maxObjeto }}</span>
            </div>
          </div>

          <!-- Descripcion -->
          <div>
            <label class="label label-required" for="descripcion">Descripción / Alcance</label>
            <textarea
              id="descripcion"
              v-model="form.descripcion"
              class="input resize-none"
              :class="{ 'input-error': errores.descripcion }"
              rows="4"
              maxlength="400"
              placeholder="Describe el alcance, especificaciones y requisitos de la licitação"
            ></textarea>
            <div class="flex justify-between mt-1.5">
              <span v-if="errores.descripcion" class="text-xs text-destructive">{{ errores.descripcion }}</span>
              <span class="text-xs text-foreground-subtle ml-auto">{{ descripcionLength }}/{{ maxDescripcion }}</span>
            </div>
          </div>

          <!-- Row: Moneda, Presupuesto, Actividad -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
              <label class="label label-required" for="moneda">Moneda</label>
              <select
                id="moneda"
                v-model="form.moneda"
                class="input select"
                :class="{ 'input-error': errores.moneda }"
              >
                <option value="COP">COP - Peso Colombiano</option>
                <option value="USD">USD - Dólar Americano</option>
                <option value="EUR">EUR - Euro</option>
              </select>
              <span v-if="errores.moneda" class="text-xs text-destructive mt-1.5 block">{{ errores.moneda }}</span>
            </div>

            <div>
              <label class="label label-required" for="presupuesto">Presupuesto</label>
              <input
                id="presupuesto"
                v-model.number="form.presupuesto"
                type="number"
                step="0.01"
                min="0"
                class="input"
                :class="{ 'input-error': errores.presupuesto }"
                placeholder="0.00"
              />
              <span v-if="errores.presupuesto" class="text-xs text-destructive mt-1.5 block">{{ errores.presupuesto }}</span>
            </div>
          </div>

          <!-- Actividad UNSPSC -->
          <div>
            <label class="label label-required">Actividad UNSPSC</label>
            <div class="relative">
              <input
                v-model="buscarActividad"
                type="text"
                class="input pr-10"
                :class="{ 'input-error': errores.actividad_id }"
                :disabled="cargandoActividades"
                placeholder="Busca por código o nombre..."
                @focus="selectAbierto = true"
                @blur="cerrarSelect"
              />
              <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 text-foreground-subtle pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>

              <!-- Dropdown -->
              <div 
                v-if="selectAbierto && !cargandoActividades"
                class="absolute z-100 w-full mt-1 bg-[rgba(15,23,42,0.98)] border border-[rgba(255,255,255,0.1)] rounded-lg shadow-lg max-h-64 overflow-y-auto"
              >
                <div
                  v-for="act in actividadesFiltradas"
                  :key="act.id"
                  class="px-3 py-2.5 cursor-pointer hover:bg-white/5 transition-colors border-b border-[rgba(255,255,255,0.04)] last:border-0"
                  :class="{ 'bg-brand-500/10': form.actividad_id === act.id }"
                  @mousedown.prevent="seleccionarActividad(act)"
                >
                  <div class="flex items-start gap-2">
                    <span class="font-mono text-xs text-brand-400 bg-brand-500/10 px-1.5 py-0.5 rounded shrink-0">{{ act.codigo_producto }}</span>
                    <span class="text-sm text-foreground">{{ act.producto }}</span>
                  </div>
                  <p class="text-xs text-foreground-subtle mt-1 pl-[calc(0.5rem+2px)]">{{ act.segmento }} › {{ act.familia }}</p>
                </div>
                <div v-if="actividadesFiltradas.length === 0" class="px-3 py-4 text-center text-sm text-foreground-muted">
                  No se encontraron resultados
                </div>
              </div>

              <div v-if="cargandoActividades" class="absolute right-3 top-1/2 -translate-y-1/2">
                <div class="spinner w-4 h-4"></div>
              </div>
            </div>
            <span v-if="errores.actividad_id" class="text-xs text-destructive mt-1.5 block">{{ errores.actividad_id }}</span>
          </div>
        </div>
      </div>

      <!-- Step 2: Schedule -->
      <div class="card mb-4">
        <div class="flex items-center gap-4 p-5 border-b border-[rgba(255,255,255,0.08)]">
          <div class="w-8 h-8 rounded-full bg-cyan-500/10 border border-cyan-500/20 flex items-center justify-center">
            <span class="text-sm font-semibold text-cyan-400">2</span>
          </div>
          <div>
            <h2 class="font-semibold text-foreground">Cronograma</h2>
            <p class="text-sm text-foreground-muted">Fechas y horarios de la licitação</p>
          </div>
        </div>

        <div class="p-5">
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
              <label class="label label-required" for="fecha_inicio">Fecha Inicio</label>
              <input
                id="fecha_inicio"
                v-model="form.fecha_inicio"
                type="date"
                class="input"
                :class="{ 'input-error': errores.fecha_inicio }"
              />
              <span v-if="errores.fecha_inicio" class="text-xs text-destructive mt-1.5 block">{{ errores.fecha_inicio }}</span>
            </div>

            <div>
              <label class="label label-required" for="hora_inicio">Hora Inicio</label>
              <input
                id="hora_inicio"
                v-model="form.hora_inicio"
                type="time"
                class="input"
                :class="{ 'input-error': errores.hora_inicio }"
              />
              <span v-if="errores.hora_inicio" class="text-xs text-destructive mt-1.5 block">{{ errores.hora_inicio }}</span>
            </div>

            <div>
              <label class="label label-required" for="fecha_cierre">Fecha Cierre</label>
              <input
                id="fecha_cierre"
                v-model="form.fecha_cierre"
                type="date"
                class="input"
                :class="{ 'input-error': errores.fecha_cierre }"
              />
              <span v-if="errores.fecha_cierre" class="text-xs text-destructive mt-1.5 block">{{ errores.fecha_cierre }}</span>
            </div>

            <div>
              <label class="label label-required" for="hora_cierre">Hora Cierre</label>
              <input
                id="hora_cierre"
                v-model="form.hora_cierre"
                type="time"
                class="input"
                :class="{ 'input-error': errores.hora_cierre }"
              />
              <span v-if="errores.hora_cierre" class="text-xs text-destructive mt-1.5 block">{{ errores.hora_cierre }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Step 3: Documents (Edit mode only) -->
      <div v-if="isEdit" class="card mb-6">
        <div class="flex items-center justify-between p-5 border-b border-[rgba(255,255,255,0.08)]">
          <div class="flex items-center gap-4">
            <div class="w-8 h-8 rounded-full bg-secondary/10 border border-secondary/20 flex items-center justify-center">
              <span class="text-sm font-semibold text-secondary">3</span>
            </div>
            <div>
              <h2 class="font-semibold text-foreground">Documentos</h2>
              <p class="text-sm text-foreground-muted">Archivos adjuntos de la oferta</p>
            </div>
          </div>
          <button class="btn btn-outline btn-sm" @click="showModal = true">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Agregar
          </button>
        </div>

        <div class="p-5">
          <div v-if="documentos.length > 0" class="space-y-2">
            <div
              v-for="doc in documentos"
              :key="doc.id"
              class="flex items-center gap-3 p-3 rounded-lg bg-white/5 border border-[rgba(255,255,255,0.05)]"
            >
              <div class="w-10 h-10 rounded-lg bg-brand-500/10 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
              </div>
              <div class="flex-1 min-w-0">
                <p class="font-medium text-foreground text-sm truncate">{{ doc.titulo }}</p>
                <p class="text-xs text-foreground-muted truncate">{{ doc.archivo }}</p>
              </div>
              <span class="text-xs text-foreground-subtle shrink-0">{{ doc.creado_en }}</span>
            </div>
          </div>
          <div v-else class="text-center py-8">
            <svg class="w-12 h-12 mx-auto text-foreground-subtle opacity-50 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
            </svg>
            <p class="text-sm text-foreground-muted">No hay documentos adjuntos</p>
          </div>
          <span v-if="errores.documentos" class="text-xs text-destructive mt-2 block">{{ errores.documentos }}</span>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex items-center justify-end gap-3 pt-2">
        <button class="btn btn-outline" @click="router.push('/')">
          Cancelar
        </button>
        <button 
          class="btn btn-primary min-w-[140px]" 
          :disabled="!formValido || guardando"
          @click="guardar"
        >
          <div v-if="guardando" class="spinner w-4 h-4"></div>
          <span v-else>{{ isEdit ? 'Actualizar' : 'Crear Oferta' }}</span>
        </button>
      </div>
    </template>

    <DocumentoModal
      v-if="isEdit && ofertaId"
      :oferta-id="ofertaId"
      :show="showModal"
      @documento-agregado="onDocumentoAgregado"
      @close="showModal = false"
    />
  </div>
</template>
