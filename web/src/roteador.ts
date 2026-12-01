import { createRouter, createWebHistory } from 'vue-router'
import MuralView from './views/MuralView.vue'

export const roteador = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'mural', component: MuralView, meta: { titulo: 'Mural' } },
    { path: '/ideia/:id(\\d+)', name: 'ideia', component: () => import('./views/IdeiaView.vue'), props: (r) => ({ id: Number(r.params.id) }) },
    { path: '/novidades', name: 'novidades', component: () => import('./views/NovidadesView.vue'), meta: { titulo: 'Novidades' } },
    { path: '/admin', name: 'admin', component: () => import('./views/AdminView.vue'), meta: { titulo: 'Administração' } },
    { path: '/:caminho(.*)*', name: 'nao-encontrado', component: () => import('./views/NaoEncontradoView.vue') },
  ],
  scrollBehavior: (_para, _de, salvo) => salvo ?? { top: 0 },
})

roteador.afterEach((para) => {
  const titulo = para.meta.titulo as string | undefined
  document.title = titulo ? `${titulo} · Mural de Ideias` : 'Mural de Ideias'
})
