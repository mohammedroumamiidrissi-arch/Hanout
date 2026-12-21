<script setup>
import { onMounted, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { useCartStore } from '../stores/cart';
import { useSettingsStore } from '../stores/settings';
import StorefrontGrid from '../components/StorefrontGrid.vue';
import CartSidebar from '../components/CartSidebar.vue';
import StoreIntro from '../components/StoreIntro.vue';
import LanguageSwitcher from '../components/LanguageSwitcher.vue';
import Icon from '../components/Icon.vue';
import { useT } from '../composables/useT';
import { setMeta } from '../composables/useMeta';
import { ADMIN_LOGIN } from '../config';

const cart = useCartStore();
const settings = useSettingsStore();
const { t, i18n } = useT();

function applySeo() {
    const origin = window.location.origin;
    const title = `${t('common.shop')} Hanout — ${t('hero.title2')} · ${t('header.tagline')}`;
    const description = t('hero.subtitle');

    setMeta({
        title,
        description,
        robots: 'index, follow',
        canonical: origin + '/',
        jsonLd: {
            '@context': 'https://schema.org',
            '@type': 'LocalBusiness',
            '@id': origin + '/',
            name: 'Hanout',
            description,
            url: origin + '/',
            image: origin + '/og-image.jpg',
            priceRange: '$',
            telephone: document.querySelector('meta[name="whatsapp-number"]')?.content || undefined,
            address: {
                '@type': 'PostalAddress',
                addressCountry: 'MA',
            },
            openingHoursSpecification: [
                {
                    '@type': 'OpeningHoursSpecification',
                    dayOfWeek: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                    opens: '08:00',
                    closes: '22:00',
                },
                {
                    '@type': 'OpeningHoursSpecification',
                    dayOfWeek: 'Sunday',
                    opens: '09:00',
                    closes: '20:00',
                },
            ],
            potentialAction: {
                '@type': 'OrderAction',
                target: 'https://wa.me/' + (document.querySelector('meta[name="whatsapp-number"]')?.content || ''),
                deliveryMethod: 'http://purl.org/goodrelations/v1#DeliveryModeOwnFleet',
            },
        },
    });
}

onMounted(() => {
    applySeo();
    settings.fetch();
});
watch(() => i18n.locale, applySeo);

function scrollToProducts() {
    document.getElementById('shop')?.scrollIntoView({ behavior: 'smooth' });
}
</script>

<template>
    <div class="min-h-screen flex flex-col bg-cream">
        <!-- Grand entrance animation (once per session) -->
        <StoreIntro />

        <!-- Promo bar -->
        <div class="bg-sunset animate-sunset text-white text-xs sm:text-sm">
            <div class="max-w-6xl mx-auto px-4 py-1.5 flex items-center justify-center gap-2 flex-wrap">
                <Icon name="whatsapp" :size="14" class="shrink-0" />
                <span>{{ t('promo.text') }}</span>
            </div>
        </div>

        <!-- Header -->
        <header class="bg-white/90 backdrop-blur border-b border-gray-100 sticky top-0 z-30">
            <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
                <RouterLink to="/" class="flex items-center gap-2 group shrink-0">
                    <div class="w-9 h-9 bg-gradient-to-br from-brand-500 to-grape-500 rounded-xl flex items-center justify-center shadow-md shadow-brand-500/30 group-hover:scale-105 group-hover:rotate-3 transition">
                        <Icon name="storefront" :size="20" class="text-white" />
                    </div>
                    <div class="hidden sm:block">
                        <h1 class="text-lg font-bold text-gray-900 tracking-tight leading-none">Hanout</h1>
                        <p class="text-[10px] text-gray-500 leading-none mt-0.5 uppercase tracking-wider">{{ t('header.tagline') }}</p>
                    </div>
                    <h1 class="sm:hidden text-lg font-bold text-gray-900 tracking-tight">Hanout</h1>
                </RouterLink>

                <div class="flex items-center gap-1">
                    <LanguageSwitcher variant="light" />
                    <RouterLink :to="ADMIN_LOGIN" class="btn-ghost text-sm hidden sm:inline-flex" :title="t('common.admin')">
                        <Icon name="user" :size="16" />
                        {{ t('common.admin') }}
                    </RouterLink>
                    <RouterLink :to="ADMIN_LOGIN" class="btn-icon sm:hidden" :title="t('common.admin')">
                        <Icon name="user" :size="20" />
                    </RouterLink>
                    <button
                        type="button"
                        class="relative inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white font-medium text-sm transition shadow-sm"
                        @click="cart.open()"
                        :aria-label="t('common.cart')"
                    >
                        <Icon name="bag" :size="16" />
                        <span class="hidden sm:inline">{{ t('common.cart') }}</span>
                        <transition name="pop">
                            <span
                                v-if="cart.count > 0"
                                class="inline-flex items-center justify-center text-[11px] font-bold bg-brand-500 text-white rounded-full min-w-[20px] h-[20px] px-1"
                            >{{ cart.count }}</span>
                        </transition>
                    </button>
                </div>
            </div>
        </header>

        <!-- Hero -->
        <section class="relative overflow-hidden bg-sunset-soft border-b border-brand-100">
            <div class="absolute -top-24 -right-24 w-80 h-80 bg-brand-500/20 rounded-full blur-3xl pointer-events-none animate-blob"></div>
            <div class="absolute top-10 left-1/3 w-72 h-72 bg-flame-400/20 rounded-full blur-3xl pointer-events-none animate-blob" style="animation-delay: -4s"></div>
            <div class="absolute -bottom-24 -left-20 w-80 h-80 bg-grape-500/20 rounded-full blur-3xl pointer-events-none animate-blob" style="animation-delay: -8s"></div>

            <div class="relative max-w-6xl mx-auto px-4 py-10 md:py-14 grid md:grid-cols-2 gap-8 items-center">
                <div>
                    <span class="inline-flex items-center gap-1.5 bg-white/70 backdrop-blur px-3 py-1 rounded-full text-xs font-medium text-brand-700 ring-1 ring-brand-200 mb-4">
                        <Icon name="sparkles" :size="12" />
                        {{ t('hero.badge') }}
                    </span>
                    <h2 class="text-3xl md:text-5xl font-extrabold tracking-tight text-gray-900 leading-tight">
                        {{ t('hero.title1') }}
                        <span class="text-sunset animate-sunset">{{ t('hero.title2') }}</span>
                    </h2>
                    <p class="mt-3 text-gray-600 text-base md:text-lg max-w-md">
                        {{ t('hero.subtitle') }}
                    </p>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            @click="scrollToProducts"
                            class="group inline-flex items-center gap-2 bg-sunset animate-sunset text-white font-semibold px-6 py-3 rounded-xl shadow-lg shadow-brand-500/40 hover:shadow-xl hover:shadow-brand-500/50 hover:-translate-y-0.5 transition"
                        >
                            <Icon name="bag" :size="18" class="group-hover:scale-110 transition" />
                            {{ t('hero.cta') }}
                        </button>
                        <div class="flex items-center gap-1.5 text-sm text-gray-600">
                            <Icon name="shield" :size="16" class="text-brand-600" />
                            {{ t('hero.secure') }}
                        </div>
                    </div>

                    <!-- Trust strip -->
                    <div class="mt-8 grid grid-cols-3 gap-3 max-w-md">
                        <div class="flex items-start gap-2">
                            <div class="w-9 h-9 rounded-lg bg-white shadow-sm ring-1 ring-gray-100 flex items-center justify-center text-brand-600 shrink-0">
                                <Icon name="whatsapp" :size="18" />
                            </div>
                            <div class="leading-tight min-w-0">
                                <p class="text-xs font-semibold text-gray-900">{{ t('hero.instant') }}</p>
                                <p class="text-[11px] text-gray-500">{{ t('hero.instantSub') }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2">
                            <div class="w-9 h-9 rounded-lg bg-white shadow-sm ring-1 ring-gray-100 flex items-center justify-center text-flame-600 shrink-0">
                                <Icon name="trendUp" :size="18" />
                            </div>
                            <div class="leading-tight min-w-0">
                                <p class="text-xs font-semibold text-gray-900">{{ t('hero.fresh') }}</p>
                                <p class="text-[11px] text-gray-500">{{ t('hero.freshSub') }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2">
                            <div class="w-9 h-9 rounded-lg bg-white shadow-sm ring-1 ring-gray-100 flex items-center justify-center text-grape-600 shrink-0">
                                <Icon name="shield" :size="18" />
                            </div>
                            <div class="leading-tight min-w-0">
                                <p class="text-xs font-semibold text-gray-900">{{ t('hero.trusted') }}</p>
                                <p class="text-[11px] text-gray-500">{{ t('hero.trustedSub') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hero illustration -->
                <div class="hidden md:block relative">
                    <div class="relative h-80">
                        <div class="absolute top-4 right-4 bg-white rounded-2xl shadow-xl ring-1 ring-black/5 p-4 w-56 transform rotate-3 hover:rotate-0 transition">
                            <div class="aspect-square bg-gradient-to-br from-amber-100 to-orange-200 rounded-xl mb-3 flex items-center justify-center">
                                <Icon name="bag" :size="48" class="text-orange-500" />
                            </div>
                            <p class="font-semibold text-sm text-gray-900">{{ t('hero.dailyEssentials') }}</p>
                            <p class="text-brand-600 font-bold mt-1">{{ t('hero.from') }} 6 {{ t('common.currency') }}</p>
                        </div>
                        <div class="absolute bottom-4 left-0 bg-white rounded-2xl shadow-xl ring-1 ring-black/5 p-4 w-56 transform -rotate-3 hover:rotate-0 transition">
                            <div class="flex items-center gap-2 mb-2">
                                <Icon name="checkCircle" :size="16" class="text-brand-500" />
                                <span class="text-sm font-medium text-gray-700">{{ t('hero.orderReady') }}</span>
                            </div>
                            <div class="space-y-1 text-xs text-gray-500">
                                <p>2× Eau minérale 1.5L</p>
                                <p>1× Chips paprika</p>
                                <p>1× Biscuits chocolat</p>
                            </div>
                            <div class="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between">
                                <span class="text-xs text-gray-500">{{ t('cart.total') }}</span>
                                <span class="font-bold text-brand-700">28 {{ t('common.currency') }}</span>
                            </div>
                        </div>
                        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-32 h-32 bg-gradient-to-br from-brand-500 via-flame-500 to-grape-500 rounded-full flex items-center justify-center shadow-2xl shadow-brand-500/40">
                            <Icon name="whatsapp" :size="56" class="text-white" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Shop section -->
        <main id="shop" class="flex-1 max-w-6xl mx-auto w-full px-4 py-8 pb-32 md:pb-8">
            <StorefrontGrid />
        </main>

        <!-- Footer -->
        <footer class="bg-gray-900 text-gray-300 mt-8">
            <div class="max-w-6xl mx-auto px-4 py-10 grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-9 h-9 bg-gradient-to-br from-brand-500 to-grape-500 rounded-xl flex items-center justify-center">
                            <Icon name="storefront" :size="20" class="text-white" />
                        </div>
                        <span class="text-lg font-bold text-white">Hanout</span>
                    </div>
                    <p class="text-sm text-gray-400 max-w-md">{{ t('footer.tagline') }}</p>

                    <!-- Social links (admin-managed) -->
                    <div v-if="settings.facebook_url || settings.instagram_url" class="mt-5">
                        <p class="text-white font-semibold text-sm uppercase tracking-wider mb-3">{{ t('footer.followUs') }}</p>
                        <div class="flex items-center gap-2.5">
                            <a
                                v-if="settings.facebook_url"
                                :href="settings.facebook_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-10 h-10 rounded-xl bg-white/5 hover:bg-[#1877F2] ring-1 ring-white/10 hover:ring-[#1877F2] flex items-center justify-center text-gray-300 hover:text-white transition hover:-translate-y-0.5"
                                aria-label="Facebook"
                            >
                                <Icon name="facebook" :size="18" />
                            </a>
                            <a
                                v-if="settings.instagram_url"
                                :href="settings.instagram_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-10 h-10 rounded-xl bg-white/5 hover:bg-gradient-to-br hover:from-[#feda75] hover:via-[#d62976] hover:to-[#962fbf] ring-1 ring-white/10 hover:ring-transparent flex items-center justify-center text-gray-300 hover:text-white transition hover:-translate-y-0.5"
                                aria-label="Instagram"
                            >
                                <Icon name="instagram" :size="18" />
                            </a>
                        </div>
                    </div>
                </div>
                <div>
                    <h4 class="text-white font-semibold text-sm uppercase tracking-wider mb-3">{{ t('footer.hours') }}</h4>
                    <ul class="space-y-1.5 text-sm">
                        <li class="flex items-center gap-2"><Icon name="checkCircle" :size="14" class="text-brand-500 shrink-0" /> {{ t('footer.hoursMonSat') }}</li>
                        <li class="flex items-center gap-2"><Icon name="checkCircle" :size="14" class="text-brand-500 shrink-0" /> {{ t('footer.hoursSun') }}</li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold text-sm uppercase tracking-wider mb-3">{{ t('footer.contact') }}</h4>
                    <ul class="space-y-1.5 text-sm">
                        <li class="flex items-center gap-2"><Icon name="whatsapp" :size="14" class="text-brand-500 shrink-0" /> {{ t('footer.contactWa') }}</li>
                        <li class="flex items-center gap-2"><Icon name="phone" :size="14" class="text-brand-500 shrink-0" /> {{ t('footer.contactDelivery') }}</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800">
                <div class="max-w-6xl mx-auto px-4 py-4 text-xs text-gray-500 flex items-center justify-between flex-wrap gap-2">
                    <span>{{ t('footer.copyright', { year: new Date().getFullYear() }) }}</span>
                    <span class="flex items-center gap-1.5">
                        <Icon name="shield" :size="12" />
                        {{ t('footer.secureCheckout') }}
                    </span>
                </div>
            </div>
        </footer>

        <!-- Mobile sticky cart bar -->
        <transition name="sticky">
            <div
                v-if="cart.count > 0 && !cart.isOpen"
                class="md:hidden fixed bottom-0 inset-x-0 bg-gray-900 text-white px-4 py-3 z-30 shadow-2xl"
            >
                <button
                    class="w-full flex items-center justify-between gap-3"
                    @click="cart.open()"
                >
                    <div class="flex items-center gap-2">
                        <div class="relative">
                            <Icon name="bag" :size="22" />
                            <span class="absolute -top-1 -right-1 inline-flex items-center justify-center text-[10px] font-bold bg-brand-500 text-white rounded-full min-w-[16px] h-4 px-1">{{ cart.count }}</span>
                        </div>
                        <span class="font-semibold text-sm">{{ cart.total.toFixed(2) }} {{ t('common.currency') }}</span>
                    </div>
                    <span class="inline-flex items-center gap-1 bg-emerald-500 hover:bg-emerald-600 px-3 py-1.5 rounded-lg text-sm font-semibold">
                        <Icon name="whatsapp" :size="14" />
                        {{ t('mobile.checkout') }}
                    </span>
                </button>
            </div>
        </transition>

        <CartSidebar />
    </div>
</template>

<style scoped>
.pop-enter-active { transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); }
.pop-enter-from { transform: scale(0); }

.sticky-enter-active, .sticky-leave-active { transition: all 0.25s ease; }
.sticky-enter-from, .sticky-leave-to { opacity: 0; transform: translateY(100%); }
</style>
