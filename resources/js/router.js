import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from './stores/auth';
import { setMeta, clearJsonLd } from './composables/useMeta';
import { ADMIN_BASE, ADMIN_LOGIN } from './config';

import Storefront from './views/Storefront.vue';
import Login from './views/admin/Login.vue';
import AdminLayout from './views/admin/AdminLayout.vue';
import Dashboard from './views/admin/Dashboard.vue';
import CategoriesAdmin from './views/admin/Categories.vue';
import ProductsAdmin from './views/admin/Products.vue';
import OffersAdmin from './views/admin/Offers.vue';
import SettingsAdmin from './views/admin/Settings.vue';

const routes = [
    { path: '/', name: 'storefront', component: Storefront },
    { path: `${ADMIN_BASE}/login`, name: 'login', component: Login, meta: { guestOnly: true } },
    {
        path: ADMIN_BASE,
        component: AdminLayout,
        meta: { requiresAuth: true },
        children: [
            { path: '', redirect: { name: 'dashboard' } },
            { path: 'dashboard', name: 'dashboard', component: Dashboard },
            { path: 'categories', name: 'admin-categories', component: CategoriesAdmin },
            { path: 'products', name: 'admin-products', component: ProductsAdmin },
            { path: 'offers', name: 'admin-offers', component: OffersAdmin },
            { path: 'settings', name: 'admin-settings', component: SettingsAdmin },
        ],
    },
    // Block legacy /admin/* — redirect to storefront so scanners get nothing useful.
    { path: '/admin/:path(.*)*', redirect: '/' },
    { path: '/:pathMatch(.*)*', redirect: { name: 'storefront' } },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to) => {
    const auth = useAuthStore();
    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }
    if (to.meta.guestOnly && auth.isAuthenticated) {
        return { name: 'dashboard' };
    }
});

// Apply noindex on all admin routes (login + protected). Storefront sets its own
// meta via setMeta() in the component, which overrides this.
router.afterEach((to) => {
    const isAdmin = to.path.startsWith(ADMIN_BASE);
    if (isAdmin) {
        setMeta({
            title: 'Hanout Admin',
            robots: 'noindex, nofollow, noarchive',
        });
        clearJsonLd();
    }
});

export default router;
