import { createRouter, createWebHistory } from 'vue-router';
import { useAdminStore } from './stores/admin.js';

const routes = [
    {
        path: '/admin/login',
        component: () => import('./views/LoginPage.vue'),
        meta: { public: true },
    },
    {
        path: '/admin',
        component: () => import('./components/AppLayout.vue'),
        children: [
            { path: '',        redirect: '/admin/orders' },
            { path: 'orders',     component: () => import('./views/OrdersPage.vue') },
            { path: 'products',   component: () => import('./views/ProductsPage.vue') },
            { path: 'categories', component: () => import('./views/CategoriesPage.vue') },
            { path: 'reports',    component: () => import('./views/ReportsPage.vue') },
        ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/admin/orders' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to) => {
    const admin = useAdminStore();
    if (!to.meta.public && !admin.isAuthenticated) {
        return '/admin/login';
    }
    if (to.path === '/admin/login' && admin.isAuthenticated) {
        return '/admin/orders';
    }
});

export default router;
