<script setup>
defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: String,
        required: true,
    },
    hint: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'light', // light | accent | dark
    },
});

const toneClasses = {
    light: 'card card-pad',
    accent: 'card card-pad border-pitch-200 bg-pitch-50/60',
    dark: 'card card-pad border-transparent bg-pitch-900 text-white',
};
</script>

<template>
    <div :class="toneClasses[tone] ?? toneClasses.light">
        <p class="stat-label" :class="tone === 'dark' ? 'text-pitch-200' : ''">{{ label }}</p>
        <p class="stat-value" :class="tone === 'dark' ? 'text-white' : ''">{{ value }}</p>
        <p v-if="hint" class="mt-1 text-xs" :class="tone === 'dark' ? 'text-pitch-200' : 'text-slate-500'">
            {{ hint }}
        </p>
    </div>
</template>
