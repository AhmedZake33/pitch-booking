<script setup>
import { computed } from 'vue';
import { useI18n } from '@/i18n';

const props = defineProps({
    status: {
        type: String,
        required: true,
    },
});

const { t } = useI18n();

const classes = computed(
    () =>
        ({
            pending: 'badge badge-warn',
            confirmed: 'badge badge-live',
            cancelled: 'badge badge-muted',
            expired: 'badge badge-danger',
            paid: 'badge badge-live',
            failed: 'badge badge-danger',
            refunded: 'badge badge-muted',
            live: 'badge badge-live',
            paused: 'badge badge-muted',
            available: 'badge badge-live',
            booked: 'badge badge-muted',
            blocked: 'badge badge-danger',
        })[props.status] ?? 'badge badge-muted',
);
</script>

<template>
    <span :class="classes">{{ t(`status.${status}`) }}</span>
</template>
