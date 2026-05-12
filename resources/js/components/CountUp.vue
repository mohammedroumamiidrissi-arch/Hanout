<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    value: { type: Number, default: 0 },
    duration: { type: Number, default: 800 },
});

const display = ref(0);
let raf = null;

function animate(from, to) {
    cancelAnimationFrame(raf);
    const start = performance.now();
    const tick = (now) => {
        const t = Math.min(1, (now - start) / props.duration);
        const eased = 1 - Math.pow(1 - t, 3);
        display.value = Math.round(from + (to - from) * eased);
        if (t < 1) raf = requestAnimationFrame(tick);
    };
    raf = requestAnimationFrame(tick);
}

watch(
    () => props.value,
    (next, prev) => animate(prev || 0, next),
    { immediate: true }
);
</script>

<template>
    <span class="tabular-nums">{{ display.toLocaleString() }}</span>
</template>
