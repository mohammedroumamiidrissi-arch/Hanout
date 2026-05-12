<script setup>
import { ref, onMounted } from 'vue';
import api from '../../api';
import Modal from '../../components/admin/Modal.vue';
import Icon from '../../components/Icon.vue';
import ImageUploader from '../../components/admin/ImageUploader.vue';
import { useToastStore } from '../../stores/toast';
import { useT } from '../../composables/useT';

const toast = useToastStore();
const { t } = useT();
const items = ref([]);
const loading = ref(false);

const modalOpen = ref(false);
const confirmOpen = ref(false);
const saving = ref(false);

const blank = { id: null, name: '', slug: '', image: '' };
const form = ref({ ...blank });
const errors = ref({});
const targetForDelete = ref(null);

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/categories');
        items.value = data;
    } finally {
        loading.value = false;
    }
}

function openCreate() {
    form.value = { ...blank };
    errors.value = {};
    modalOpen.value = true;
}

function openEdit(c) {
    form.value = { id: c.id, name: c.name, slug: c.slug, image: c.image || '' };
    errors.value = {};
    modalOpen.value = true;
}

async function save() {
    saving.value = true;
    errors.value = {};
    try {
        const payload = {
            name: form.value.name,
            slug: form.value.slug || null,
            image: form.value.image || null,
        };
        if (form.value.id) {
            await api.put(`/admin/categories/${form.value.id}`, payload);
            toast.success(t('categories.updated'));
        } else {
            await api.post('/admin/categories', payload);
            toast.success(t('categories.created'));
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

function askDelete(c) {
    targetForDelete.value = c;
    confirmOpen.value = true;
}

async function confirmDelete() {
    if (!targetForDelete.value) return;
    try {
        await api.delete(`/admin/categories/${targetForDelete.value.id}`);
        toast.success(t('categories.deleted'));
        confirmOpen.value = false;
        await load();
    } catch (e) {
        toast.error(e?.response?.data?.message || 'Delete failed');
    }
}

onMounted(load);
</script>

<template>
    <div>
        <div class="flex items-end justify-between flex-wrap gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-2">
                    <Icon name="tag" :size="22" class="text-brand-500" />
                    {{ t('categories.title') }}
                </h1>
                <p class="text-gray-500 text-sm mt-1">
                    {{ items.length === 1 ? t('categories.subtitleOne', { n: items.length }) : t('categories.subtitleMany', { n: items.length }) }}
                </p>
            </div>
            <button class="btn-primary text-sm" @click="openCreate">
                <Icon name="plus" :size="16" /> {{ t('categories.new') }}
            </button>
        </div>

        <div class="card overflow-hidden">
            <div v-if="loading" class="divide-y divide-gray-50">
                <div v-for="n in 4" :key="n" class="p-4 flex items-center gap-3">
                    <div class="skeleton w-10 h-10 rounded-lg"></div>
                    <div class="flex-1">
                        <div class="skeleton h-4 w-32 mb-2"></div>
                        <div class="skeleton h-3 w-20"></div>
                    </div>
                    <div class="skeleton h-4 w-12"></div>
                </div>
            </div>

            <div v-else-if="items.length === 0" class="px-6 py-16 text-center">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-gray-100 text-gray-400 mb-3">
                    <Icon name="tag" :size="28" />
                </div>
                <h3 class="font-semibold text-gray-900">{{ t('categories.emptyTitle') }}</h3>
                <p class="text-sm text-gray-500 mt-1 mb-4">{{ t('categories.emptyDesc') }}</p>
                <button class="btn-primary text-sm" @click="openCreate">
                    <Icon name="plus" :size="16" /> {{ t('categories.new') }}
                </button>
            </div>

            <table v-else class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-start px-5 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('categories.thName') }}</th>
                        <th class="text-start px-5 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('categories.thSlug') }}</th>
                        <th class="text-start px-5 py-3 text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ t('categories.thProducts') }}</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <tr v-for="c in items" :key="c.id" class="hover:bg-gray-50/70 transition">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-gray-100 overflow-hidden shrink-0 relative">
                                    <img v-if="c.image_url || c.image" :src="c.image_url || c.image" class="w-full h-full object-cover" />
                                    <Icon v-else name="image" :size="18" class="absolute inset-0 m-auto text-gray-300" />
                                </div>
                                <span class="font-medium text-gray-900">{{ c.name }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-sm text-gray-500 font-mono">{{ c.slug }}</td>
                        <td class="px-5 py-3 text-sm text-gray-700">
                            <span class="badge bg-gray-100 text-gray-700">
                                <Icon name="box" :size="11" />
                                {{ c.products_count ?? 0 }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-end whitespace-nowrap">
                            <button class="btn-icon !w-8 !h-8 text-gray-500 hover:text-brand-600" @click="openEdit(c)" :title="t('common.edit')">
                                <Icon name="edit" :size="16" />
                            </button>
                            <button class="btn-icon !w-8 !h-8 text-gray-500 hover:text-red-600" @click="askDelete(c)" :title="t('common.delete')">
                                <Icon name="trash" :size="16" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Modal :open="modalOpen" :title="form.id ? t('categories.modalEdit') : t('categories.modalNew')" @close="modalOpen = false">
            <form @submit.prevent="save" class="space-y-4">
                <div>
                    <label class="field-label">{{ t('categories.fName') }} <span class="text-red-500">*</span></label>
                    <input v-model="form.name" required type="text" class="input"/>
                    <p v-if="errors.name" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.name[0] }}
                    </p>
                </div>
                <div>
                    <label class="field-label">{{ t('categories.fSlug') }} <span class="text-gray-400 font-normal">{{ t('categories.fSlugAuto') }}</span></label>
                    <input v-model="form.slug" type="text" class="input font-mono text-sm" placeholder="auto"/>
                    <p v-if="errors.slug" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.slug[0] }}
                    </p>
                </div>
                <div>
                    <label class="field-label">{{ t('categories.fImage') }}</label>
                    <ImageUploader v-model="form.image" folder="categories" aspect="aspect-video" />
                    <p v-if="errors.image" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.image[0] }}
                    </p>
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

        <Modal :open="confirmOpen" :title="t('categories.deleteTitle')" size="sm" @close="confirmOpen = false">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                    <Icon name="alert" :size="20" />
                </div>
                <p class="text-gray-600 text-sm pt-1">
                    {{ t('categories.deleteConfirm', { name: targetForDelete?.name || '' }) }}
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
