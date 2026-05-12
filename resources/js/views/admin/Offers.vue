<script setup>
import { ref, onMounted, computed } from 'vue';
import api from '../../api';
import Modal from '../../components/admin/Modal.vue';
import Icon from '../../components/Icon.vue';
import ImageUploader from '../../components/admin/ImageUploader.vue';
import { useToastStore } from '../../stores/toast';
import { useT } from '../../composables/useT';

const toast = useToastStore();
const { t } = useT();

const offers = ref([]);
const products = ref([]);
const loading = ref(false);

const modalOpen = ref(false);
const confirmOpen = ref(false);
const saving = ref(false);

const blank = {
    id: null,
    title: '',
    description: '',
    image: '',
    price: '',
    original_price: '',
    items: [], // [{id, quantity}]
    is_active: true,
    sort_order: 0,
    starts_at: '',
    ends_at: '',
};
const form = ref({ ...blank, items: [] });
const errors = ref({});
const targetForDelete = ref(null);

const productPicker = ref('');

async function load() {
    loading.value = true;
    try {
        const [offRes, prodRes] = await Promise.all([
            api.get('/admin/offers'),
            api.get('/admin/products', { params: { per_page: 200 } }),
        ]);
        offers.value = offRes.data;
        products.value = prodRes.data.data;
    } finally {
        loading.value = false;
    }
}

function openCreate() {
    form.value = { ...blank, items: [] };
    errors.value = {};
    modalOpen.value = true;
}

function openEdit(o) {
    form.value = {
        id: o.id,
        title: o.title,
        description: o.description || '',
        image: o.image || '',
        price: o.price,
        original_price: o.original_price || '',
        items: (o.items || []).map((i) => ({ id: i.id, quantity: i.quantity })),
        is_active: !!o.is_active,
        sort_order: o.sort_order || 0,
        starts_at: o.starts_at ? o.starts_at.substring(0, 16) : '',
        ends_at: o.ends_at ? o.ends_at.substring(0, 16) : '',
    };
    errors.value = {};
    modalOpen.value = true;
}

function addProductLine() {
    if (!productPicker.value) return;
    const id = Number(productPicker.value);
    if (form.value.items.some((i) => i.id === id)) {
        productPicker.value = '';
        return;
    }
    form.value.items.push({ id, quantity: 1 });
    productPicker.value = '';
}

function removeItem(idx) {
    form.value.items.splice(idx, 1);
}

function productName(id) {
    return products.value.find((p) => p.id === id)?.name || `#${id}`;
}

async function save() {
    saving.value = true;
    errors.value = {};
    try {
        const payload = {
            title: form.value.title,
            description: form.value.description || null,
            image: form.value.image || null,
            price: Number(form.value.price),
            original_price: form.value.original_price ? Number(form.value.original_price) : null,
            items: form.value.items,
            is_active: form.value.is_active,
            sort_order: Number(form.value.sort_order) || 0,
            starts_at: form.value.starts_at || null,
            ends_at: form.value.ends_at || null,
        };
        if (form.value.id) {
            await api.put(`/admin/offers/${form.value.id}`, payload);
            toast.success(t('offers.updated'));
        } else {
            await api.post('/admin/offers', payload);
            toast.success(t('offers.created'));
        }
        modalOpen.value = false;
        await load();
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

function askDelete(o) {
    targetForDelete.value = o;
    confirmOpen.value = true;
}

async function confirmDelete() {
    if (!targetForDelete.value) return;
    try {
        await api.delete(`/admin/offers/${targetForDelete.value.id}`);
        toast.success(t('offers.deleted'));
        confirmOpen.value = false;
        await load();
    } catch (e) {
        toast.error(e?.response?.data?.message || 'Delete failed');
    }
}

function statusBadge(o) {
    if (!o.is_active) return { class: 'bg-gray-100 text-gray-600', label: t('offers.inactive') };
    if (!o.is_running) {
        const now = new Date();
        if (o.ends_at && new Date(o.ends_at) < now) return { class: 'bg-red-100 text-red-700', label: t('offers.ended') };
        return { class: 'bg-blue-100 text-blue-700', label: t('offers.scheduled') };
    }
    return { class: 'bg-emerald-100 text-emerald-700', label: t('offers.running') };
}

function discountPct(o) {
    if (!o.original_price || Number(o.original_price) <= Number(o.price)) return null;
    return Math.round((1 - (Number(o.price) / Number(o.original_price))) * 100);
}

const subtitleText = computed(() => t('offers.adminDesc', { n: offers.value.length }));

onMounted(load);
</script>

<template>
    <div>
        <div class="flex items-end justify-between flex-wrap gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-2">
                    <Icon name="sparkles" :size="22" class="text-brand-500" />
                    {{ t('offers.adminTitle') }}
                </h1>
                <p class="text-gray-500 text-sm mt-1">{{ subtitleText }}</p>
            </div>
            <button class="btn-primary text-sm" @click="openCreate">
                <Icon name="plus" :size="16" /> {{ t('offers.new') }}
            </button>
        </div>

        <div class="card overflow-hidden">
            <div v-if="loading" class="divide-y divide-gray-50">
                <div v-for="n in 3" :key="n" class="p-4 flex items-center gap-3">
                    <div class="skeleton w-14 h-14 rounded-lg"></div>
                    <div class="flex-1">
                        <div class="skeleton h-4 w-48 mb-2"></div>
                        <div class="skeleton h-3 w-24"></div>
                    </div>
                </div>
            </div>

            <div v-else-if="offers.length === 0" class="px-6 py-16 text-center">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-gray-100 text-gray-400 mb-3">
                    <Icon name="sparkles" :size="28" />
                </div>
                <h3 class="font-semibold text-gray-900">{{ t('offers.empty') }}</h3>
                <p class="text-sm text-gray-500 mt-1 mb-4">{{ t('offers.emptyDesc') }}</p>
                <button class="btn-primary text-sm" @click="openCreate">
                    <Icon name="plus" :size="16" /> {{ t('offers.new') }}
                </button>
            </div>

            <table v-else class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-start px-5 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('offers.thTitle') }}</th>
                        <th class="text-start px-5 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('offers.thPrice') }}</th>
                        <th class="text-start px-5 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('offers.thItems') }}</th>
                        <th class="text-start px-5 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('offers.thStatus') }}</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <tr v-for="o in offers" :key="o.id" class="hover:bg-gray-50/70 transition">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-14 h-14 rounded-lg bg-gray-100 overflow-hidden shrink-0 relative">
                                    <img v-if="o.image_url" :src="o.image_url" class="w-full h-full object-cover" />
                                    <Icon v-else name="image" :size="20" class="absolute inset-0 m-auto text-gray-300" />
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">{{ o.title }}</p>
                                    <p v-if="o.description" class="text-xs text-gray-500 truncate max-w-xs">{{ o.description }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-baseline gap-2">
                                <span class="font-bold text-gray-900 tabular-nums">{{ Number(o.price).toFixed(2) }}</span>
                                <span v-if="o.original_price" class="text-xs text-gray-400 line-through tabular-nums">{{ Number(o.original_price).toFixed(2) }}</span>
                                <span v-if="discountPct(o)" class="badge bg-red-100 text-red-700">{{ t('offers.discount', { n: discountPct(o) }) }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-sm text-gray-600">
                            <span class="badge bg-gray-100 text-gray-700">
                                <Icon name="box" :size="11" />
                                {{ (o.items || []).reduce((s, i) => s + (i.quantity || 0), 0) }}
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <span :class="['badge', statusBadge(o).class]">{{ statusBadge(o).label }}</span>
                        </td>
                        <td class="px-5 py-3 text-end whitespace-nowrap">
                            <button class="btn-icon !w-8 !h-8 text-gray-500 hover:text-brand-600" @click="openEdit(o)" :title="t('common.edit')">
                                <Icon name="edit" :size="16" />
                            </button>
                            <button class="btn-icon !w-8 !h-8 text-gray-500 hover:text-red-600" @click="askDelete(o)" :title="t('common.delete')">
                                <Icon name="trash" :size="16" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Create/Edit Modal -->
        <Modal :open="modalOpen" :title="form.id ? t('offers.modalEdit') : t('offers.modalNew')" size="lg" @close="modalOpen = false">
            <form @submit.prevent="save" class="space-y-4">
                <!-- Image -->
                <div>
                    <label class="field-label">{{ t('offers.fImage') }}</label>
                    <p class="text-xs text-gray-500 mb-2">{{ t('offers.fImageHint') }}</p>
                    <ImageUploader v-model="form.image" folder="offers" aspect="aspect-square max-w-xs" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="field-label">{{ t('offers.fTitle') }} <span class="text-red-500">*</span></label>
                        <input v-model="form.title" required class="input" />
                        <p v-if="errors.title" class="text-xs text-red-600 mt-1">{{ errors.title[0] }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="field-label">{{ t('offers.fDescription') }}</label>
                        <textarea v-model="form.description" rows="2" class="input"></textarea>
                    </div>
                    <div>
                        <label class="field-label">{{ t('offers.fPrice') }} <span class="text-red-500">*</span></label>
                        <input v-model="form.price" type="number" step="0.01" min="0" required class="input" />
                        <p v-if="errors.price" class="text-xs text-red-600 mt-1">{{ errors.price[0] }}</p>
                    </div>
                    <div>
                        <label class="field-label">{{ t('offers.fOriginalPrice') }}</label>
                        <input v-model="form.original_price" type="number" step="0.01" min="0" class="input" />
                    </div>
                </div>

                <!-- Product picker -->
                <div>
                    <label class="field-label">{{ t('offers.fItems') }} <span class="text-red-500">*</span></label>
                    <div class="flex gap-2">
                        <select v-model="productPicker" class="input flex-1">
                            <option value="">{{ t('products.fSelect') }}</option>
                            <option v-for="p in products" :key="p.id" :value="p.id">
                                {{ p.name }} ({{ Number(p.price).toFixed(2) }} {{ t('common.currency') }})
                            </option>
                        </select>
                        <button type="button" class="btn-ghost text-sm shrink-0" @click="addProductLine">
                            <Icon name="plus" :size="14" /> {{ t('offers.fItemsAdd') }}
                        </button>
                    </div>

                    <div v-if="form.items.length === 0" class="mt-3 px-4 py-3 bg-gray-50 rounded-lg text-center text-sm text-gray-500">
                        {{ t('offers.fItemsEmpty') }}
                    </div>
                    <ul v-else class="mt-3 space-y-2">
                        <li
                            v-for="(item, idx) in form.items" :key="item.id"
                            class="flex items-center gap-3 bg-gray-50 rounded-lg p-2.5"
                        >
                            <Icon name="box" :size="16" class="text-gray-400 shrink-0" />
                            <span class="flex-1 text-sm font-medium text-gray-900 truncate">{{ productName(item.id) }}</span>
                            <label class="text-xs text-gray-500">{{ t('offers.fItemQuantity') }}</label>
                            <input
                                v-model.number="item.quantity"
                                type="number" min="1" max="100"
                                class="w-16 border border-gray-200 rounded px-2 py-1 text-sm text-center"
                            />
                            <button
                                type="button"
                                class="btn-icon !w-7 !h-7 text-gray-400 hover:text-red-600"
                                @click="removeItem(idx)"
                            >
                                <Icon name="trash" :size="14" />
                            </button>
                        </li>
                    </ul>
                    <p v-if="errors.items" class="text-xs text-red-600 mt-1">{{ errors.items[0] }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="field-label">{{ t('offers.fStartsAt') }}</label>
                        <input v-model="form.starts_at" type="datetime-local" class="input" />
                    </div>
                    <div>
                        <label class="field-label">{{ t('offers.fEndsAt') }}</label>
                        <input v-model="form.ends_at" type="datetime-local" class="input" />
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded text-brand-500 focus:ring-brand-500" />
                        <span class="text-sm text-gray-700">{{ t('offers.fActive') }}</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <label class="text-sm text-gray-600">{{ t('offers.fSortOrder') }}</label>
                        <input v-model="form.sort_order" type="number" min="0" class="w-20 border border-gray-200 rounded px-2 py-1 text-sm" />
                    </div>
                </div>
            </form>
            <template #footer>
                <button class="btn-ghost text-sm" @click="modalOpen = false">{{ t('common.cancel') }}</button>
                <button class="btn-primary text-sm" :disabled="saving" @click="save">
                    <Icon :name="saving ? 'refresh' : 'check'" :size="14" :class="{ 'animate-spin': saving }" />
                    {{ saving ? t('common.saving') : t('common.save') }}
                </button>
            </template>
        </Modal>

        <!-- Delete confirm -->
        <Modal :open="confirmOpen" :title="t('offers.deleteTitle')" size="sm" @close="confirmOpen = false">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                    <Icon name="alert" :size="20" />
                </div>
                <p class="text-gray-600 text-sm pt-1">
                    {{ t('offers.deleteConfirm', { name: targetForDelete?.title || '' }) }}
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
