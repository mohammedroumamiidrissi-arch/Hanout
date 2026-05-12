<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { useI18nStore, LOCALES } from '../stores/i18n';
import Icon from './Icon.vue';

const props = defineProps({
    variant: { type: String, default: 'light' }, // 'light' | 'dark'
});

const i18n = useI18nStore();
const open = ref(false);

function toggle() { open.value = !open.value; }
function close() { open.value = false; }

function pick(code) {
    i18n.set(code);
    close();
}

function onClickOutside(e) {
    if (!e.target.closest('[data-lang-root]')) close();
}

onMounted(() => document.addEventListener('click', onClickOutside));
onBeforeUnmount(() => document.removeEventListener('click', onClickOutside));
</script>

<template>
    <div class="relative" data-lang-root>
        <button
            type="button"
            @click.stop="toggle"
            :class="[
                'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-sm font-medium transition',
                variant === 'dark'
                    ? 'text-gray-200 hover:bg-white/10'
                    : 'text-gray-700 hover:bg-gray-100',
            ]"
            :title="i18n.current.label"
            aria-label="Change language"
        >
            <span class="text-base leading-none">{{ i18n.current.flag }}</span>
            <span class="font-semibold tracking-wide text-xs">{{ i18n.current.short }}</span>
            <Icon name="chevronDown" :size="12" class="opacity-70" />
        </button>

        <transition name="lang">
            <div
                v-if="open"
                :class="[
                    'absolute mt-2 w-44 rounded-xl shadow-2xl overflow-hidden z-50 ring-1',
                    i18n.isRtl ? 'left-0' : 'right-0',
                    variant === 'dark'
                        ? 'bg-gray-900 ring-white/10'
                        : 'bg-white ring-black/5',
                ]"
            >
                <button
                    v-for="loc in Object.values(LOCALES)"
                    :key="loc.code"
                    type="button"
                    @click="pick(loc.code)"
                    :class="[
                        'w-full flex items-center gap-2.5 px-3 py-2.5 text-sm transition',
                        loc.code === i18n.locale
                            ? (variant === 'dark' ? 'bg-brand-500/20 text-white' : 'bg-brand-50 text-brand-700')
                            : (variant === 'dark' ? 'text-gray-200 hover:bg-white/5' : 'text-gray-700 hover:bg-gray-50'),
                    ]"
                >
                    <span class="text-base leading-none">{{ loc.flag }}</span>
                    <span class="flex-1 text-left font-medium">{{ loc.label }}</span>
                    <Icon
                        v-if="loc.code === i18n.locale"
                        name="check"
                        :size="14"
                        class="text-brand-500"
                    />
                </button>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.lang-enter-active, .lang-leave-active { transition: all 0.18s ease; }
.lang-enter-from, .lang-leave-to { opacity: 0; transform: translateY(-4px) scale(0.98); }
</style>
