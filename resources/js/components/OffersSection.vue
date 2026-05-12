<script setup>
import { ref, onMounted, onBeforeUnmount, computed, nextTick } from 'vue';
import api from '../api';
import Icon from './Icon.vue';
import { useCartStore } from '../stores/cart';
import { useToastStore } from '../stores/toast';
import { useT } from '../composables/useT';

const { t, i18n } = useT();
const cart = useCartStore();
const toast = useToastStore();

const offers = ref([]);
const loading = ref(true);

const scrollerRef = ref(null);
const slideRefs = ref([]);
const activeIndex = ref(0);
const isPaused = ref(false);
const canScrollPrev = ref(false);
const canScrollNext = ref(false);

let advanceTimer = null;
let resumeTimer = null;
let io = null;

const AUTO_ADVANCE_MS = 4500;
const RESUME_AFTER_INTERACTION_MS = 6000;

async function load() {
    try {
        const { data } = await api.get('/offers');
        offers.value = data;
    } finally {
        loading.value = false;
        await nextTick();
        setupObserver();
        updateScrollButtons();
        startAutoAdvance();
    }
}

function discountPct(o) {
    if (!o.original_price || Number(o.original_price) <= Number(o.price)) return null;
    return Math.round((1 - Number(o.price) / Number(o.original_price)) * 100);
}

function addToCart(offer) {
    if (!offer.expanded_items || offer.expanded_items.length === 0) {
        toast.error('Offer is empty');
        return;
    }
    cart.addOffer(offer, 1);
    toast.success(t('offers.added'));
    cart.open();
}

const hasOffers = computed(() => offers.value.length > 0);

// ---- Carousel navigation ----

function scrollToIndex(idx) {
    if (!scrollerRef.value || !slideRefs.value[idx]) return;
    const slide = slideRefs.value[idx];
    const scroller = scrollerRef.value;
    // Compute offset of slide relative to scroller, accounting for RTL.
    const left = slide.offsetLeft - scroller.offsetLeft;
    scroller.scrollTo({ left, behavior: 'smooth' });
}

function next() {
    const n = offers.value.length;
    if (n === 0) return;
    scrollToIndex((activeIndex.value + 1) % n);
}

function prev() {
    const n = offers.value.length;
    if (n === 0) return;
    scrollToIndex((activeIndex.value - 1 + n) % n);
}

function updateScrollButtons() {
    const el = scrollerRef.value;
    if (!el) return;
    const max = el.scrollWidth - el.clientWidth - 2;
    canScrollPrev.value = el.scrollLeft > 2;
    canScrollNext.value = el.scrollLeft < max;
}

// ---- Auto-advance ----

function startAutoAdvance() {
    stopAutoAdvance();
    if (offers.value.length <= 1) return;
    advanceTimer = setInterval(() => {
        if (!isPaused.value) next();
    }, AUTO_ADVANCE_MS);
}

function stopAutoAdvance() {
    if (advanceTimer) {
        clearInterval(advanceTimer);
        advanceTimer = null;
    }
}

function pauseAuto() {
    isPaused.value = true;
    clearTimeout(resumeTimer);
}

function scheduleResume() {
    clearTimeout(resumeTimer);
    resumeTimer = setTimeout(() => {
        isPaused.value = false;
    }, RESUME_AFTER_INTERACTION_MS);
}

// ---- Active slide tracking ----

function setupObserver() {
    if (!scrollerRef.value || io) return;
    io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && entry.intersectionRatio > 0.5) {
                    const idx = Number(entry.target.getAttribute('data-idx'));
                    if (!Number.isNaN(idx)) activeIndex.value = idx;
                }
            });
        },
        {
            root: scrollerRef.value,
            threshold: [0.5, 0.75, 1],
        }
    );
    slideRefs.value.forEach((el) => el && io.observe(el));
}

function onScroll() {
    updateScrollButtons();
}

onMounted(load);
onBeforeUnmount(() => {
    stopAutoAdvance();
    clearTimeout(resumeTimer);
    if (io) io.disconnect();
});
</script>

<template>
    <section v-if="loading || hasOffers" class="mb-10">
        <div class="flex items-end justify-between mb-4">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gradient-to-br from-amber-400 to-rose-500 text-white shadow-md">
                        <Icon name="sparkles" :size="16" />
                    </span>
                    {{ t('offers.sectionTitle') }}
                </h2>
                <p class="text-gray-500 text-sm mt-0.5">{{ t('offers.sectionDesc') }}</p>
            </div>

            <!-- Desktop nav arrows -->
            <div v-if="!loading && offers.length > 1" class="hidden sm:flex items-center gap-1.5">
                <button
                    type="button"
                    class="btn-icon !w-9 !h-9 !rounded-full bg-white shadow ring-1 ring-gray-200 disabled:opacity-30 disabled:cursor-not-allowed transition"
                    :disabled="!canScrollPrev"
                    @click="prev(); pauseAuto(); scheduleResume();"
                    :aria-label="'Previous'"
                >
                    <Icon name="chevronLeft" :size="16" class="rtl-flip" />
                </button>
                <button
                    type="button"
                    class="btn-icon !w-9 !h-9 !rounded-full bg-white shadow ring-1 ring-gray-200 disabled:opacity-30 disabled:cursor-not-allowed transition"
                    :disabled="!canScrollNext"
                    @click="next(); pauseAuto(); scheduleResume();"
                    :aria-label="'Next'"
                >
                    <Icon name="chevronRight" :size="16" class="rtl-flip" />
                </button>
            </div>
        </div>

        <!-- Skeleton -->
        <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div v-for="n in 3" :key="n" class="card overflow-hidden">
                <div class="skeleton aspect-[16/10] !rounded-none"></div>
                <div class="p-4 space-y-2">
                    <div class="skeleton h-4 w-3/4"></div>
                    <div class="skeleton h-6 w-1/3"></div>
                </div>
            </div>
        </div>

        <!-- Carousel -->
        <div v-else class="relative">
            <div
                ref="scrollerRef"
                class="flex gap-4 overflow-x-auto snap-x snap-mandatory scroll-smooth scrollbar-hide pb-2 carousel-fade-mask"
                @mouseenter="pauseAuto"
                @mouseleave="isPaused = false"
                @touchstart.passive="pauseAuto"
                @touchend.passive="scheduleResume"
                @scroll.passive="onScroll"
            >
                <article
                    v-for="(offer, idx) in offers"
                    :key="offer.id"
                    :ref="el => (slideRefs[idx] = el)"
                    :data-idx="idx"
                    class="snap-start shrink-0 w-[88%] sm:w-[calc(50%-0.5rem)] lg:w-[calc(33.333%-0.667rem)]"
                >
                    <div class="group relative bg-white rounded-2xl ring-1 ring-gray-100 overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all flex flex-col h-full">
                        <!-- Image -->
                        <div class="relative aspect-[16/10] bg-gradient-to-br from-amber-100 to-rose-100 overflow-hidden">
                            <img
                                v-if="offer.image_url"
                                :src="offer.image_url"
                                :alt="offer.title"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                loading="lazy"
                            />
                            <div v-else class="absolute inset-0 flex items-center justify-center">
                                <Icon name="sparkles" :size="56" class="text-rose-300" />
                            </div>

                            <span
                                v-if="discountPct(offer)"
                                class="absolute top-3 start-3 bg-red-500 text-white font-extrabold text-base px-3 py-1.5 rounded-xl shadow-lg shadow-red-500/30"
                            >
                                {{ t('offers.discount', { n: discountPct(offer) }) }}
                            </span>

                            <span class="absolute top-3 end-3 bg-white/95 backdrop-blur text-amber-700 font-bold text-[10px] uppercase tracking-wider px-2 py-1 rounded-md shadow flex items-center gap-1">
                                <Icon name="sparkles" :size="11" />
                                {{ t('offers.title') }}
                            </span>
                        </div>

                        <!-- Body -->
                        <div class="p-4 flex flex-col flex-1">
                            <h3 class="font-bold text-base text-gray-900 line-clamp-2 leading-tight">{{ offer.title }}</h3>
                            <p v-if="offer.description" class="text-sm text-gray-500 mt-1 line-clamp-2">{{ offer.description }}</p>

                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <span
                                    v-for="line in (offer.expanded_items || []).slice(0, 4)"
                                    :key="line.id"
                                    class="inline-flex items-center gap-1 bg-gray-100 text-gray-700 text-[11px] font-medium px-2 py-0.5 rounded"
                                >
                                    <Icon name="box" :size="10" />
                                    {{ line.quantity }}× {{ line.name }}
                                </span>
                                <span
                                    v-if="(offer.expanded_items || []).length > 4"
                                    class="text-[11px] text-gray-500 italic"
                                >+{{ offer.expanded_items.length - 4 }}</span>
                            </div>

                            <div class="mt-3 flex items-baseline gap-2">
                                <span class="text-2xl font-extrabold text-brand-700 tabular-nums">{{ Number(offer.price).toFixed(2) }}</span>
                                <span class="text-sm font-medium text-gray-500">{{ t('common.currency') }}</span>
                                <span
                                    v-if="offer.original_price && Number(offer.original_price) > Number(offer.price)"
                                    class="text-sm text-gray-400 line-through tabular-nums"
                                >
                                    {{ Number(offer.original_price).toFixed(2) }}
                                </span>
                                <span
                                    v-if="discountPct(offer)"
                                    class="ms-auto text-xs font-bold text-emerald-700"
                                >
                                    {{ t('offers.save') }} {{ (Number(offer.original_price) - Number(offer.price)).toFixed(0) }} {{ t('common.currency') }}
                                </span>
                            </div>

                            <button
                                type="button"
                                class="mt-auto pt-4 w-full inline-flex items-center justify-center gap-2 bg-gradient-to-r from-amber-500 to-rose-500 hover:from-amber-600 hover:to-rose-600 text-white font-semibold rounded-xl py-2.5 transition shadow-md hover:shadow-lg"
                                @click="addToCart(offer); pauseAuto(); scheduleResume();"
                            >
                                <Icon name="bag" :size="16" />
                                {{ t('offers.addToCart') }}
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <!-- Indicator dots (only when more than 1 offer) -->
            <div
                v-if="offers.length > 1"
                class="flex items-center justify-center gap-1.5 mt-4"
                role="tablist"
                aria-label="Offers navigation"
            >
                <button
                    v-for="(offer, idx) in offers"
                    :key="offer.id"
                    type="button"
                    @click="scrollToIndex(idx); pauseAuto(); scheduleResume();"
                    :class="[
                        'h-1.5 rounded-full transition-all duration-300',
                        idx === activeIndex
                            ? 'w-8 bg-gradient-to-r from-amber-500 to-rose-500'
                            : 'w-1.5 bg-gray-300 hover:bg-gray-400',
                    ]"
                    :aria-label="`Offer ${idx + 1}`"
                ></button>
            </div>

            <!-- Auto-advance pulse (subtle visual that something is happening) -->
            <div
                v-if="offers.length > 1 && !isPaused"
                class="absolute bottom-7 inset-x-0 flex justify-center pointer-events-none"
            >
                <span class="w-1 h-1 rounded-full bg-amber-400 animate-pulse"></span>
            </div>
        </div>
    </section>
</template>
