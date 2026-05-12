<script setup>
import { useToastStore } from '../stores/toast';
import Icon from './Icon.vue';

const toast = useToastStore();

const styles = {
    success: { class: 'bg-emerald-600 text-white', icon: 'checkCircle' },
    error: { class: 'bg-red-600 text-white', icon: 'xCircle' },
    info: { class: 'bg-gray-900 text-white', icon: 'info' },
};
</script>

<template>
    <div class="fixed bottom-4 right-4 z-[100] space-y-2 pointer-events-none max-w-sm">
        <transition-group name="toast">
            <div
                v-for="t in toast.items"
                :key="t.id"
                :class="['rounded-xl shadow-2xl px-4 py-3 text-sm font-medium pointer-events-auto cursor-pointer flex items-center gap-2.5', styles[t.type].class]"
                @click="toast.dismiss(t.id)"
            >
                <Icon :name="styles[t.type].icon" :size="18" class="shrink-0" />
                <span>{{ t.message }}</span>
            </div>
        </transition-group>
    </div>
</template>

<style scoped>
.toast-enter-active, .toast-leave-active { transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); }
.toast-enter-from { opacity: 0; transform: translateX(20px) scale(0.95); }
.toast-leave-to { opacity: 0; transform: translateX(20px); }
</style>
