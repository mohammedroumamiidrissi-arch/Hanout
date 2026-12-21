<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import api from '../api';
import ProductCard from './ProductCard.vue';
import OffersSection from './OffersSection.vue';
import Icon from './Icon.vue';
import { useT } from '../composables/useT';
import { useIntroStore } from '../stores/intro';

const { t } = useT();
const intro = useIntroStore();

const categories = ref([]);
const products = ref([]);
const activeCategory = ref(null);
const search = ref('');
const loading = ref(false);
const error = ref(null);

const tileStyles = [
    { gradient: 'from-orange-100 to-red-200', text: 'text-orange-700', icon: 'bag' },
    { gradient: 'from-rose-100 to-pink-200', text: 'text-rose-700', icon: 'sparkles' },
    { gradient: 'from-violet-100 to-fuchsia-200', text: 'text-violet-700', icon: 'box' },
    { gradient: 'from-amber-100 to-orange-200', text: 'text-amber-700', icon: 'tag' },
    { gradient: 'from-fuchsia-100 to-purple-200', text: 'text-fuchsia-700', icon: 'archive' },
    { gradient: 'from-pink-100 to-rose-200', text: 'text-pink-700', icon: 'storefront' },
];

const reduceMotion = typeof window !== 'undefined'
    && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

// Staggered "wow" cascade for product cards. transition-group drives the
// hooks; each card flies up + scales in, delayed by its position so the grid
// ripples into view instead of popping all at once.
function onCardBeforeEnter(el) {
    if (reduceMotion) return;
    el.style.opacity = '0';
    el.style.transform = 'translateY(30px) scale(0.9)';
}
function onCardEnter(el, done) {
    if (reduceMotion) { done(); return; }
    const index = Number(el.dataset.index) || 0;
    const delay = Math.min(index * 55, 700);
    const anim = el.animate(
        [
            { opacity: 0, transform: 'translateY(30px) scale(0.9)' },
            { opacity: 1, transform: 'translateY(-4px) scale(1.01)', offset: 0.7 },
            { opacity: 1, transform: 'translateY(0) scale(1)' },
        ],
        { duration: 560, delay, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'both' },
    );
    anim.onfinish = () => {
        el.style.opacity = '';
        el.style.transform = '';
        done();
    };
}
function onCardLeave(el, done) {
    if (reduceMotion) { done(); return; }
    const anim = el.animate(
        [
            { opacity: 1, transform: 'scale(1)' },
            { opacity: 0, transform: 'scale(0.88)' },
        ],
        { duration: 240, easing: 'ease', fill: 'both' },
    );
    anim.onfinish = done;
}

const activeCategoryName = computed(() => {
    if (!activeCategory.value) return t('shop.allProducts');
    return categories.value.find((c) => c.id === activeCategory.value)?.name || t('common.shop');
});

async function loadCategories() {
    try {
        const { data } = await api.get('/categories');
        categories.value = data;
    } catch (e) {
        error.value = e?.response?.data?.message || 'Failed to load categories.';
    }
}

async function loadProducts() {
    loading.value = true;
    error.value = null;
    try {
        const { data } = await api.get('/products', {
            params: {
                category_id: activeCategory.value || undefined,
                search: search.value || undefined,
                per_page: 48,
            },
        });
        products.value = data.data ?? data;
    } catch (e) {
        error.value = e?.response?.data?.message || 'Failed to load products.';
    } finally {
        loading.value = false;
    }
}

function selectCategory(id) {
    activeCategory.value = activeCategory.value === id ? null : id;
    setTimeout(() => {
        document.getElementById('product-list')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }, 50);
}

onMounted(async () => {
    await Promise.all([loadCategories(), loadProducts()]);
});

watch(activeCategory, loadProducts);

let searchTimer = null;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadProducts, 250);
});
</script>

<template>
    <section>
        <!-- Search bar -->
        <div class="mb-8 -mt-12 relative z-10">
            <div class="bg-white rounded-2xl shadow-xl ring-1 ring-black/5 p-4 flex flex-col sm:flex-row gap-3 items-stretch">
                <div class="relative flex-1">
                    <Icon name="search" :size="20" class="absolute top-1/2 -translate-y-1/2 icon-input-left text-gray-400 pointer-events-none" />
                    <input
                        v-model="search"
                        type="text"
                        :placeholder="t('shop.searchPlaceholder')"
                        class="w-full border-0 bg-gray-50 rounded-xl py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 transition text-base"
                        style="padding-inline-start: 3rem; padding-inline-end: 3rem;"
                    />
                    <button
                        v-if="search"
                        @click="search = ''"
                        class="absolute top-1/2 -translate-y-1/2 icon-input-right btn-icon !w-8 !h-8"
                        :title="t('common.clear')"
                    >
                        <Icon name="x" :size="16" />
                    </button>
                </div>
                <button
                    type="button"
                    class="hidden sm:inline-flex items-center justify-center gap-2 bg-gray-900 hover:bg-gray-800 text-white font-semibold px-5 py-3 rounded-xl transition"
                >
                    <Icon name="search" :size="18" />
                    {{ t('common.search') }}
                </button>
            </div>
        </div>

        <!-- Offers section -->
        <OffersSection />

        <!-- Category tiles -->
        <div v-if="categories.length > 0" class="mb-10">
            <div class="flex items-end justify-between mb-4">
                <div>
                    <h2 class="text-xl md:text-2xl font-bold text-gray-900 tracking-tight">{{ t('shop.byCategory') }}</h2>
                    <p class="text-gray-500 text-sm mt-0.5">{{ t('shop.byCategoryDesc') }}</p>
                </div>
                <button
                    v-if="activeCategory"
                    class="text-sm text-brand-600 hover:text-brand-700 font-medium inline-flex items-center gap-1"
                    @click="activeCategory = null"
                >
                    <Icon name="x" :size="14" />
                    {{ t('shop.clearFilter') }}
                </button>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                <button
                    v-for="(cat, idx) in categories"
                    :key="cat.id"
                    type="button"
                    @click="selectCategory(cat.id)"
                    class="group relative overflow-hidden rounded-2xl text-start transition-all"
                    :class="activeCategory === cat.id
                        ? 'ring-2 ring-brand-500 shadow-lg shadow-brand-500/20'
                        : 'ring-1 ring-gray-100 hover:shadow-md hover:-translate-y-0.5'"
                >
                    <div :class="['aspect-[4/5] bg-gradient-to-br', tileStyles[idx % tileStyles.length].gradient, 'p-3 flex flex-col justify-between']">
                        <div :class="[tileStyles[idx % tileStyles.length].text, 'opacity-50']">
                            <Icon :name="tileStyles[idx % tileStyles.length].icon" :size="32" />
                        </div>
                        <div>
                            <p :class="[tileStyles[idx % tileStyles.length].text, 'font-bold text-sm leading-tight']">{{ cat.name }}</p>
                            <p class="text-[11px] text-gray-700/80 mt-0.5">
                                {{ cat.active_products_count }} {{ cat.active_products_count === 1 ? t('shop.item') : t('shop.items') }}
                            </p>
                        </div>
                    </div>
                    <transition name="check">
                        <div
                            v-if="activeCategory === cat.id"
                            class="absolute top-2 end-2 w-6 h-6 rounded-full bg-brand-500 text-white flex items-center justify-center shadow-md"
                        >
                            <Icon name="check" :size="14" />
                        </div>
                    </transition>
                </button>
            </div>
        </div>

        <!-- Section header for products -->
        <div id="product-list" class="flex items-end justify-between mb-4 pt-2 scroll-mt-20">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-2">
                    <Icon name="box" :size="22" class="text-brand-500" />
                    {{ activeCategoryName }}
                </h2>
                <p v-if="!loading" class="text-gray-500 text-sm mt-0.5">{{ t('shop.itemsAvailable', { n: products.length }) }}</p>
            </div>
        </div>

        <!-- Error -->
        <div v-if="error" class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-lg mb-4 flex items-start gap-2">
            <Icon name="xCircle" :size="18" class="shrink-0 mt-0.5" />
            <span class="text-sm">{{ error }}</span>
        </div>

        <!-- Loading skeletons (also held while the entrance animation plays,
             so the product cascade fires the moment the curtain lifts) -->
        <div v-if="loading || intro.playing" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            <div v-for="n in 8" :key="n" class="card">
                <div class="skeleton aspect-square !rounded-none"></div>
                <div class="p-3 space-y-2">
                    <div class="skeleton h-4 w-3/4"></div>
                    <div class="skeleton h-5 w-1/3"></div>
                </div>
            </div>
        </div>

        <!-- Empty -->
        <div v-else-if="products.length === 0" class="card p-12 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 text-gray-400 mb-3">
                <Icon name="search" :size="32" />
            </div>
            <h3 class="font-semibold text-gray-900 text-lg">{{ t('shop.emptyTitle') }}</h3>
            <p class="text-sm text-gray-500 mt-1">{{ t('shop.emptyDesc') }}</p>
            <button
                v-if="search || activeCategory"
                class="btn-primary mt-4 text-sm"
                @click="search = ''; activeCategory = null"
            >
                <Icon name="refresh" :size="14" /> {{ t('shop.showAll') }}
            </button>
        </div>

        <!-- Grid -->
        <transition-group
            v-else
            tag="div"
            :css="false"
            appear
            class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4"
            @before-enter="onCardBeforeEnter"
            @enter="onCardEnter"
            @leave="onCardLeave"
        >
            <ProductCard
                v-for="(p, idx) in products"
                :key="p.id"
                :product="p"
                :data-index="idx"
            />
        </transition-group>
    </section>
</template>

<style scoped>
.check-enter-active { transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1); }
.check-enter-from { opacity: 0; transform: scale(0); }
</style>
