<script setup lang="ts">
import { ref, computed } from 'vue'
import api from '../api'

const props = defineProps<{
  ofertaId: number
  show: boolean
}>()

const emit = defineEmits<{
  (e: 'documento-agregado'): void
  (e: 'close'): void
}>()

const form = ref({
  titulo: '',
  descripcion: '',
  archivo: null as File | null,
})

const errores = ref<Record<string, string>>({})
const guardando = ref(false)
const fileInput = ref<HTMLInputElement | null>(null)
const error = ref('')
const dragOver = ref(false)

const maxTitulo = 100
const maxDescripcion = 200
const maxFileSize = 10 * 1024 * 1024

const tituloLength = computed(() => form.value.titulo.length)
const descripcionLength = computed(() => form.value.descripcion.length)

const validar = (): boolean => {
  const e: Record<string, string> = {}

  if (!form.value.titulo.trim()) e.titulo = 'El título es requerido'
  else if (form.value.titulo.length > maxTitulo) e.titulo = `Máximo ${maxTitulo} caracteres`

  if (!form.value.descripcion.trim()) e.descripcion = 'La descripción es requerida'
  else if (form.value.descripcion.length > maxDescripcion) e.descripcion = `Máximo ${maxDescripcion} caracteres`

  if (!form.value.archivo) {
    e.archivo = 'Selecciona un archivo'
  } else {
    if (form.value.archivo.size > maxFileSize) {
      e.archivo = 'El archivo no puede superar 10MB'
    } else {
      const tipo = form.value.archivo.type
      const nombre = form.value.archivo.name.toLowerCase()
      const esPdf = tipo === 'application/pdf' || nombre.endsWith('.pdf')
      const esZip = tipo === 'application/zip' || tipo === 'application/x-zip-compressed' || nombre.endsWith('.zip')
      if (!esPdf && !esZip) e.archivo = 'Solo se permiten archivos PDF o ZIP'
    }
  }

  errores.value = e
  return Object.keys(e).length === 0
}

const onFileChange = (event: Event) => {
  const target = event.target as HTMLInputElement
  if (target.files && target.files.length > 0) {
    const file = target.files[0]
    if (file) {
      form.value.archivo = file
      errores.value.archivo = ''
    }
  }
}

const onDrop = (event: DragEvent) => {
  event.preventDefault()
  dragOver.value = false
  const files = event.dataTransfer?.files
  if (files && files.length > 0) {
    const file = files[0]
    if (file) {
      form.value.archivo = file
      errores.value.archivo = ''
    }
  }
}

const guardar = async () => {
  if (!validar()) return
  guardando.value = true
  error.value = ''
  try {
    const data = new FormData()
    data.append('titulo', form.value.titulo)
    data.append('descripcion', form.value.descripcion)
    if (form.value.archivo) {
      data.append('archivo', form.value.archivo)
    }

    await api.post(`/ofertas/${props.ofertaId}/documentos`, data, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    resetForm()
    emit('documento-agregado')
  } catch (err) {
    const message = (err as { response?: { data?: { message?: string } } }).response?.data?.message
    error.value = message ?? 'Error al guardar el documento.'
  } finally {
    guardando.value = false
  }
}

const resetForm = () => {
  form.value.titulo = ''
  form.value.descripcion = ''
  form.value.archivo = null
  errores.value = {}
  error.value = ''
  if (fileInput.value) {
    fileInput.value.value = ''
  }
}

const cerrar = () => {
  resetForm()
  emit('close')
}
</script>

<template>
  <Teleport to="body">
    <div v-if="show" class="dialog-overlay" @click.self="cerrar">
      <div class="dialog dialog-lg animate-in" role="dialog" aria-modal="true">
        <!-- Header -->
        <div class="dialog-header">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-secondary/10 border border-secondary/20 flex items-center justify-center">
              <svg class="w-5 h-5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
              </svg>
            </div>
            <div>
              <h2 class="dialog-title">Agregar Documento</h2>
              <p class="text-xs text-foreground-subtle">PDF o ZIP, máximo 10MB</p>
            </div>
          </div>
          <button class="btn btn-ghost btn-icon btn-sm" @click="cerrar" aria-label="Cerrar">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <!-- Body -->
        <div class="dialog-body space-y-5">
          <!-- Error -->
          <div v-if="error" class="alert alert-destructive">
            <svg class="alert-icon w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
            </svg>
            <div class="alert-content">
              <p class="alert-description">{{ error }}</p>
            </div>
          </div>

          <!-- Titulo -->
          <div>
            <label class="label label-required" for="docTitulo">Título</label>
            <input
              id="docTitulo"
              v-model="form.titulo"
              type="text"
              class="input"
              :class="{ 'input-error': errores.titulo }"
              maxlength="100"
              placeholder="Nombre del documento"
            />
            <div class="flex justify-between mt-1.5">
              <span v-if="errores.titulo" class="text-xs text-destructive">{{ errores.titulo }}</span>
              <span class="text-xs text-foreground-subtle ml-auto">{{ tituloLength }}/{{ maxTitulo }}</span>
            </div>
          </div>

          <!-- Descripcion -->
          <div>
            <label class="label label-required" for="docDescripcion">Descripción</label>
            <textarea
              id="docDescripcion"
              v-model="form.descripcion"
              class="input resize-none"
              :class="{ 'input-error': errores.descripcion }"
              rows="3"
              maxlength="200"
              placeholder="Breve descripción del contenido"
            ></textarea>
            <div class="flex justify-between mt-1.5">
              <span v-if="errores.descripcion" class="text-xs text-destructive">{{ errores.descripcion }}</span>
              <span class="text-xs text-foreground-subtle ml-auto">{{ descripcionLength }}/{{ maxDescripcion }}</span>
            </div>
          </div>

          <!-- File Upload -->
          <div>
            <label class="label label-required">Archivo</label>
            <div
              class="file-input"
              :class="{ 'border-brand-500 bg-brand-500/5': dragOver, 'border-destructive': errores.archivo }"
              @click="fileInput?.click()"
              @dragover.prevent="dragOver = true"
              @dragleave.prevent="dragOver = false"
              @drop.prevent="onDrop"
            >
              <input
                ref="fileInput"
                type="file"
                class="hidden"
                accept=".pdf,.zip"
                @change="onFileChange"
              />
              
              <div v-if="!form.archivo">
                <svg class="w-10 h-10 mx-auto text-foreground-subtle mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
                <p class="text-sm text-foreground-muted mb-1">
                  <span class="text-primary font-medium">Haz clic para seleccionar</span> o arrastra el archivo
                </p>
                <p class="text-xs text-foreground-subtle">PDF o ZIP hasta 10MB</p>
              </div>

              <div v-else class="flex items-center justify-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-brand-500/10 flex items-center justify-center">
                  <svg class="w-6 h-6 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                  </svg>
                </div>
                <div class="text-left">
                  <p class="font-medium text-foreground">{{ form.archivo.name }}</p>
                  <p class="text-sm text-foreground-muted">{{ (form.archivo.size / 1024 / 1024).toFixed(2) }} MB</p>
                </div>
              </div>
            </div>
            <span v-if="errores.archivo" class="text-xs text-destructive mt-1.5 block">{{ errores.archivo }}</span>
          </div>
        </div>

        <!-- Footer -->
        <div class="dialog-footer">
          <button class="btn btn-outline" @click="cerrar">Cancelar</button>
          <button class="btn btn-primary min-w-[120px]" :disabled="guardando" @click="guardar">
            <div v-if="guardando" class="spinner w-4 h-4"></div>
            <span v-else>Guardar</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
