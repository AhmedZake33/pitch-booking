<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import { useI18n } from '@/i18n';

const props = defineProps({
    role: { type: String, required: true },
    canManagePitches: { type: Boolean, required: true },
    stats: { type: Object, required: true },
});

const { t, n } = useI18n();

const cards = computed(() => [
    { key: 'upcoming_bookings', value: props.stats.upcoming_bookings, tone: 'dark' },
    { key: 'total_bookings', value: props.stats.total_bookings, tone: 'light' },
    { key: 'my_pitches', value: props.stats.pitches, tone: 'light' },
    { key: 'bookings_on_my_pitches', value: props.stats.bookings_on_my_pitches, tone: 'light' },
]);
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('dashboard.title')" />

        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="eyebrow">{{ t('brand') }}</p>
                    <h2 class="page-title mt-1">{{ t('dashboard.title') }}</h2>
                </div>
                <p class="muted">{{ t('dashboard.signed_in_as', { role: t(`dashboard.role.${role}`) }) }}</p>
            </div>
        </template>

        <div class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    v-for="card in cards"
                    :key="card.key"
                    :label="t(`dashboard.${card.key}`)"
                    :value="n(card.value)"
                    :tone="card.tone"
                />
            </div>

            <section class="card card-pad">
                <h3 class="section-title">{{ t('dashboard.quick_actions') }}</h3>

                <div class="mt-4 flex flex-wrap gap-3">
                    <Link :href="route('home')" class="btn btn-primary">
                        {{ t('dashboard.book_pitch') }}
                    </Link>
                    <Link :href="route('bookings.index')" class="btn btn-secondary">
                        {{ t('nav.my_bookings') }}
                    </Link>
                    <Link v-if="canManagePitches" :href="route('owner.dashboard')" class="btn btn-secondary">
                        {{ t('nav.owner_dashboard') }}
                    </Link>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
