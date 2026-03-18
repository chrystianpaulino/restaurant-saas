import { createRouter, createWebHistory } from 'vue-router';
import { useMasterAuthStore } from './stores/auth.js';

const routes = [
    {
        path: '/master/login',
        component: () => import('./views/LoginPage.vue'),
        meta: { public: true },
    },
    {
        path: '/master',
        children: [
            { path: '', redirect: '/master/dashboard' },
            { path: 'dashboard', component: () => import('./views/DashboardPage.vue') },
            { path: 'tenants/new', component: () => import('./views/CreateTenantPage.vue') },
            { path: 'tenants/:id', component: () => import('./views/TenantDetailPage.vue') },
        ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/master/dashboard' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to) => {
    const auth = useMasterAuthStore();
    if (!to.meta.public && !auth.isAuthenticated) {
        return '/master/login';
    }
    if (to.path === '/master/login' && auth.isAuthenticated) {
        return '/master/dashboard';
    }
});

export default router;
