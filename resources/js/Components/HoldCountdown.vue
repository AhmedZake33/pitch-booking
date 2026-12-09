<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Counts down to the moment a pending booking releases its slots.
 *
 * Exposes `label` (mm:ss, Latin digits) and `active` through a scoped slot so
 * the page decides what to show while the hold lasts and what to show after.
 */
const props = defineProps({
    expiresAt: { type: String, default: null },
});

const now = ref(Date.now());
let timer = null;

const remaining = computed(() => {
    const end = Date.parse(props.expiresAt ?? '');
    return Number.isNaN(end) ? 0 : Math.max(0, end - now.value);
});

const active = computed(() => remaining.value > 0);

const label = computed(() => {
    const total = Math.floor(remaining.value / 1000);
    const minutes = String(Math.floor(total / 60)).padStart(2, '0');
    const seconds = String(total % 60).padStart(2, '0');
    return `${minutes}:${seconds}`;
});

onMounted(() => {
    timer = setInterval(() => {
        now.value = Date.now();
    }, 1000);
});

onBeforeUnmount(() => {
    if (timer) {
        clearInterval(timer);
    }
});
</script>

<template>
    <slot :label="label" :active="active" />
</template>
