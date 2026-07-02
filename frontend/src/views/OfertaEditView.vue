<script setup lang="ts">
import { useRoute } from 'vue-router'
import OfertaForm from '../components/OfertaForm.vue'

const route = useRoute()
const id = Number(route.params.id)
</script>

<template>
  <OfertaForm :is-edit="true" :oferta-id="id" />
</template>
