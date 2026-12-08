import { createRouter, createWebHistory } from 'vue-router';
import TerrainList from './pages/TerrainList.vue';
import TerrainDetail from './pages/TerrainDetail.vue';
import NotFound from './pages/NotFound.vue';

export default createRouter({
    history: createWebHistory('/app/'),
    routes: [
        {
            path: '/',
            name: 'terrains',
            component: TerrainList,
        },
        {
            path: '/terrains/:id',
            name: 'terrain',
            component: TerrainDetail,
        },
        {
            path: '/:pathMatch(.*)*',
            name: 'not-found',
            component: NotFound,
        },
    ],
    scrollBehavior() {
        return { top: 0 };
    },
});