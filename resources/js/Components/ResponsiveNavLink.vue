<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
    },
});

const classes = computed(() =>
    props.active
        ? 'block w-full border-s-2 border-pitch-600 bg-pitch-50 px-3 py-2 text-start text-sm font-semibold text-pitch-800'
        : 'block w-full border-s-2 border-transparent px-3 py-2 text-start text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
