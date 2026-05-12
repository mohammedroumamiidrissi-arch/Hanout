<script setup>
import { ref, onMounted, computed } from 'vue';
import { RouterLink } from 'vue-router';
import api from '../../api';
import { useAuthStore } from '../../stores/auth';
import { useNotificationStore } from '../../stores/notifications';
import { useT } from '../../composables/useT';
import Icon from '../../components/Icon.vue';
import CountUp from '../../components/CountUp.vue';
import BusinessOverview from '../../components/admin/BusinessOverview.vue';

const stats = ref(null);
const loading = ref(true);
const auth = useAuthStore();
const notif = useNotificationStore();
const { t } = useT();

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/stats');
        stats.value = data;
    } finally {
        loading.value = false;
    }
}

onMounted(load);

const cards = computed(() => stats.value ? [
    {
        label: t('dashboard.totalProducts'), value: stats.value.products_total,
        icon: 'box', tint: 'from-blue-500 to-blue-600', glow: 'shadow-blue-500/30',
        sub: `${stats.value.products_active} ${t('common.active').toLowerCase()}`,
    },
    {
        label: t('dashboard.categoriesCount'), value: stats.value.categories_total,
        icon: 'tag', tint: 'from-purple-500 to-purple-600', glow: 'shadow-purple-500/30',
        sub: t('dashboard.organized'),
    },
    {
        label: t('dashboard.inventoryValue'), value: Math.round(stats.value.inventory_value || 0),
        icon: 'tagPrice', tint: 'from-emerald-500 to-emerald-600', glow: 'shadow-emerald-500/30',
        suffix: t('common.currency'), sub: t('dashboard.inStockSub'),
    },
    {
        label: t('dashboard.lowStockCount'), value: stats.value.low_stock,
        icon: 'alert',
        tint: stats.value.low_stock > 0 ? 'from-amber-500 to-orange-600' : 'from-gray-400 to-gray-500',
        glow: stats.value.low_stock > 0 ? 'shadow-amber-500/30' : 'shadow-gray-400/10',
        sub: stats.value.out_of_stock > 0
            ? t('dashboard.outOfStockSub', { n: stats.value.out_of_stock })
            : t('dashboard.allGoodSub'),
    },
] : []);

const categoryChart = computed(() => {
    if (!stats.value?.by_category?.length) return [];
    const max = Math.max(...stats.value.by_category.map((c) => c.products_count), 1);
    const palette = [
        'from-blue-400 to-blue-600',
        'from-emerald-400 to-emerald-600',
        'from-amber-400 to-amber-600',
        'from-purple-400 to-purple-600',
        'from-rose-400 to-rose-600',
        'from-teal-400 to-teal-600',
    ];
    return stats.value.by_category.map((c, i) => ({
        ...c,
        pct: Math.round((c.products_count / max) * 100),
        color: palette[i % palette.length],
    }));
});
</script>

<template>
    <div>
        <div class="mb-6 flex items-end justify-between flex-wrap gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-2">
                    <Icon name="sparkles" :size="22" class="text-brand-500" />
                    {{ t('dashboard.welcome', { name: auth.user?.name?.split(' ')[0] || t('common.admin') }) }}
                </h1>
                <p class="text-gray-500 text-sm mt-1">{{ t('dashboard.welcomeDesc') }}</p>
            </div>
            <button class="btn-ghost text-sm" @click="load" :class="{ 'pointer-events-none': loading }">
                <Icon name="refresh" :size="16" :class="{ 'animate-spin': loading }" />
                {{ t('common.refresh') }}
            </button>
        </div>

        <!-- Stat cards -->
        <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div v-for="n in 4" :key="n" class="bg-white rounded-xl p-5 border border-gray-100">
                <div class="skeleton h-3 w-24 mb-3"></div>
                <div class="skeleton h-8 w-20 mb-2"></div>
                <div class="skeleton h-3 w-16"></div>
            </div>
        </div>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div
                v-for="card in cards" :key="card.label"
                class="bg-white rounded-2xl p-5 shadow-sm ring-1 ring-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition group flex items-start justify-between"
            >
                <div class="flex-1 min-w-0">
                    <p class="text-xs uppercase tracking-wider text-gray-500 font-semibold">{{ card.label }}</p>
                    <p class="text-3xl font-extrabold text-gray-900 mt-1 leading-none">
                        <CountUp :value="card.value" />
                        <span v-if="card.suffix" class="text-base font-semibold text-gray-500 ms-1">{{ card.suffix }}</span>
                    </p>
                    <p class="text-xs text-gray-500 mt-1.5 flex items-center gap-1">
                        <Icon name="trendUp" :size="11" />
                        {{ card.sub }}
                    </p>
                </div>
                <div :class="['w-12 h-12 rounded-xl flex items-center justify-center text-white shrink-0 shadow-lg group-hover:scale-110 transition bg-gradient-to-br', card.tint, card.glow]">
                    <Icon :name="card.icon" :size="22" />
                </div>
            </div>
        </div>

        <!-- Business overview (orders / revenue / chart) -->
        <div class="mt-8 mb-6">
            <BusinessOverview />
        </div>

        <!-- Section divider -->
        <div class="my-6 flex items-center gap-3">
            <div class="flex-1 h-px bg-gray-200"></div>
            <span class="text-xs uppercase tracking-wider text-gray-400 font-semibold">{{ t('dashboard.inventoryDivider') }}</span>
            <div class="flex-1 h-px bg-gray-200"></div>
        </div>

        <!-- Out-of-stock banner -->
        <transition name="slide-down">
            <div
                v-if="!loading && stats?.out_of_stock > 0"
                class="mt-6 bg-gradient-to-r from-red-50 to-orange-50 border border-red-200 rounded-2xl p-4 flex items-start gap-3"
            >
                <div class="w-10 h-10 bg-red-500 rounded-full flex items-center justify-center text-white shrink-0 shadow-lg shadow-red-500/30">
                    <Icon name="alert" :size="20" />
                </div>
                <div class="flex-1">
                    <p class="font-semibold text-red-900">
                        {{ t('dashboard.outOfStockTitle', { n: stats.out_of_stock }) }}
                    </p>
                    <p class="text-sm text-red-700/90 mt-0.5">{{ t('dashboard.outOfStockDesc') }}</p>
                </div>
                <RouterLink
                    :to="{ name: 'admin-products' }"
                    class="inline-flex items-center gap-1 text-sm font-medium text-red-700 hover:text-red-900 whitespace-nowrap pt-1"
                >
                    {{ t('common.manage') }} <Icon name="arrowRight" :size="14" class="rtl-flip" />
                </RouterLink>
            </div>
        </transition>

        <!-- Two-column layout -->
        <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Category bar chart -->
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm ring-1 ring-gray-100 p-5">
                <div class="flex items-end justify-between mb-5">
                    <div>
                        <h2 class="font-semibold text-gray-900 flex items-center gap-2">
                            <Icon name="dashboard" :size="18" class="text-brand-500" />
                            {{ t('dashboard.byCategoryTitle') }}
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">{{ t('dashboard.byCategoryDesc') }}</p>
                    </div>
                    <RouterLink
                        :to="{ name: 'admin-categories' }"
                        class="text-sm text-brand-600 hover:text-brand-700 font-medium inline-flex items-center gap-1"
                    >
                        {{ t('common.viewAll') }} <Icon name="arrowRight" :size="14" class="rtl-flip" />
                    </RouterLink>
                </div>

                <div v-if="loading" class="space-y-3">
                    <div v-for="n in 4" :key="n" class="space-y-1.5">
                        <div class="skeleton h-3 w-32"></div>
                        <div class="skeleton h-6 w-full"></div>
                    </div>
                </div>

                <div v-else-if="categoryChart.length === 0" class="text-center py-8 text-sm text-gray-500">
                    <Icon name="tag" :size="32" class="mx-auto text-gray-300 mb-2" />
                    {{ t('dashboard.noCategoriesYet') }}
                </div>

                <div v-else class="space-y-3">
                    <div v-for="row in categoryChart" :key="row.id" class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-gray-700 flex items-center gap-1.5">
                                <Icon name="tag" :size="11" class="text-gray-400" />
                                {{ row.name }}
                            </span>
                            <span class="text-gray-500 tabular-nums">
                                <CountUp :value="row.products_count" /> · {{ t('dashboard.inStockUnits', { n: row.stock_total }) }}
                            </span>
                        </div>
                        <div class="relative h-7 bg-gray-100 rounded-lg overflow-hidden">
                            <div
                                :class="['h-full bg-gradient-to-r rounded-lg transition-all duration-700', row.color]"
                                :style="{ width: `${row.pct}%` }"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick actions -->
            <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-100 p-5">
                <h2 class="font-semibold text-gray-900 flex items-center gap-2 mb-4">
                    <Icon name="sparkles" :size="18" class="text-brand-500" />
                    {{ t('dashboard.quickActions') }}
                </h2>
                <div class="space-y-2">
                    <RouterLink
                        :to="{ name: 'admin-products' }"
                        class="flex items-center gap-3 p-3 rounded-xl hover:bg-gray-50 transition group ring-1 ring-gray-100"
                    >
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-500 to-blue-600 text-white flex items-center justify-center shadow-sm shrink-0">
                            <Icon name="plus" :size="20" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 text-sm">{{ t('dashboard.addProduct') }}</p>
                            <p class="text-xs text-gray-500">{{ t('dashboard.addProductDesc') }}</p>
                        </div>
                        <Icon name="chevronRight" :size="14" class="text-gray-300 group-hover:text-gray-500 transition rtl-flip" />
                    </RouterLink>
                    <RouterLink
                        :to="{ name: 'admin-categories' }"
                        class="flex items-center gap-3 p-3 rounded-xl hover:bg-gray-50 transition group ring-1 ring-gray-100"
                    >
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-purple-500 to-purple-600 text-white flex items-center justify-center shadow-sm shrink-0">
                            <Icon name="tag" :size="20" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 text-sm">{{ t('dashboard.newCategory') }}</p>
                            <p class="text-xs text-gray-500">{{ t('dashboard.newCategoryDesc') }}</p>
                        </div>
                        <Icon name="chevronRight" :size="14" class="text-gray-300 group-hover:text-gray-500 transition rtl-flip" />
                    </RouterLink>
                    <RouterLink
                        to="/"
                        target="_blank"
                        class="flex items-center gap-3 p-3 rounded-xl hover:bg-gray-50 transition group ring-1 ring-gray-100"
                    >
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-emerald-500 to-emerald-600 text-white flex items-center justify-center shadow-sm shrink-0">
                            <Icon name="storefront" :size="20" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 text-sm">{{ t('dashboard.viewStore') }}</p>
                            <p class="text-xs text-gray-500">{{ t('dashboard.viewStoreDesc') }}</p>
                        </div>
                        <Icon name="chevronRight" :size="14" class="text-gray-300 group-hover:text-gray-500 transition rtl-flip" />
                    </RouterLink>
                </div>
            </div>
        </div>

        <!-- Low stock list -->
        <div v-if="!loading && notif.items.length > 0" class="mt-6 bg-white rounded-2xl shadow-sm ring-1 ring-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="font-semibold text-gray-900 flex items-center gap-2">
                        <Icon name="alert" :size="18" class="text-amber-500" />
                        {{ t('dashboard.lowStockTitle') }}
                    </h2>
                    <p class="text-sm text-gray-500 mt-0.5">{{ t('dashboard.lowStockDesc', { n: notif.threshold }) }}</p>
                </div>
                <RouterLink
                    :to="{ name: 'admin-products' }"
                    class="text-sm text-brand-600 hover:text-brand-700 font-medium inline-flex items-center gap-1"
                >
                    {{ t('common.viewAll') }} <Icon name="arrowRight" :size="14" class="rtl-flip" />
                </RouterLink>
            </div>
            <div class="divide-y divide-gray-50">
                <div v-for="item in notif.items.slice(0,5)" :key="item.id" class="p-4 flex items-center gap-4 hover:bg-gray-50 transition">
                    <div class="w-12 h-12 bg-gray-100 rounded-lg overflow-hidden shrink-0 relative">
                        <img v-if="item.image_url || item.image" :src="item.image_url || item.image" class="w-full h-full object-cover" />
                        <Icon v-else name="image" :size="20" class="absolute inset-0 m-auto text-gray-300" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-gray-900 truncate">{{ item.name }}</p>
                        <p class="text-xs text-gray-500 flex items-center gap-1">
                            <Icon name="tag" :size="11" />
                            {{ item.category?.name }}
                        </p>
                    </div>
                    <span
                        :class="item.stock === 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'"
                        class="badge"
                    >
                        <Icon :name="item.stock === 0 ? 'xCircle' : 'alert'" :size="11" />
                        {{ item.stock === 0 ? t('common.outOfStock') : t('dashboard.leftCount', { n: item.stock }) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- All-good empty state -->
        <div
            v-if="!loading && stats?.low_stock === 0 && stats?.out_of_stock === 0"
            class="mt-6 bg-gradient-to-br from-emerald-50 to-teal-50 rounded-2xl ring-1 ring-emerald-100 p-8 text-center"
        >
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-white text-emerald-600 mb-3 shadow-md">
                <Icon name="checkCircle" :size="28" />
            </div>
            <h3 class="font-semibold text-gray-900">{{ t('dashboard.allHealthy') }}</h3>
            <p class="text-sm text-gray-500 mt-1">{{ t('dashboard.allHealthyDesc') }}</p>
        </div>
    </div>
</template>

<style scoped>
.slide-down-enter-active, .slide-down-leave-active { transition: all 0.3s ease; }
.slide-down-enter-from, .slide-down-leave-to { opacity: 0; transform: translateY(-6px); }
</style>
