<script setup>
import { ref } from 'vue';
import { useRouter, useRoute, RouterLink } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import LanguageSwitcher from '../../components/LanguageSwitcher.vue';
import Icon from '../../components/Icon.vue';
import { useT } from '../../composables/useT';
import { ADMIN_DASHBOARD } from '../../config';

const router = useRouter();
const route = useRoute();
const auth = useAuthStore();
const { t } = useT();

const email = ref('');
const password = ref('');
const showPassword = ref(false);

async function submit() {
    const ok = await auth.login(email.value, password.value);
    if (ok) {
        const redirect = route.query.redirect || ADMIN_DASHBOARD;
        router.replace(redirect);
    }
}
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-emerald-700 via-brand-600 to-emerald-900 p-4 relative overflow-hidden">
        <!-- Language switcher in corner -->
        <div class="absolute top-4 end-4 z-10">
            <LanguageSwitcher variant="dark" />
        </div>

        <div class="pointer-events-none absolute -top-40 -end-40 w-96 h-96 bg-emerald-400/20 rounded-full blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-40 -start-40 w-96 h-96 bg-emerald-300/10 rounded-full blur-3xl"></div>

        <div class="relative w-full max-w-md">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-white rounded-2xl shadow-xl mb-4 ring-1 ring-white/20">
                    <Icon name="storefront" :size="32" class="text-brand-600" />
                </div>
                <h1 class="text-3xl font-bold text-white tracking-tight">{{ t('login.title') }}</h1>
                <p class="text-emerald-50/90 mt-1.5 flex items-center justify-center gap-1.5 text-sm">
                    <Icon name="shield" :size="14" />
                    {{ t('login.subtitle') }}
                </p>
            </div>

            <div class="bg-white rounded-2xl shadow-2xl p-8 ring-1 ring-black/5">
                <form @submit.prevent="submit" class="space-y-5" autocomplete="on">
                    <div>
                        <label class="field-label">{{ t('login.email') }}</label>
                        <div class="relative">
                            <Icon name="mail" :size="18" class="absolute top-1/2 -translate-y-1/2 icon-input-left text-gray-400 pointer-events-none" />
                            <input
                                v-model="email"
                                type="email"
                                required
                                autocomplete="email"
                                class="input input-with-icon"
                                placeholder="admin@hanout.test"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="field-label">{{ t('login.password') }}</label>
                        <div class="relative">
                            <Icon name="lock" :size="18" class="absolute top-1/2 -translate-y-1/2 icon-input-left text-gray-400 pointer-events-none" />
                            <input
                                v-model="password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                class="input input-with-icon"
                                style="padding-inline-end: 2.5rem;"
                                placeholder="••••••••"
                            />
                            <button
                                type="button"
                                class="absolute top-1/2 -translate-y-1/2 icon-input-right p-1.5 text-gray-400 hover:text-gray-700 rounded transition"
                                @click="showPassword = !showPassword"
                                :title="showPassword ? t('login.hidePassword') : t('login.showPassword')"
                            >
                                <Icon :name="showPassword ? 'eyeOff' : 'eye'" :size="18" />
                            </button>
                        </div>
                    </div>

                    <transition name="shake">
                        <div
                            v-if="auth.error"
                            class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-3 py-2 flex items-start gap-2"
                        >
                            <Icon name="xCircle" :size="18" class="shrink-0 mt-0.5" />
                            <span>{{ auth.error }}</span>
                        </div>
                    </transition>

                    <button
                        type="submit"
                        :disabled="auth.loading"
                        class="w-full bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-semibold rounded-lg py-2.5 transition shadow-md hover:shadow-lg disabled:opacity-60 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                    >
                        <svg v-if="auth.loading" class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                        </svg>
                        <Icon v-else name="login" :size="18" />
                        {{ auth.loading ? t('login.signingIn') : t('login.signIn') }}
                    </button>
                </form>

                <div class="mt-6 pt-6 border-t border-gray-100 text-center">
                    <RouterLink to="/" class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-brand-600 transition">
                        <Icon name="arrowLeft" :size="14" class="rtl-flip" />
                        {{ t('login.backToStore') }}
                    </RouterLink>
                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
@keyframes shake {
    10%, 90% { transform: translateX(-1px); }
    20%, 80% { transform: translateX(2px); }
    30%, 50%, 70% { transform: translateX(-3px); }
    40%, 60% { transform: translateX(3px); }
}
.shake-enter-active { animation: shake 0.5s; }
</style>
