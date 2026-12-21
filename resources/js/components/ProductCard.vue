<script setup>
import { computed, ref } from 'vue';
import { useCartStore } from '../stores/cart';
import { useToastStore } from '../stores/toast';
import { useT } from '../composables/useT';
import Icon from './Icon.vue';

const props = defineProps({
    product: { type: Object, required: true },
});

const cart = useCartStore();
const toast = useToastStore();
const { t } = useT();
const justAdded = ref(false);

const outOfStock = computed(() => Number(props.product.stock) <= 0);
const lowStock = computed(() => !outOfStock.value && Number(props.product.stock) <= 5);

const inCart = computed(() => cart.items.find((i) => i.id === props.product.id));
const inCartQty = computed(() => inCart.value?.quantity || 0);

function addToCart() {
    if (outOfStock.value) return;
    cart.add(props.product, 1);
    toast.success(t('cart.added', { name: props.product.name }));
    justAdded.value = true;
    setTimeout(() => { justAdded.value = false; }, 800);
}
</script>

<template>
    <article
        class="group relative bg-white rounded-2xl ring-1 ring-gray-100 overflow-hidden transition-all hover:shadow-xl hover:shadow-brand-500/20 hover:-translate-y-1.5 hover:ring-brand-200 flex flex-col"
    >
        <!-- Image -->
        <div class="relative aspect-square bg-gradient-to-br from-gray-50 to-gray-100 overflow-hidden">
            <img
                v-if="product.image_url || product.image"
                :src="product.image_url || product.image"
                :alt="product.name"
                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                loading="lazy"
            />
            <Icon
                v-else
                name="image"
                :size="48"
                class="absolute inset-0 m-auto text-gray-300"
            />

            <!-- Badges -->
            <div class="absolute top-2 start-2 flex flex-col gap-1.5">
                <span
                    v-if="outOfStock"
                    class="inline-flex items-center gap-1 bg-red-500 text-white text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-md shadow-sm"
                >
                    <Icon name="xCircle" :size="11" />
                    {{ t('product.soldOut') }}
                </span>
                <span
                    v-else-if="lowStock"
                    class="inline-flex items-center gap-1 bg-amber-500 text-white text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-md shadow-sm"
                >
                    <Icon name="alert" :size="11" />
                    {{ t('product.last', { n: product.stock }) }}
                </span>
            </div>

            <!-- In-cart badge -->
            <transition name="bounce">
                <div
                    v-if="inCartQty > 0"
                    class="absolute top-2 end-2 inline-flex items-center gap-1 bg-brand-500 text-white text-[11px] font-bold px-2 py-1 rounded-full shadow-md"
                >
                    <Icon name="check" :size="11" />
                    {{ t('product.inCart', { n: inCartQty }) }}
                </div>
            </transition>

            <!-- Hover overlay -->
            <div class="absolute inset-0 bg-gradient-to-t from-black/30 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition pointer-events-none"></div>
        </div>

        <!-- Body -->
        <div class="p-3.5 flex flex-col flex-1">
            <h3 class="font-semibold text-sm text-gray-900 line-clamp-2 leading-snug min-h-[2.5em]">
                {{ product.name }}
            </h3>

            <div class="mt-2 flex items-baseline gap-1">
                <span class="text-lg font-extrabold text-gray-900 tabular-nums">{{ Number(product.price).toFixed(2) }}</span>
                <span class="text-xs font-medium text-gray-500">{{ t('common.currency') }}</span>
            </div>

            <button
                type="button"
                class="mt-3 w-full inline-flex items-center justify-center gap-1.5 font-semibold text-sm rounded-xl py-2 transition-all relative overflow-hidden"
                :class="outOfStock
                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                    : justAdded
                        ? 'bg-emerald-500 text-white scale-105'
                        : 'bg-gray-900 hover:bg-gradient-to-r from-brand-500 to-flame-500 text-white shadow-sm hover:shadow-md hover:shadow-brand-500/30'"
                :disabled="outOfStock"
                @click="addToCart"
            >
                <transition name="swap" mode="out-in">
                    <span v-if="justAdded" key="added" class="inline-flex items-center gap-1">
                        <Icon name="check" :size="16" /> {{ t('product.added') }}
                    </span>
                    <span v-else-if="outOfStock" key="oos" class="inline-flex items-center gap-1">
                        {{ t('product.unavailable') }}
                    </span>
                    <span v-else key="add" class="inline-flex items-center gap-1">
                        <Icon name="plus" :size="16" /> {{ t('product.addToCart') }}
                    </span>
                </transition>
            </button>
        </div>
    </article>
</template>

<style scoped>
.swap-enter-active, .swap-leave-active { transition: all 0.18s ease; }
.swap-enter-from, .swap-leave-to { opacity: 0; transform: translateY(4px); }

.bounce-enter-active { animation: bounce 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
@keyframes bounce {
    0% { opacity: 0; transform: scale(0.5); }
    100% { opacity: 1; transform: scale(1); }
}
</style>
