<script setup>
import { ref, onBeforeUnmount, onMounted, computed } from 'vue';
import { RouterLink } from 'vue-router';
import { useNotificationStore } from '../../stores/notifications';
import { useT } from '../../composables/useT';
import Icon from '../Icon.vue';

const notif = useNotificationStore();
const { t, i18n } = useT();
const open = ref(false);

const lastUpdatedLabel = computed(() => {
    if (!notif.lastUpdated) return t('notif.never');
    const diff = (Date.now() - new Date(notif.lastUpdated).getTime()) / 1000;
    if (diff < 60) return t('notif.justNow');
    if (diff < 3600) return t('notif.minutesAgo', { n: Math.floor(diff / 60) });
    return t('notif.hoursAgo', { n: Math.floor(diff / 3600) });
});

function toggle() { open.value = !open.value; }
function close() { open.value = false; }

function onClickOutside(e) {
    if (!e.target.closest('[data-notif-root]')) close();
}

onMounted(() => document.addEventListener('click', onClickOutside));
onBeforeUnmount(() => document.removeEventListener('click', onClickOutside));
</script>

<template>
    <div class="relative" data-notif-root>
        <button
            type="button"
            @click.stop="toggle"
            class="btn-icon relative"
            :class="{ 'text-amber-600': notif.count > 0 }"
            :title="t('notif.title')"
            :aria-label="t('notif.title')"
        >
            <Icon name="bell" :size="20" />
            <transition name="pop">
                <span
                    v-if="notif.count > 0"
                    class="absolute -top-0.5 -end-0.5 inline-flex items-center justify-center text-[10px] font-bold bg-red-500 text-white rounded-full min-w-[18px] h-[18px] px-1 ring-2 ring-white"
                >{{ notif.count > 99 ? '99+' : notif.count }}</span>
            </transition>
            <span
                v-if="notif.count > 0"
                class="absolute top-1.5 end-1.5 inline-flex w-2.5 h-2.5"
            >
                <span class="absolute inline-flex w-full h-full rounded-full bg-red-400/50 animate-ping"></span>
            </span>
        </button>

        <transition name="dropdown">
            <div
                v-if="open"
                :class="[
                    'absolute mt-2 w-80 bg-white rounded-xl shadow-2xl ring-1 ring-black/5 overflow-hidden z-50',
                    i18n.isRtl ? 'left-0' : 'right-0',
                ]"
            >
                <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-semibold text-gray-900 flex items-center gap-1.5">
                            <Icon name="bell" :size="16" class="text-amber-500" />
                            {{ t('notif.title') }}
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ t('notif.threshold', { n: notif.threshold }) }} · {{ t('notif.updated', { time: lastUpdatedLabel }) }}
                        </p>
                    </div>
                    <button
                        class="btn-icon !w-8 !h-8 text-gray-500"
                        @click="notif.fetch()"
                        :title="t('common.refresh')"
                        :class="{ 'animate-spin': notif.loading }"
                    >
                        <Icon name="refresh" :size="16" />
                    </button>
                </div>

                <div class="max-h-96 overflow-y-auto">
                    <div v-if="notif.items.length === 0" class="px-6 py-10 text-center">
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 mb-3">
                            <Icon name="checkCircle" :size="24" />
                        </div>
                        <p class="text-sm font-medium text-gray-900">{{ t('notif.allStocked') }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ t('notif.allStockedDesc') }}</p>
                    </div>
                    <RouterLink
                        v-for="item in notif.items"
                        :key="item.id"
                        :to="{ name: 'admin-products', query: { highlight: item.id } }"
                        class="flex items-center gap-3 p-3 hover:bg-gray-50 border-b border-gray-50 last:border-0 transition group"
                        @click="close"
                    >
                        <div class="w-10 h-10 bg-gray-100 rounded-lg overflow-hidden shrink-0 relative">
                            <img v-if="item.image_url || item.image" :src="item.image_url || item.image" class="w-full h-full object-cover" />
                            <Icon v-else name="image" :size="16" class="absolute inset-0 m-auto text-gray-300" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900 truncate">{{ item.name }}</p>
                            <p class="text-xs text-gray-500 flex items-center gap-1">
                                <Icon name="tag" :size="11" />
                                {{ item.category?.name }}
                            </p>
                        </div>
                        <span
                            :class="item.stock === 0
                                ? 'bg-red-100 text-red-700'
                                : 'bg-amber-100 text-amber-700'"
                            class="badge whitespace-nowrap"
                        >
                            <Icon :name="item.stock === 0 ? 'xCircle' : 'alert'" :size="10" />
                            {{ item.stock === 0 ? t('notif.outBadge') : t('notif.leftBadge', { n: item.stock }) }}
                        </span>
                    </RouterLink>
                </div>

                <div v-if="notif.items.length > 0" class="p-2 border-t border-gray-100 bg-gray-50">
                    <RouterLink
                        :to="{ name: 'admin-products' }"
                        class="block text-center text-sm text-brand-600 hover:text-brand-700 font-medium py-1.5 rounded-lg hover:bg-white transition"
                        @click="close"
                    >
                        {{ t('notif.manageProducts') }}
                    </RouterLink>
                </div>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.dropdown-enter-active, .dropdown-leave-active { transition: all 0.18s ease; }
.dropdown-enter-from, .dropdown-leave-to { opacity: 0; transform: translateY(-6px) scale(0.97); }

.pop-enter-active { transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1); }
.pop-enter-from { transform: scale(0); opacity: 0; }
</style>
