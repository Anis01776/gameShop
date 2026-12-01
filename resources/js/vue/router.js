import { createRouter, createWebHistory } from "vue-router";
import JeuList from './pages/JeuList.vue';
import JeuDetail from './pages/JeuDetail.vue';
import NotFound from './pages/NotFound.vue';

export default createRouter({
    history: createWebHistory('/app'),
    routes: [
        {path: '/', name: 'jeux', component: JeuList},
        {path: '/jeux/:id', name: 'jeu', component: JeuDetail},
        {path: '/:pathMatch(.*)*', component: NotFound},
    ],
});