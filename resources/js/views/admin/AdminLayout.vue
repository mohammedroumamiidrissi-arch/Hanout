<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue';
import { RouterView, RouterLink, useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { useNotificationStore } from '../../stores/notifications';
import { useOrdersStore } from '../../stores/orders';
import NotificationBell from '../../components/admin/NotificationBell.vue';
import OrdersSidebar from '../../components/admin/OrdersSidebar.vue';
import LanguageSwitcher from '../../components/LanguageSwitcher.vue';
import Icon from '../../components/Icon.vue';
import { useT } from '../../composables/useT';

const auth = useAuthStore();
const notif = useNotificationStore();
const orders = useOrdersStore();
const router = useRouter();
const { t, i18n } = useT();
const sidebarOpen = ref(false);

const navItems = computed(() => [
    { name: 'dashboard', label: t('nav.dashboard'), icon: 'dashboard' },
    { name: 'admin-categories', label: t('nav.categories'), icon: 'tag' },
    { name: 'admin-products', label: t('nav.products'), icon: 'box' },
    { name: 'admin-offers', label: t('offers.title'), icon: 'sparkles' },
    { name: 'admin-settings', label: t('nav.settings'), icon: 'settings' },
]);

async function logout() {
    await auth.logout();
    router.push({ name: 'login' });
}

onMounted(() => {
    notif.startPolling(60_000);
    orders.startPolling(30_000);
});
onBeforeUnmount(() => {
    notif.stopPolling();
    orders.stopPolling();
});
</script>

<template>
    <div class="min-h-screen bg-gray-50 flex">
        <!-- Sidebar -->
        <aside
            class="bg-gradient-to-b from-gray-900 to-gray-950 text-gray-100 w-64 fixed inset-y-0 z-40 transform transition-transform md:translate-x-0 md:static md:flex flex-col"
            :class="[
                i18n.isRtl ? 'right-0' : 'left-0',
                sidebarOpen ? 'translate-x-0' : (i18n.isRtl ? 'translate-x-full' : '-translate-x-full')
            ]"
        >
            <div class="px-5 py-5 border-b border-white/10 flex items-center gap-3">
                <div class="w-10 h-10 bg-brand-500 rounded-xl flex items-center justify-center shadow-lg shadow-brand-500/30 shrink-0">
                    <Icon name="storefront" :size="20" class="text-white" />
                </div>
                <div class="min-w-0">
                    <p class="font-bold tracking-tight">Hanout</p>
                    <p class="text-[11px] text-gray-400 uppercase tracking-wider">{{ t('common.admin') }}</p>
                </div>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1">
                <RouterLink
                    v-for="item in navItems"
                    :key="item.name"
                    :to="{ name: item.name }"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition hover:bg-white/5"
                    active-class="bg-brand-500 text-white shadow-md shadow-brand-500/20 hover:bg-brand-600"
                    @click="sidebarOpen = false"
                >
                    <Icon :name="item.icon" :size="20" class="shrink-0" />
                    <span>{{ item.label }}</span>
                </RouterLink>
            </nav>

            <div class="px-3 py-3 border-t border-white/10 space-y-1">
                <RouterLink
                    to="/"
                    class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-white/5 transition"
                >
                    <Icon name="storefront" :size="18" />
                    {{ t('nav.viewStore') }}
                </RouterLink>
                <button
                    @click="logout"
                    class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-red-500/10 hover:text-red-300 transition"
                >
                    <Icon name="logout" :size="18" class="rtl-flip" />
                    {{ t('nav.signOut') }}
                </button>
            </div>
        </aside>

        <!-- Mobile overlay -->
        <transition name="fade">
            <div
                v-if="sidebarOpen"
                class="fixed inset-0 bg-black/50 z-30 md:hidden"
                @click="sidebarOpen = false"
            ></div>
        </transition>

        <!-- Main column -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white/80 backdrop-blur border-b border-gray-200 sticky top-0 z-20">
                <div class="px-4 md:px-6 py-3 flex items-center justify-between gap-3">
                    <button
                        class="md:hidden btn-icon"
                        @click="sidebarOpen = true"
                        :aria-label="t('common.shop')"
                    >
                        <Icon name="menu" :size="20" />
                    </button>

                    <div class="flex-1"></div>

                    <div class="flex items-center gap-2">
                        <LanguageSwitcher variant="light" />

                        <!-- Incoming orders -->
                        <button
                            type="button"
                            class="btn-icon relative"
                            :class="{ 'text-brand-600': orders.count > 0 }"
                            :title="t('orders.incoming')"
                            :aria-label="t('orders.incoming')"
                            @click="orders.open()"
                        >
                            <Icon name="bag" :size="20" />
                            <transition name="pop">
                                <span
                                    v-if="orders.count > 0"
                                    class="absolute -top-0.5 -end-0.5 inline-flex items-center justify-center text-[10px] font-bold bg-brand-500 text-white rounded-full min-w-[18px] h-[18px] px-1 ring-2 ring-white"
                                >{{ orders.count > 99 ? '99+' : orders.count }}</span>
                            </transition>
                            <span
                                v-if="orders.count > 0"
                                class="absolute top-1.5 end-1.5 inline-flex w-2.5 h-2.5"
                            >
                                <span class="absolute inline-flex w-full h-full rounded-full bg-brand-400/50 animate-ping"></span>
                            </span>
                        </button>

                        <NotificationBell />
                        <div class="hidden sm:flex items-center gap-2.5 ps-2 pe-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200/70 transition">
                            <div class="w-7 h-7 bg-gradient-to-br from-brand-500 to-emerald-700 rounded-full text-white flex items-center justify-center text-xs font-bold shadow-sm">
                                {{ auth.user?.name?.[0]?.toUpperCase() || 'A' }}
                            </div>
                            <div class="leading-tight">
                                <p class="text-sm font-medium text-gray-900">{{ auth.user?.name }}</p>
                                <p class="text-[10px] text-gray-500 truncate max-w-[140px]">{{ auth.user?.email }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 overflow-x-hidden">
                <RouterView v-slot="{ Component }">
                    <transition name="page" mode="out-in">
                        <component :is="Component" />
                    </transition>
                </RouterView>
            </main>
        </div>

        <!-- Incoming orders slide-in panel -->
        <OrdersSidebar />
    </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

.page-enter-active, .page-leave-active { transition: all 0.2s ease; }
.page-enter-from { opacity: 0; transform: translateY(6px); }
.page-leave-to { opacity: 0; transform: translateY(-4px); }

.pop-enter-active { transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1); }
.pop-enter-from { transform: scale(0); opacity: 0; }
</style>
