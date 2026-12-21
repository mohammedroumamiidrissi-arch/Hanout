<script setup>
import { computed } from 'vue';
import { useOrdersStore } from '../../stores/orders';
import { useNotificationStore } from '../../stores/notifications';
import { useToastStore } from '../../stores/toast';
import { useT } from '../../composables/useT';
import Icon from '../Icon.vue';

const orders = useOrdersStore();
const notif = useNotificationStore();
const toast = useToastStore();
const { t, i18n } = useT();

const subtitle = computed(() => {
    if (orders.count === 0) return t('orders.allCaughtUp');
    return orders.count === 1 ? t('orders.waitingOne') : t('orders.waitingMany', { n: orders.count });
});

function timeAgo(ts) {
    const diff = (Date.now() - new Date(ts).getTime()) / 1000;
    if (diff < 60) return t('orders.justNow');
    if (diff < 3600) return t('orders.minAgo', { n: Math.floor(diff / 60) });
    if (diff < 86400) return t('orders.hAgo', { n: Math.floor(diff / 3600) });
    return t('orders.dAgo', { n: Math.floor(diff / 86400) });
}

const cur = computed(() => t('common.currency'));

async function onConfirm(order) {
    const ok = await orders.confirm(order.id);
    if (ok) {
        toast.success(t('orders.confirmedToast', { id: order.id }));
        notif.fetch(); // stock changed → refresh low-stock alerts
    } else {
        toast.error(t('orders.failedToast'));
    }
}

async function onCancel(order) {
    const ok = await orders.cancel(order.id);
    if (ok) toast.info(t('orders.cancelledToast', { id: order.id }));
    else toast.error(t('orders.failedToast'));
}
</script>

<template>
    <teleport to="body">
        <!-- Backdrop -->
        <transition name="fade">
            <div
                v-if="orders.isOpen"
                class="fixed inset-0 bg-black/40 backdrop-blur-sm z-[60]"
                @click="orders.close()"
            ></div>
        </transition>

        <!-- Panel -->
        <transition :name="i18n.isRtl ? 'panel-rtl' : 'panel'">
            <aside
                v-if="orders.isOpen"
                class="fixed inset-y-0 z-[61] w-full max-w-md bg-gray-50 shadow-2xl flex flex-col"
                :class="i18n.isRtl ? 'left-0' : 'right-0'"
                role="dialog"
                aria-modal="true"
            >
                <!-- Header -->
                <div class="relative overflow-hidden bg-gradient-to-br from-emerald-700 via-brand-600 to-emerald-700 text-white px-5 py-4">
                    <div class="absolute -top-10 -end-8 w-40 h-40 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
                    <div class="relative flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-white/15 ring-1 ring-white/25 flex items-center justify-center backdrop-blur">
                                <Icon name="bag" :size="22" />
                            </div>
                            <div>
                                <h2 class="text-lg font-bold leading-tight">{{ t('orders.incoming') }}</h2>
                                <p class="text-xs text-white/80 mt-0.5">{{ subtitle }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button
                                class="w-9 h-9 rounded-lg hover:bg-white/15 flex items-center justify-center transition"
                                :class="{ 'animate-spin': orders.loading }"
                                :title="t('common.refresh')"
                                @click="orders.fetch()"
                            >
                                <Icon name="refresh" :size="18" />
                            </button>
                            <button
                                class="w-9 h-9 rounded-lg hover:bg-white/15 flex items-center justify-center transition"
                                :title="t('common.close')"
                                @click="orders.close()"
                            >
                                <Icon name="x" :size="20" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Body -->
                <div class="flex-1 overflow-y-auto p-4 space-y-3">
                    <!-- Empty -->
                    <div
                        v-if="!orders.loading && orders.items.length === 0"
                        class="h-full flex flex-col items-center justify-center text-center py-16"
                    >
                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-emerald-50 text-emerald-600 mb-4">
                            <Icon name="checkCircle" :size="34" />
                        </div>
                        <h3 class="font-semibold text-gray-900">{{ t('orders.emptyTitle') }}</h3>
                        <p class="text-sm text-gray-500 mt-1 max-w-[16rem]">{{ t('orders.emptyDesc') }}</p>
                    </div>

                    <!-- Order cards -->
                    <transition-group name="order" tag="div" class="space-y-3">
                        <article
                            v-for="o in orders.items"
                            :key="o.id"
                            class="bg-white rounded-2xl ring-1 ring-gray-100 shadow-sm overflow-hidden"
                        >
                            <!-- Card head -->
                            <div class="flex items-center justify-between gap-2 px-4 pt-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1 bg-brand-50 text-brand-700 font-bold text-sm px-2.5 py-1 rounded-lg">
                                        <Icon name="bag" :size="14" />
                                        {{ t('orders.orderNo', { id: o.id }) }}
                                    </span>
                                    <span class="text-xs text-gray-400">{{ timeAgo(o.created_at) }}</span>
                                </div>
                                <span class="text-xs text-gray-500">
                                    {{ o.items_count }} {{ o.items_count === 1 ? t('orders.item') : t('orders.items') }}
                                </span>
                            </div>

                            <!-- Line items -->
                            <ul class="px-4 py-3 space-y-2">
                                <li v-for="(line, idx) in o.items" :key="idx" class="text-sm">
                                    <div class="flex items-start justify-between gap-3">
                                        <span class="text-gray-800 flex items-start gap-1.5 min-w-0">
                                            <span class="font-semibold text-brand-600 shrink-0">{{ line.quantity }}×</span>
                                            <span class="min-w-0">
                                                {{ line.name }}
                                                <span
                                                    v-if="line.type === 'offer'"
                                                    class="inline-flex items-center gap-0.5 align-middle bg-amber-100 text-amber-700 text-[10px] font-bold uppercase px-1.5 py-0.5 rounded ms-1"
                                                >
                                                    <Icon name="sparkles" :size="9" /> {{ t('offers.title') }}
                                                </span>
                                            </span>
                                        </span>
                                        <span class="text-gray-500 tabular-nums shrink-0">{{ Number(line.line_total).toFixed(2) }}</span>
                                    </div>
                                    <!-- Bundle contents -->
                                    <ul v-if="line.bundle_items?.length" class="mt-1 ms-6 space-y-0.5">
                                        <li
                                            v-for="(b, bi) in line.bundle_items"
                                            :key="bi"
                                            class="text-[11px] text-gray-400 flex items-center gap-1"
                                        >
                                            <span class="w-1 h-1 rounded-full bg-gray-300"></span>
                                            {{ b.quantity }}× {{ b.name }}
                                        </li>
                                    </ul>
                                </li>
                            </ul>

                            <!-- Total + actions -->
                            <div class="px-4 pb-4">
                                <div class="flex items-center justify-between mb-3 pt-2 border-t border-dashed border-gray-100">
                                    <span class="text-xs text-gray-500 uppercase tracking-wide">{{ t('orders.total') }}</span>
                                    <span class="text-lg font-extrabold text-gray-900 tabular-nums">
                                        {{ Number(o.total).toFixed(2) }} <span class="text-xs font-medium text-gray-500">{{ cur }}</span>
                                    </span>
                                </div>
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        class="flex-1 inline-flex items-center justify-center gap-1.5 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-semibold text-sm rounded-xl py-2.5 transition shadow-sm shadow-brand-500/30 disabled:opacity-60"
                                        :disabled="orders.busyId === o.id"
                                        @click="onConfirm(o)"
                                    >
                                        <Icon :name="orders.busyId === o.id ? 'refresh' : 'check'" :size="16" :class="{ 'animate-spin': orders.busyId === o.id }" />
                                        {{ orders.busyId === o.id ? t('orders.confirming') : t('orders.confirm') }}
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex items-center justify-center gap-1.5 bg-gray-100 hover:bg-red-50 hover:text-red-600 text-gray-600 font-medium text-sm rounded-xl px-4 py-2.5 transition disabled:opacity-60"
                                        :disabled="orders.busyId === o.id"
                                        @click="onCancel(o)"
                                    >
                                        <Icon name="x" :size="16" />
                                        <span class="hidden sm:inline">{{ t('orders.cancel') }}</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    </transition-group>
                </div>
            </aside>
        </transition>
    </teleport>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.25s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

.panel-enter-active, .panel-leave-active { transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1); }
.panel-enter-from, .panel-leave-to { transform: translateX(100%); }

.panel-rtl-enter-active, .panel-rtl-leave-active { transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1); }
.panel-rtl-enter-from, .panel-rtl-leave-to { transform: translateX(-100%); }

/* Card list — stagger-ish enter, swipe-out on confirm/cancel */
.order-enter-active { transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1); }
.order-leave-active { transition: all 0.35s ease; position: absolute; width: calc(100% - 2rem); }
.order-enter-from { opacity: 0; transform: translateY(14px) scale(0.97); }
.order-leave-to { opacity: 0; transform: translateX(40px) scale(0.95); }
.order-move { transition: transform 0.35s ease; }
[dir="rtl"] .order-leave-to { transform: translateX(-40px) scale(0.95); }
</style>
