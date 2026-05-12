<script setup>
import { ref, computed } from 'vue';
import api from '../../api';
import Icon from '../Icon.vue';
import { useT } from '../../composables/useT';
import { useToastStore } from '../../stores/toast';

const props = defineProps({
    modelValue: { type: String, default: '' },
    folder: { type: String, default: 'products' }, // products | categories | offers
    aspect: { type: String, default: 'aspect-video' }, // tailwind class
});
const emit = defineEmits(['update:modelValue']);

const { t } = useT();
const toast = useToastStore();

const uploading = ref(false);
const dragOver = ref(false);
const inputRef = ref(null);
const localPreview = ref(null); // dataURL while uploading
const error = ref('');

const previewUrl = computed(() => {
    if (localPreview.value) return localPreview.value;
    const v = props.modelValue;
    if (!v) return null;
    if (/^https?:\/\//i.test(v)) return v;
    return `/storage/${v}`;
});

const hasImage = computed(() => !!previewUrl.value);

function trigger() {
    inputRef.value?.click();
}

async function onFile(e) {
    const file = e.target.files?.[0] || e.dataTransfer?.files?.[0];
    if (!file) return;
    await upload(file);
    if (inputRef.value) inputRef.value.value = '';
}

async function upload(file) {
    error.value = '';

    if (!file.type.startsWith('image/')) {
        error.value = t('upload.invalidType');
        return;
    }
    if (file.size > 4 * 1024 * 1024) {
        error.value = t('upload.tooLarge');
        return;
    }

    // Local preview for instant feedback
    const reader = new FileReader();
    reader.onload = (ev) => { localPreview.value = ev.target.result; };
    reader.readAsDataURL(file);

    const fd = new FormData();
    fd.append('file', file);
    fd.append('folder', props.folder);

    uploading.value = true;
    try {
        const { data } = await api.post('/admin/media/upload', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        emit('update:modelValue', data.path);
        localPreview.value = null;
    } catch (e) {
        error.value = e?.response?.data?.message || t('upload.failed');
        localPreview.value = null;
    } finally {
        uploading.value = false;
    }
}

function clear() {
    emit('update:modelValue', '');
    localPreview.value = null;
    error.value = '';
}

function onDrop(e) {
    e.preventDefault();
    dragOver.value = false;
    onFile(e);
}
</script>

<template>
    <div>
        <input
            ref="inputRef"
            type="file"
            accept="image/jpeg,image/png,image/webp,image/gif"
            class="hidden"
            @change="onFile"
        />

        <div
            v-if="!hasImage"
            @click="trigger"
            @dragover.prevent="dragOver = true"
            @dragleave.prevent="dragOver = false"
            @drop="onDrop"
            :class="[
                'border-2 border-dashed rounded-xl flex flex-col items-center justify-center text-center cursor-pointer transition p-6',
                aspect,
                dragOver
                    ? 'border-brand-500 bg-brand-50'
                    : 'border-gray-300 bg-gray-50 hover:border-brand-400 hover:bg-gray-100',
            ]"
        >
            <div class="w-12 h-12 rounded-full bg-white shadow-sm ring-1 ring-gray-100 flex items-center justify-center mb-2 text-brand-600">
                <Icon name="upload" :size="22" />
            </div>
            <p class="text-sm font-semibold text-gray-900">{{ t('upload.clickToUpload') }}</p>
            <p class="text-xs text-gray-500 mt-0.5">{{ t('upload.orDragDrop') }}</p>
            <p class="text-[10px] text-gray-400 mt-2">{{ t('upload.types') }}</p>
        </div>

        <div v-else :class="['relative group rounded-xl overflow-hidden ring-1 ring-gray-200', aspect]">
            <img :src="previewUrl" class="w-full h-full object-cover" alt="" />
            <div
                v-if="uploading"
                class="absolute inset-0 bg-black/40 flex items-center justify-center text-white"
            >
                <div class="flex items-center gap-2 text-sm font-medium">
                    <Icon name="refresh" :size="18" class="animate-spin" />
                    {{ t('upload.uploading') }}
                </div>
            </div>
            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100">
                <button
                    type="button"
                    @click="trigger"
                    class="inline-flex items-center gap-1 bg-white text-gray-900 px-3 py-1.5 rounded-lg text-sm font-medium shadow"
                >
                    <Icon name="edit" :size="14" /> {{ t('upload.change') }}
                </button>
                <button
                    type="button"
                    @click="clear"
                    class="inline-flex items-center gap-1 bg-red-600 text-white px-3 py-1.5 rounded-lg text-sm font-medium shadow"
                >
                    <Icon name="trash" :size="14" /> {{ t('upload.remove') }}
                </button>
            </div>
        </div>

        <p v-if="error" class="text-xs text-red-600 mt-2 flex items-center gap-1">
            <Icon name="xCircle" :size="12" />
            {{ error }}
        </p>
    </div>
</template>
