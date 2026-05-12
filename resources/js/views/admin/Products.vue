<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../api';
import Modal from '../../components/admin/Modal.vue';
import Icon from '../../components/Icon.vue';
import ImageUploader from '../../components/admin/ImageUploader.vue';
import { useToastStore } from '../../stores/toast';
import { useNotificationStore } from '../../stores/notifications';
import { useT } from '../../composables/useT';

const toast = useToastStore();
const notif = useNotificationStore();
const route = useRoute();
const router = useRouter();
const { t } = useT();

const products = ref([]);
const categories = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(false);

const filters = ref({ search: '', category_id: '' });
const page = ref(1);

const modalOpen = ref(false);
const confirmOpen = ref(false);
const saving = ref(false);

const blank = {
    id: null, category_id: '', name: '', description: '',
    price: '', stock: '', image: '', is_active: true,
};
const form = ref({ ...blank });
const errors = ref({});
const targetForDelete = ref(null);

const lowStockThreshold = computed(() => notif.threshold);
const highlightId = computed(() => Number(route.query.highlight) || null);

async function loadCategories() {
    const { data } = await api.get('/admin/categories');
    categories.value = data;
}

async function loadProducts() {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/products', {
            params: {
                search: filters.value.search || undefined,
                category_id: filters.value.category_id || undefined,
                page: page.value,
                per_page: 15,
            },
        });
        products.value = data.data;
        meta.value = {
            current_page: data.current_page,
            last_page: data.last_page,
            total: data.total,
        };
    } finally {
        loading.value = false;
    }
}

let searchTimer = null;
watch(() => filters.value.search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { page.value = 1; loadProducts(); }, 300);
});
watch(() => filters.value.category_id, () => { page.value = 1; loadProducts(); });
watch(page, loadProducts);

function openCreate() {
    form.value = { ...blank };
    errors.value = {};
    modalOpen.value = true;
}

function openEdit(p) {
    form.value = {
        id: p.id,
        category_id: p.category_id,
        name: p.name,
        description: p.description || '',
        price: p.price,
        stock: p.stock,
        image: p.image || '',
        is_active: !!p.is_active,
    };
    errors.value = {};
    modalOpen.value = true;
}

async function save() {
    saving.value = true;
    errors.value = {};
    try {
        const payload = {
            category_id: Number(form.value.category_id),
            name: form.value.name,
            description: form.value.description || null,
            price: Number(form.value.price),
            stock: Number(form.value.stock),
            image: form.value.image || null,
            is_active: form.value.is_active,
        };
        if (form.value.id) {
            await api.put(`/admin/products/${form.value.id}`, payload);
            toast.success(t('products.updated'));
        } else {
            await api.post('/admin/products', payload);
            toast.success(t('products.created'));
        }
        modalOpen.value = false;
        await Promise.all([loadProducts(), notif.fetch()]);
    } catch (e) {
        if (e?.response?.status === 422) {
            errors.value = e.response.data.errors || {};
        } else {
            toast.error(e?.response?.data?.message || 'Save failed');
        }
    } finally {
        saving.value = false;
    }
}

async function toggle(p) {
    try {
        const { data } = await api.patch(`/admin/products/${p.id}/toggle`);
        p.is_active = data.is_active;
        toast.success(data.is_active
            ? t('products.toggleEnabled', { name: p.name })
            : t('products.toggleDisabled', { name: p.name }));
    } catch {
        toast.error('Toggle failed');
    }
}

function askDelete(p) {
    targetForDelete.value = p;
    confirmOpen.value = true;
}

async function confirmDelete() {
    if (!targetForDelete.value) return;
    try {
        await api.delete(`/admin/products/${targetForDelete.value.id}`);
        toast.success(t('products.deleted'));
        confirmOpen.value = false;
        await Promise.all([loadProducts(), notif.fetch()]);
    } catch (e) {
        toast.error(e?.response?.data?.message || 'Delete failed');
    }
}

function stockBadge(p) {
    if (p.stock === 0) return { class: 'bg-red-100 text-red-700', label: t('products.badgeOut'), icon: 'xCircle' };
    if (p.stock <= lowStockThreshold.value) return { class: 'bg-amber-100 text-amber-700', label: t('products.badgeLow'), icon: 'alert' };
    return { class: 'bg-emerald-100 text-emerald-700', label: t('products.badgeOk'), icon: 'check' };
}

onMounted(async () => {
    await Promise.all([loadCategories(), loadProducts()]);
    if (highlightId.value) {
        setTimeout(() => {
            const el = document.getElementById(`product-${highlightId.value}`);
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => router.replace({ query: {} }), 2500);
        }, 200);
    }
});
</script>

<template>
    <div>
        <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-2">
                    <Icon name="box" :size="22" class="text-brand-500" />
                    {{ t('products.title') }}
                </h1>
                <p class="text-gray-500 text-sm mt-1">
                    {{ filters.category_id ? t('products.subtitleFiltered', { n: meta.total }) : t('products.subtitleAll', { n: meta.total }) }}
                </p>
            </div>
            <button class="btn-primary text-sm" @click="openCreate">
                <Icon name="plus" :size="16" /> {{ t('products.new') }}
            </button>
        </div>

        <!-- Filters -->
        <div class="card mb-4 p-3 flex flex-col sm:flex-row gap-2">
            <div class="relative flex-1">
                <Icon name="search" :size="16" class="absolute top-1/2 -translate-y-1/2 icon-input-left text-gray-400 pointer-events-none" />
                <input
                    v-model="filters.search"
                    type="text"
                    :placeholder="t('products.searchPlaceholder')"
                    class="input input-with-icon text-sm"
                />
                <button
                    v-if="filters.search"
                    @click="filters.search = ''"
                    class="absolute top-1/2 -translate-y-1/2 icon-input-right btn-icon !w-7 !h-7"
                    :title="t('common.clear')"
                >
                    <Icon name="x" :size="14" />
                </button>
            </div>
            <div class="relative">
                <Icon name="filter" :size="16" class="absolute top-1/2 -translate-y-1/2 icon-input-left text-gray-400 pointer-events-none" />
                <select v-model="filters.category_id" class="input input-with-icon text-sm appearance-none" style="padding-inline-end: 2rem;">
                    <option value="">{{ t('products.allCategories') }}</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <Icon name="chevronDown" :size="14" class="absolute top-1/2 -translate-y-1/2 icon-input-right text-gray-400 pointer-events-none" />
            </div>
        </div>

        <div class="card overflow-hidden">
            <div v-if="loading" class="divide-y divide-gray-50">
                <div v-for="n in 6" :key="n" class="p-4 flex items-center gap-3">
                    <div class="skeleton w-10 h-10 rounded-lg"></div>
                    <div class="flex-1">
                        <div class="skeleton h-4 w-48 mb-2"></div>
                        <div class="skeleton h-3 w-24"></div>
                    </div>
                    <div class="skeleton h-4 w-16"></div>
                    <div class="skeleton h-4 w-16"></div>
                </div>
            </div>

            <div v-else-if="products.length === 0" class="px-6 py-16 text-center">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-gray-100 text-gray-400 mb-3">
                    <Icon name="box" :size="28" />
                </div>
                <h3 class="font-semibold text-gray-900">{{ t('products.emptyTitle') }}</h3>
                <p class="text-sm text-gray-500 mt-1 mb-4">
                    {{ filters.search || filters.category_id ? t('products.emptyDescFiltered') : t('products.emptyDescNew') }}
                </p>
                <button class="btn-primary text-sm" @click="openCreate">
                    <Icon name="plus" :size="16" /> {{ t('products.new') }}
                </button>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="text-start px-4 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('products.thProduct') }}</th>
                            <th class="text-start px-4 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('products.thCategory') }}</th>
                            <th class="text-start px-4 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('products.thPrice') }}</th>
                            <th class="text-start px-4 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('products.thStock') }}</th>
                            <th class="text-start px-4 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('products.thActive') }}</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr
                            v-for="p in products" :key="p.id"
                            :id="`product-${p.id}`"
                            class="hover:bg-gray-50/70 transition"
                            :class="{ 'bg-yellow-50 ring-1 ring-yellow-300 ring-inset animate-pulse-slow': p.id === highlightId }"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-gray-100 overflow-hidden shrink-0 relative">
                                        <img v-if="p.image_url || p.image" :src="p.image_url || p.image" class="w-full h-full object-cover" />
                                        <Icon v-else name="image" :size="18" class="absolute inset-0 m-auto text-gray-300" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-medium text-gray-900 truncate">{{ p.name }}</p>
                                        <p v-if="p.description" class="text-xs text-gray-500 truncate max-w-xs">{{ p.description }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <span class="inline-flex items-center gap-1">
                                    <Icon name="tag" :size="12" class="text-gray-400" />
                                    {{ p.category?.name }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm font-semibold text-gray-900 tabular-nums">{{ Number(p.price).toFixed(2) }} {{ t('common.currency') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-medium text-gray-900 tabular-nums">{{ p.stock }}</span>
                                    <span :class="['badge', stockBadge(p).class]">
                                        <Icon :name="stockBadge(p).icon" :size="10" />
                                        {{ stockBadge(p).label }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <button
                                    @click="toggle(p)"
                                    :class="p.is_active ? 'bg-brand-500' : 'bg-gray-300'"
                                    class="relative inline-flex h-5 w-9 items-center rounded-full transition shadow-inner"
                                    :title="p.is_active ? t('products.clickDisable') : t('products.clickEnable')"
                                >
                                    <span
                                        :class="p.is_active ? 'translate-x-5' : 'translate-x-1'"
                                        class="inline-block h-3 w-3 transform rounded-full bg-white transition shadow"
                                    ></span>
                                </button>
                            </td>
                            <td class="px-4 py-3 text-end whitespace-nowrap">
                                <button class="btn-icon !w-8 !h-8 text-gray-500 hover:text-brand-600" @click="openEdit(p)" :title="t('common.edit')">
                                    <Icon name="edit" :size="16" />
                                </button>
                                <button class="btn-icon !w-8 !h-8 text-gray-500 hover:text-red-600" @click="askDelete(p)" :title="t('common.delete')">
                                    <Icon name="trash" :size="16" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="!loading && meta.last_page > 1" class="flex items-center justify-between px-4 py-3 border-t border-gray-100 bg-gray-50">
                <p class="text-sm text-gray-600">{{ t('products.page') }} <span class="font-semibold">{{ meta.current_page }}</span> {{ t('products.of') }} <span class="font-semibold">{{ meta.last_page }}</span></p>
                <div class="flex gap-2">
                    <button :disabled="page <= 1" @click="page--" class="text-sm px-3 py-1.5 rounded-lg border border-gray-200 hover:bg-white disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-1 transition">
                        <Icon name="chevronLeft" :size="14" class="rtl-flip" /> {{ t('products.prev') }}
                    </button>
                    <button :disabled="page >= meta.last_page" @click="page++" class="text-sm px-3 py-1.5 rounded-lg border border-gray-200 hover:bg-white disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-1 transition">
                        {{ t('products.next') }} <Icon name="chevronRight" :size="14" class="rtl-flip" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Create/Edit modal -->
        <Modal :open="modalOpen" :title="form.id ? t('products.modalEdit') : t('products.modalNew')" size="lg" @close="modalOpen = false">
            <form @submit.prevent="save" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="field-label">{{ t('products.fName') }} <span class="text-red-500">*</span></label>
                    <input v-model="form.name" required type="text" class="input"/>
                    <p v-if="errors.name" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.name[0] }}
                    </p>
                </div>
                <div>
                    <label class="field-label">{{ t('products.fCategory') }} <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <Icon name="tag" :size="16" class="absolute top-1/2 -translate-y-1/2 icon-input-left text-gray-400 pointer-events-none" />
                        <select v-model="form.category_id" required class="input input-with-icon appearance-none" style="padding-inline-end: 2rem;">
                            <option value="">{{ t('products.fSelect') }}</option>
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <Icon name="chevronDown" :size="14" class="absolute top-1/2 -translate-y-1/2 icon-input-right text-gray-400 pointer-events-none" />
                    </div>
                    <p v-if="errors.category_id" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.category_id[0] }}
                    </p>
                </div>
                <div>
                    <label class="field-label">{{ t('products.fPrice') }} <span class="text-red-500">*</span></label>
                    <input v-model="form.price" required type="number" step="0.01" min="0" class="input"/>
                    <p v-if="errors.price" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.price[0] }}
                    </p>
                </div>
                <div>
                    <label class="field-label">{{ t('products.fStock') }} <span class="text-red-500">*</span></label>
                    <input v-model="form.stock" required type="number" min="0" class="input"/>
                    <p v-if="errors.stock" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.stock[0] }}
                    </p>
                </div>
                <div class="flex items-end pb-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded text-brand-500 focus:ring-brand-500"/>
                        <span class="text-sm text-gray-700 flex items-center gap-1">
                            <Icon name="checkCircle" :size="14" class="text-brand-500" />
                            {{ t('products.fActive') }}
                        </span>
                    </label>
                </div>
                <div class="md:col-span-2">
                    <label class="field-label">{{ t('products.fImage') }}</label>
                    <ImageUploader v-model="form.image" folder="products" aspect="aspect-video" />
                    <p v-if="errors.image" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.image[0] }}
                    </p>
                </div>
                <div class="md:col-span-2">
                    <label class="field-label">{{ t('products.fDescription') }}</label>
                    <textarea v-model="form.description" rows="3" class="input"></textarea>
                </div>
            </form>
            <template #footer>
                <button class="btn-ghost text-sm" @click="modalOpen = false">
                    <Icon name="x" :size="14" /> {{ t('common.cancel') }}
                </button>
                <button class="btn-primary text-sm" :disabled="saving" @click="save">
                    <Icon :name="saving ? 'refresh' : 'check'" :size="14" :class="{ 'animate-spin': saving }" />
                    {{ saving ? t('common.saving') : t('common.save') }}
                </button>
            </template>
        </Modal>

        <Modal :open="confirmOpen" :title="t('products.deleteTitle')" size="sm" @close="confirmOpen = false">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                    <Icon name="alert" :size="20" />
                </div>
                <p class="text-gray-600 text-sm pt-1">
                    {{ t('products.deleteConfirm', { name: targetForDelete?.name || '' }) }}
                </p>
            </div>
            <template #footer>
                <button class="btn-ghost text-sm" @click="confirmOpen = false">{{ t('common.cancel') }}</button>
                <button class="btn-danger text-sm" @click="confirmDelete">
                    <Icon name="trash" :size="14" /> {{ t('common.delete') }}
                </button>
            </template>
        </Modal>
    </div>
</template>

<style scoped>
@keyframes pulse-slow {
    0%, 100% { background-color: rgb(254 252 232); }
    50% { background-color: rgb(254 249 195); }
}
.animate-pulse-slow { animation: pulse-slow 1.5s ease-in-out infinite; }
</style>
