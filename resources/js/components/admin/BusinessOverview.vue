<script setup>
import { ref, onMounted, computed } from 'vue';
import api from '../../api';
import { useT } from '../../composables/useT';
import Icon from '../Icon.vue';
import CountUp from '../CountUp.vue';

const { t } = useT();
const data = ref(null);
const loading = ref(true);

async function load() {
    loading.value = true;
    try {
        const res = await api.get('/admin/business-stats');
        data.value = res.data;
    } finally {
        loading.value = false;
    }
}

defineExpose({ load });
onMounted(load);

const kpis = computed(() => {
    if (!data.value) return [];
    return [
        {
            label: t('business.ordersToday'),
            value: data.value.today.orders,
            icon: 'whatsapp',
            tint: 'from-emerald-500 to-emerald-600',
            glow: 'shadow-emerald-500/30',
            delta: data.value.today.orders_delta,
            deltaLabel: t('business.vsYesterday'),
        },
        {
            label: t('business.revenueToday'),
            value: Math.round(data.value.today.revenue),
            suffix: t('common.currency'),
            icon: 'tagPrice',
            tint: 'from-blue-500 to-blue-600',
            glow: 'shadow-blue-500/30',
            delta: data.value.today.revenue_delta,
            deltaLabel: t('business.vsYesterday'),
        },
        {
            label: t('business.revenueWeek'),
            value: Math.round(data.value.week.revenue),
            suffix: t('common.currency'),
            icon: 'trendUp',
            tint: 'from-purple-500 to-purple-600',
            glow: 'shadow-purple-500/30',
            delta: data.value.week.revenue_delta,
            deltaLabel: t('business.vsLastWeek'),
        },
        {
            label: t('business.avgOrder'),
            value: Math.round(data.value.all_time.avg_order_value),
            suffix: t('common.currency'),
            icon: 'bag',
            tint: 'from-amber-500 to-orange-600',
            glow: 'shadow-amber-500/30',
            sub: `${data.value.all_time.orders} ${t('business.ordersAllTime').toLowerCase()}`,
        },
    ];
});

const chart = computed(() => {
    if (!data.value?.chart_7d?.length) return { rows: [], maxOrders: 0 };
    const rows = data.value.chart_7d;
    const maxOrders = Math.max(...rows.map((r) => r.orders), 1);
    return { rows, maxOrders };
});

function formatRelative(iso) {
    if (!iso) return '';
    const ms = Date.now() - new Date(iso).getTime();
    const min = Math.floor(ms / 60000);
    if (min < 1) return t('business.justNow');
    if (min < 60) return t('business.minAgo', { n: min });
    const h = Math.floor(min / 60);
    if (h < 24) return t('business.hAgo', { n: h });
    const d = Math.floor(h / 24);
    return t('business.dAgo', { n: d });
}

function deltaColor(delta) {
    if (delta == null) return 'text-blue-600 bg-blue-50';
    if (delta > 0) return 'text-emerald-700 bg-emerald-50';
    if (delta < 0) return 'text-red-700 bg-red-50';
    return 'text-gray-600 bg-gray-50';
}

function deltaIcon(delta) {
    if (delta == null) return 'sparkles';
    if (delta > 0) return 'trendUp';
    if (delta < 0) return 'arrowRight'; // we'll style with rotation
    return 'minus';
}
</script>

<template>
    <section>
        <!-- Section header -->
        <div class="mb-4 flex items-end justify-between flex-wrap gap-3">
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight flex items-center gap-2">
                    <Icon name="trendUp" :size="18" class="text-brand-500" />
                    {{ t('business.sectionTitle') }}
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">{{ t('business.sectionDesc') }}</p>
            </div>
        </div>

        <!-- KPI cards -->
        <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div v-for="n in 4" :key="n" class="bg-white rounded-2xl p-5 ring-1 ring-gray-100">
                <div class="skeleton h-3 w-24 mb-3"></div>
                <div class="skeleton h-8 w-20 mb-2"></div>
                <div class="skeleton h-3 w-16"></div>
            </div>
        </div>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div
                v-for="card in kpis" :key="card.label"
                class="bg-white rounded-2xl p-5 shadow-sm ring-1 ring-gray-100 hover:shadow-lg hover:-translate-y-0.5 transition group"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="text-xs uppercase tracking-wider text-gray-500 font-semibold">{{ card.label }}</p>
                        <p class="text-3xl font-extrabold text-gray-900 mt-1 leading-none">
                            <CountUp :value="card.value" />
                            <span v-if="card.suffix" class="text-base font-semibold text-gray-500 ms-1">{{ card.suffix }}</span>
                        </p>
                    </div>
                    <div :class="['w-12 h-12 rounded-xl flex items-center justify-center text-white shrink-0 shadow-lg group-hover:scale-110 transition bg-gradient-to-br', card.tint, card.glow]">
                        <Icon :name="card.icon" :size="22" />
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span
                        v-if="card.delta !== undefined"
                        :class="['inline-flex items-center gap-1 text-xs font-bold px-2 py-0.5 rounded-full', deltaColor(card.delta)]"
                    >
                        <Icon
                            :name="deltaIcon(card.delta)"
                            :size="11"
                            :class="card.delta != null && card.delta < 0 ? 'rotate-90' : ''"
                        />
                        {{ card.delta == null ? t('business.new') : (card.delta >= 0 ? '+' : '') + card.delta + '%' }}
                    </span>
                    <span class="text-xs text-gray-500">
                        {{ card.delta !== undefined ? card.deltaLabel : card.sub }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Chart + Top products -->
        <div v-if="!loading" class="mt-4 grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- 7-day chart -->
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm ring-1 ring-gray-100 p-5">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                            <Icon name="dashboard" :size="16" class="text-brand-500" />
                            {{ t('business.chart7d') }}
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">{{ t('business.chart7dDesc') }}</p>
                    </div>
                </div>

                <div v-if="chart.rows.length === 0 || data.all_time.orders === 0" class="text-center py-8">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-gray-100 text-gray-400 mb-2">
                        <Icon name="bag" :size="24" />
                    </div>
                    <p class="text-sm font-medium text-gray-700">{{ t('business.noOrdersYet') }}</p>
                </div>

                <div v-else class="flex items-end justify-between gap-2 h-48">
                    <div
                        v-for="(row, i) in chart.rows"
                        :key="row.date"
                        class="flex-1 flex flex-col items-center gap-2 group"
                    >
                        <div class="w-full flex-1 flex items-end">
                            <div
                                class="w-full bg-gradient-to-t from-brand-500 to-emerald-400 rounded-t-lg relative transition-all duration-500 hover:from-brand-600 hover:to-emerald-500"
                                :style="{ height: `${(row.orders / chart.maxOrders) * 100}%`, minHeight: row.orders > 0 ? '6px' : '2px' }"
                            >
                                <div class="absolute -top-7 left-1/2 -translate-x-1/2 opacity-0 group-hover:opacity-100 transition pointer-events-none">
                                    <span class="bg-gray-900 text-white text-xs px-2 py-1 rounded shadow whitespace-nowrap">
                                        {{ row.orders }} · {{ row.revenue.toFixed(0) }} {{ t('common.currency') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <span class="text-[11px] font-medium text-gray-500 tabular-nums">
                            {{ row.day_label }}
                        </span>
                        <span class="text-[10px] text-gray-400 tabular-nums">{{ row.orders }}</span>
                    </div>
                </div>
            </div>

            <!-- Top products -->
            <div class="bg-white rounded-2xl shadow-sm ring-1 ring-gray-100 p-5">
                <h3 class="font-semibold text-gray-900 flex items-center gap-2 mb-1">
                    <Icon name="sparkles" :size="16" class="text-brand-500" />
                    {{ t('business.topProducts') }}
                </h3>
                <p class="text-xs text-gray-500 mb-4">{{ t('business.topProductsDesc') }}</p>

                <div v-if="data.top_products.length === 0" class="text-center py-8 text-sm text-gray-500">
                    <Icon name="box" :size="32" class="mx-auto text-gray-300 mb-2" />
                    {{ t('business.noOrdersYet') }}
                </div>

                <ol v-else class="space-y-2">
                    <li
                        v-for="(p, idx) in data.top_products"
                        :key="p.id"
                        class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 transition"
                    >
                        <div :class="[
                            'w-7 h-7 rounded-lg font-bold text-xs flex items-center justify-center shrink-0',
                            idx === 0 ? 'bg-yellow-100 text-yellow-700' :
                            idx === 1 ? 'bg-gray-100 text-gray-600' :
                            idx === 2 ? 'bg-orange-100 text-orange-700' :
                            'bg-gray-50 text-gray-500'
                        ]">{{ idx + 1 }}</div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900 truncate">{{ p.name }}</p>
                            <p class="text-xs text-gray-500">{{ p.quantity }} {{ t('business.sold') }}</p>
                        </div>
                        <span class="text-xs font-semibold text-brand-700 tabular-nums">{{ Math.round(p.revenue) }} {{ t('common.currency') }}</span>
                    </li>
                </ol>
            </div>
        </div>

        <!-- Recent orders -->
        <div v-if="!loading && data.recent_orders.length > 0" class="mt-4 bg-white rounded-2xl shadow-sm ring-1 ring-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100">
                <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                    <Icon name="bag" :size="16" class="text-brand-500" />
                    {{ t('business.recentOrders') }}
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">{{ t('business.recentOrdersDesc') }}</p>
            </div>
            <div class="divide-y divide-gray-50">
                <div
                    v-for="o in data.recent_orders"
                    :key="o.id"
                    class="p-4 flex items-center gap-4 hover:bg-gray-50 transition"
                >
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-emerald-100 to-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <Icon name="whatsapp" :size="18" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900">
                            {{ t('business.order') }} #{{ o.id }}
                        </p>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ o.items_count }} {{ o.items_count === 1 ? t('business.item') : t('business.items') }}
                            · {{ formatRelative(o.created_at) }}
                        </p>
                    </div>
                    <span class="text-sm font-bold text-gray-900 tabular-nums">{{ Number(o.total).toFixed(2) }} {{ t('common.currency') }}</span>
                </div>
            </div>
        </div>

        <!-- Empty state when no orders ever -->
        <div
            v-if="!loading && data && data.all_time.orders === 0"
            class="mt-4 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-2xl ring-1 ring-blue-100 p-8 text-center"
        >
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-white text-blue-600 mb-3 shadow-md">
                <Icon name="whatsapp" :size="28" />
            </div>
            <h3 class="font-semibold text-gray-900">{{ t('business.noOrdersYet') }}</h3>
            <p class="text-sm text-gray-500 mt-1 max-w-md mx-auto">{{ t('business.noOrdersDesc') }}</p>
        </div>
    </section>
</template>
