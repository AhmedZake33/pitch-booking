<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useI18n } from '@/i18n';

const props = defineProps({
    pitches: { type: Array, required: true },
    bookings: { type: Object, required: true },
    stats: { type: Object, required: true },
});

const { t, n, money } = useI18n();

const cards = computed(() => [
    { key: 'pitches', value: n(props.stats.pitches), tone: 'dark' },
    { key: 'bookings_this_month', value: n(props.stats.bookings_this_month), tone: 'light' },
    { key: 'revenue_this_month', value: money(props.stats.revenue_this_month_cents), tone: 'light' },
]);
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('owner.dashboard')" />

        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="eyebrow">{{ t('brand') }}</p>
                    <h2 class="page-title mt-1">{{ t('owner.dashboard') }}</h2>
                </div>
                <div class="flex gap-2">
                    <Link :href="route('owner.stats')" class="btn btn-secondary btn-sm">
                        {{ t('owner.stats') }}
                    </Link>
                    <Link :href="route('owner.pitches.create')" class="btn btn-primary btn-sm">
                        {{ t('owner.new_pitch') }}
                    </Link>
                </div>
            </div>
        </template>

        <FlashMessage />

        <div class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-3">
                <StatCard
                    v-for="card in cards"
                    :key="card.key"
                    :label="t(`owner.${card.key}`)"
                    :value="card.value"
                    :tone="card.tone"
                />
            </div>

            <section class="card overflow-hidden">
                <h3 class="section-title border-b border-slate-100 px-5 py-4">{{ t('owner.my_pitches') }}</h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.columns.name') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.columns.city') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.columns.slots') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.columns.price_per_hour') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.columns.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="pitch in pitches" :key="pitch.id" class="table-row">
                                <td class="px-5 py-3 font-medium text-slate-900">
                                    <Link :href="route('pitches.show', pitch.slug)" class="hover:text-pitch-800 hover:underline">
                                        {{ pitch.name }}
                                    </Link>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ pitch.city }}</td>
                                <td class="px-5 py-3 text-slate-600"><bdi>{{ n(pitch.slots_count) }}</bdi></td>
                                <td class="px-5 py-3 text-slate-600">
                                    <bdi>{{ money(pitch.price_per_hour_cents, pitch.currency) }}</bdi>
                                </td>
                                <td class="px-5 py-3">
                                    <StatusBadge :status="pitch.is_active ? 'live' : 'paused'" />
                                </td>
                            </tr>
                            <tr v-if="pitches.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500">
                                    {{ t('owner.empty_pitches') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="section-title">{{ t('owner.latest_bookings') }}</h3>
                    <Link :href="route('owner.stats')" class="text-xs font-semibold text-pitch-700 hover:underline">
                        {{ t('owner.stats') }}
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.booking_columns.reference') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.booking_columns.pitch') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.booking_columns.slots') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.booking_columns.status') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('owner.booking_columns.total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="booking in bookings.data" :key="booking.id" class="table-row">
                                <td class="num px-5 py-3 text-xs text-slate-500">{{ booking.reference }}</td>
                                <td class="px-5 py-3 font-medium text-slate-900">{{ booking.pitch.name }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    <span v-for="slot in booking.slots" :key="slot.id" class="me-2 inline-block text-xs">
                                        <bdi>{{ slot.date_local }} {{ slot.starts_at_local }}</bdi>
                                    </span>
                                </td>
                                <td class="px-5 py-3"><StatusBadge :status="booking.status" /></td>
                                <td class="px-5 py-3 font-semibold text-slate-900">
                                    <bdi>{{ money(booking.total.cents, booking.currency) }}</bdi>
                                </td>
                            </tr>
                            <tr v-if="bookings.data.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500">
                                    {{ t('owner.empty_bookings') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
