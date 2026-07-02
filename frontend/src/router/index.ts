import { createRouter, createWebHistory } from 'vue-router'
import OfertaListView from '../views/OfertaListView.vue'
import OfertaCreateView from '../views/OfertaCreateView.vue'
import OfertaDetailView from '../views/OfertaDetailView.vue'
import OfertaEditView from '../views/OfertaEditView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'ofertas-list',
      component: OfertaListView,
    },
    {
      path: '/ofertas/crear',
      name: 'ofertas-create',
      component: OfertaCreateView,
    },
    {
      path: '/ofertas/:id',
      name: 'ofertas-detail',
      component: OfertaDetailView,
    },
    {
      path: '/ofertas/:id/editar',
      name: 'ofertas-edit',
      component: OfertaEditView,
    },
  ],
})

export default router
