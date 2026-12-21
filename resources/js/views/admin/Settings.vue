<script setup>
import { ref, reactive, onMounted } from 'vue';
import api from '../../api';
import Icon from '../../components/Icon.vue';
import { useToastStore } from '../../stores/toast';
import { useT } from '../../composables/useT';

const { t } = useT();
const toast = useToastStore();

const form = reactive({
    whatsapp_number: '',
    facebook_url: '',
    instagram_url: '',
});
const errors = ref({});
const loading = ref(true);
const saving = ref(false);

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/settings');
        form.whatsapp_number = data.whatsapp_number || '';
        form.facebook_url = data.facebook_url || '';
        form.instagram_url = data.instagram_url || '';
    } catch {
        toast.error(t('settings.loadFailed'));
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    errors.value = {};
    try {
        const { data } = await api.put('/admin/settings', { ...form });
        form.whatsapp_number = data.whatsapp_number || '';
        form.facebook_url = data.facebook_url || '';
        form.instagram_url = data.instagram_url || '';
        toast.success(t('settings.saved'));
    } catch (e) {
        if (e?.response?.status === 422) {
            errors.value = e.response.data.errors || {};
        } else {
            toast.error(t('settings.saveFailed'));
        }
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="max-w-2xl">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">{{ t('settings.title') }}</h1>
            <p class="text-gray-500 text-sm mt-0.5">{{ t('settings.subtitle') }}</p>
        </div>

        <form class="space-y-6" @submit.prevent="save">
            <!-- Contact / WhatsApp -->
            <div class="card p-5 sm:p-6">
                <div class="flex items-center gap-2 mb-5">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-emerald-500 text-white shadow-md">
                        <Icon name="whatsapp" :size="18" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-gray-900">{{ t('settings.contactTitle') }}</h2>
                        <p class="text-xs text-gray-500">{{ t('settings.contactDesc') }}</p>
                    </div>
                </div>

                <label class="field-label">{{ t('settings.whatsapp') }}</label>
                <div class="relative">
                    <span class="absolute top-1/2 -translate-y-1/2 icon-input-left text-emerald-600 pointer-events-none">
                        <Icon name="whatsapp" :size="18" />
                    </span>
                    <input
                        v-model="form.whatsapp_number"
                        type="tel"
                        inputmode="tel"
                        dir="ltr"
                        placeholder="+212612345678"
                        class="input input-with-icon"
                        :class="{ 'border-red-400 focus:ring-red-400': errors.whatsapp_number }"
                    />
                </div>
                <p v-if="errors.whatsapp_number" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                    <Icon name="xCircle" :size="12" /> {{ errors.whatsapp_number[0] }}
                </p>
                <p class="text-xs text-gray-400 mt-1.5">{{ t('settings.whatsappHint') }}</p>
            </div>

            <!-- Social links -->
            <div class="card p-5 sm:p-6">
                <div class="flex items-center gap-2 mb-5">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-grape-500 text-white shadow-md">
                        <Icon name="sparkles" :size="18" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-gray-900">{{ t('settings.socialTitle') }}</h2>
                        <p class="text-xs text-gray-500">{{ t('settings.socialDesc') }}</p>
                    </div>
                </div>

                <div class="space-y-5">
                <!-- Facebook -->
                <div>
                    <label class="field-label">{{ t('settings.facebook') }}</label>
                    <div class="relative">
                        <span class="absolute top-1/2 -translate-y-1/2 icon-input-left text-[#1877F2] pointer-events-none">
                            <Icon name="facebook" :size="18" />
                        </span>
                        <input
                            v-model="form.facebook_url"
                            type="url"
                            inputmode="url"
                            dir="ltr"
                            placeholder="https://facebook.com/your-page"
                            class="input input-with-icon"
                            :class="{ 'border-red-400 focus:ring-red-400': errors.facebook_url }"
                        />
                    </div>
                    <p v-if="errors.facebook_url" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.facebook_url[0] }}
                    </p>
                </div>

                <!-- Instagram -->
                <div>
                    <label class="field-label">{{ t('settings.instagram') }}</label>
                    <div class="relative">
                        <span class="absolute top-1/2 -translate-y-1/2 icon-input-left text-[#d62976] pointer-events-none">
                            <Icon name="instagram" :size="18" />
                        </span>
                        <input
                            v-model="form.instagram_url"
                            type="url"
                            inputmode="url"
                            dir="ltr"
                            placeholder="https://instagram.com/your-handle"
                            class="input input-with-icon"
                            :class="{ 'border-red-400 focus:ring-red-400': errors.instagram_url }"
                        />
                    </div>
                    <p v-if="errors.instagram_url" class="text-xs text-red-600 mt-1 flex items-center gap-1">
                        <Icon name="xCircle" :size="12" /> {{ errors.instagram_url[0] }}
                    </p>
                </div>

                    <p class="text-xs text-gray-400">{{ t('settings.hint') }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="btn-primary" :disabled="saving || loading">
                    <Icon :name="saving ? 'refresh' : 'check'" :size="16" :class="{ 'animate-spin': saving }" />
                    {{ saving ? t('common.saving') : t('common.save') }}
                </button>
            </div>
        </form>
    </div>
</template>
