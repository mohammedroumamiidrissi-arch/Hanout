<script setup>
import { useCartStore } from '../stores/cart';
import { checkoutViaWhatsApp } from '../services/whatsapp';
import { useT } from '../composables/useT';
import api from '../api';
import Icon from './Icon.vue';

const cart = useCartStore();
const { t, i18n } = useT();

async function checkout() {
    if (cart.isEmpty) return;

    // Fire-and-forget: log the order intent so admin gets stats.
    // Send both product lines and offer lines distinctly so backend can recompute totals.
    const products = cart.items
        .filter((i) => i.type !== 'offer')
        .map((i) => ({ id: i.id, quantity: i.quantity }));
    const offers = cart.items
        .filter((i) => i.type === 'offer')
        .map((i) => ({ id: i.offerId, quantity: i.quantity }));

    api.post('/checkout', { items: products, offers }).catch(() => {});

    checkoutViaWhatsApp(cart.items, cart.total, {
        greeting: t('whatsapp.greeting'),
        totalLabel: t('whatsapp.total'),
        currency: t('common.currency'),
        packLabel: t('offers.title').toUpperCase(),
        includes: t('upload.preview') === 'Preview' ? 'includes' : (t('common.shop').toLowerCase() === 'متجر' ? 'يشمل' : 'inclut'),
    });
}
</script>

<template>
    <transition name="fade">
        <div
            v-if="cart.isOpen"
            class="fixed inset-0 bg-black/40 backdrop-blur-sm z-40"
            @click="cart.close()"
        ></div>
    </transition>

    <transition :name="i18n.isRtl ? 'slide-rtl' : 'slide'">
        <aside
            v-if="cart.isOpen"
            :class="[
                'fixed top-0 h-full w-full max-w-md bg-white z-50 shadow-2xl flex flex-col',
                i18n.isRtl ? 'left-0' : 'right-0'
            ]"
        >
            <header class="flex items-center justify-between p-4 border-b border-gray-100">
                <h2 class="font-semibold text-lg flex items-center gap-2">
                    <Icon name="bag" :size="20" class="text-brand-600" />
                    {{ t('cart.title') }}
                    <span v-if="cart.count > 0" class="text-sm font-normal text-gray-500">({{ cart.count }})</span>
                </h2>
                <button
                    type="button"
                    class="btn-icon"
                    @click="cart.close()"
                    :aria-label="t('common.close')"
                >
                    <Icon name="x" :size="20" />
                </button>
            </header>

            <div class="flex-1 overflow-y-auto p-4 space-y-3">
                <div v-if="cart.isEmpty" class="text-center py-16">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 text-gray-400 mb-3">
                        <Icon name="bag" :size="32" />
                    </div>
                    <p class="font-semibold text-gray-900">{{ t('cart.empty') }}</p>
                    <p class="text-sm text-gray-500 mt-1">{{ t('cart.emptyDesc') }}</p>
                </div>

                <transition-group name="cart-item">
                    <div
                        v-for="item in cart.items"
                        :key="item.id"
                        :class="[
                            'flex gap-3 border-b border-gray-100 pb-3 last:border-0',
                            item.type === 'offer' ? 'items-start bg-gradient-to-r from-amber-50/50 to-rose-50/50 -mx-2 px-2 py-2 rounded-lg ring-1 ring-amber-100' : 'items-center'
                        ]"
                    >
                        <div :class="[
                            'rounded-lg overflow-hidden shrink-0 relative',
                            item.type === 'offer' ? 'w-16 h-16 bg-gradient-to-br from-amber-100 to-rose-100' : 'w-16 h-16 bg-gray-100'
                        ]">
                            <img
                                v-if="item.image"
                                :src="item.image"
                                :alt="item.name"
                                class="w-full h-full object-cover"
                            />
                            <Icon
                                v-else
                                :name="item.type === 'offer' ? 'sparkles' : 'image'"
                                :size="20"
                                :class="['absolute inset-0 m-auto', item.type === 'offer' ? 'text-rose-400' : 'text-gray-300']"
                            />
                            <span
                                v-if="item.type === 'offer'"
                                class="absolute -top-1 -start-1 inline-flex items-center gap-0.5 bg-gradient-to-r from-amber-500 to-rose-500 text-white text-[8px] font-extrabold px-1.5 py-0.5 rounded shadow uppercase tracking-wider"
                            >
                                <Icon name="sparkles" :size="8" />
                                PACK
                            </span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-sm truncate flex items-center gap-1">
                                <Icon v-if="item.type === 'offer'" name="sparkles" :size="12" class="text-amber-500 shrink-0" />
                                {{ item.name }}
                            </p>

                            <!-- Price block -->
                            <div class="flex items-baseline gap-1.5 mt-0.5">
                                <span class="text-xs font-bold text-gray-900 tabular-nums">
                                    {{ Number(item.price).toFixed(2) }} {{ t('common.currency') }}
                                </span>
                                <span
                                    v-if="item.type === 'offer' && item.original_price && Number(item.original_price) > Number(item.price)"
                                    class="text-[10px] text-gray-400 line-through tabular-nums"
                                >
                                    {{ Number(item.original_price).toFixed(2) }}
                                </span>
                            </div>

                            <!-- Offer bundle items list -->
                            <ul
                                v-if="item.type === 'offer' && item.bundle_items?.length"
                                class="mt-1.5 space-y-0.5 text-[11px] text-gray-600"
                            >
                                <li
                                    v-for="b in item.bundle_items" :key="b.id"
                                    class="flex items-center gap-1"
                                >
                                    <span class="w-1 h-1 rounded-full bg-amber-500"></span>
                                    {{ b.quantity }}× {{ b.name }}
                                </li>
                            </ul>

                            <!-- Quantity controls -->
                            <div class="flex items-center gap-1 mt-2">
                                <button
                                    type="button"
                                    class="w-7 h-7 border border-gray-200 rounded-md text-gray-600 hover:bg-white transition flex items-center justify-center"
                                    @click="cart.decrement(item.id)"
                                    :title="t('cart.decrease')"
                                >
                                    <Icon name="minus" :size="12" />
                                </button>
                                <span class="text-sm w-8 text-center font-medium tabular-nums">{{ item.quantity }}</span>
                                <button
                                    type="button"
                                    class="w-7 h-7 border border-gray-200 rounded-md text-gray-600 hover:bg-white transition flex items-center justify-center disabled:opacity-30 disabled:cursor-not-allowed"
                                    :disabled="item.type === 'product' && item.stock && item.quantity >= item.stock"
                                    @click="cart.increment(item.id)"
                                    :title="t('cart.increase')"
                                >
                                    <Icon name="plus" :size="12" />
                                </button>

                                <span class="ms-auto text-xs font-semibold text-gray-700 tabular-nums">
                                    = {{ (Number(item.price) * item.quantity).toFixed(2) }} {{ t('common.currency') }}
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="btn-icon !w-8 !h-8 text-gray-400 hover:text-red-600 self-start"
                            @click="cart.remove(item.id)"
                            :title="t('cart.remove')"
                        >
                            <Icon name="trash" :size="16" />
                        </button>
                    </div>
                </transition-group>
            </div>

            <footer class="p-4 border-t border-gray-100 space-y-3 bg-gray-50/50">
                <div v-if="cart.savings > 0" class="flex justify-between text-sm">
                    <span class="text-emerald-700 font-medium flex items-center gap-1">
                        <Icon name="sparkles" :size="14" />
                        {{ t('offers.save') }}
                    </span>
                    <span class="text-emerald-700 font-bold tabular-nums">−{{ cart.savings.toFixed(2) }} {{ t('common.currency') }}</span>
                </div>
                <div class="flex justify-between font-semibold text-lg">
                    <span class="text-gray-700">{{ t('cart.total') }}</span>
                    <span class="text-brand-700 tabular-nums">{{ cart.total.toFixed(2) }} {{ t('common.currency') }}</span>
                </div>
                <button
                    type="button"
                    class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 bg-emerald-500 hover:bg-emerald-600 active:bg-emerald-700 text-white rounded-xl font-semibold transition shadow-md hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed"
                    :disabled="cart.isEmpty"
                    @click="checkout"
                >
                    <Icon name="whatsapp" :size="18" />
                    {{ t('cart.orderViaWa') }}
                </button>
                <button
                    v-if="!cart.isEmpty"
                    type="button"
                    class="btn-ghost w-full text-sm text-gray-500"
                    @click="cart.clear()"
                >
                    <Icon name="trash" :size="14" />
                    {{ t('cart.clearCart') }}
                </button>
            </footer>
        </aside>
    </transition>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

.slide-enter-active, .slide-leave-active { transition: transform 0.28s cubic-bezier(0.32, 0.72, 0, 1); }
.slide-enter-from, .slide-leave-to { transform: translateX(100%); }

.slide-rtl-enter-active, .slide-rtl-leave-active { transition: transform 0.28s cubic-bezier(0.32, 0.72, 0, 1); }
.slide-rtl-enter-from, .slide-rtl-leave-to { transform: translateX(-100%); }

.cart-item-enter-active, .cart-item-leave-active { transition: all 0.25s ease; }
.cart-item-enter-from { opacity: 0; transform: translateX(20px); }
.cart-item-leave-to { opacity: 0; transform: translateX(20px); }
</style>
