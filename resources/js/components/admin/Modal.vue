<script setup>
import { onMounted, onBeforeUnmount, watch } from 'vue';
import Icon from '../Icon.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
    size: { type: String, default: 'md' }, // sm, md, lg
});
const emit = defineEmits(['close']);

function onKey(e) {
    if (e.key === 'Escape' && props.open) emit('close');
}

onMounted(() => document.addEventListener('keydown', onKey));
onBeforeUnmount(() => document.removeEventListener('keydown', onKey));

watch(() => props.open, (v) => {
    document.body.style.overflow = v ? 'hidden' : '';
});
</script>

<template>
    <transition name="fade">
        <div v-if="open" class="fixed inset-0 bg-black/50 z-40" @click="$emit('close')"></div>
    </transition>
    <transition name="zoom">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none"
        >
            <div
                class="bg-white rounded-xl shadow-2xl w-full pointer-events-auto max-h-[90vh] flex flex-col"
                :class="{
                    'max-w-sm': size === 'sm',
                    'max-w-lg': size === 'md',
                    'max-w-2xl': size === 'lg',
                }"
            >
                <header class="px-5 py-4 border-b border-gray-100 flex items-center justify-between shrink-0">
                    <h3 class="font-semibold text-gray-900">{{ title }}</h3>
                    <button class="btn-icon !w-8 !h-8" @click="emit('close')" aria-label="Close">
                        <Icon name="x" :size="18" />
                    </button>
                </header>
                <div class="overflow-y-auto p-5 flex-1">
                    <slot />
                </div>
                <footer v-if="$slots.footer" class="px-5 py-3 border-t border-gray-100 flex justify-end gap-2 shrink-0">
                    <slot name="footer" />
                </footer>
            </div>
        </div>
    </transition>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
.zoom-enter-active, .zoom-leave-active { transition: all 0.2s; }
.zoom-enter-from, .zoom-leave-to { opacity: 0; transform: scale(0.95); }
</style>
