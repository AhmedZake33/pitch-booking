<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const success = computed(() => page.props.flash?.success ?? null);
const error = computed(() => page.props.flash?.error ?? page.props.errors?.slots ?? null);
</script>

<template>
    <div
        v-if="success"
        role="status"
        class="mb-4 flex items-start gap-3 rounded-xl border border-pitch-200 bg-pitch-50 px-4 py-3 text-sm text-pitch-900"
    >
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-pitch-600" viewBox="0 0 20 20" fill="currentColor">
            <path
                fill-rule="evenodd"
                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                clip-rule="evenodd"
            />
        </svg>
        <span>{{ success }}</span>
    </div>
    <div
        v-if="error"
        role="alert"
        class="mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
    >
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-500" viewBox="0 0 20 20" fill="currentColor">
            <path
                fill-rule="evenodd"
                d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                clip-rule="evenodd"
            />
        </svg>
        <span>{{ error }}</span>
    </div>
</template>
