<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button :type="type" class="btn border-transparent bg-red-600 text-white hover:bg-red-500 focus-visible:ring-red-500 active:bg-red-700">
        <slot />
    </button>
</template>
