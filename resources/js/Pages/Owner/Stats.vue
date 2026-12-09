<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import { useI18n } from '@/i18n';

const props = defineProps({
    overview: { type: Object, required: true },
});

const { t, n, money, percent } = useI18n();

const maxTrend = computed(() => Math.max(1, ...props.overview.trend.map((bucket) => bucket.revenue_cents)));

const periodLabel = computed(() => t(`stats.period.${props.overview.period}`));
const rangeLabel = computed(() =>
    props.overview.period === 'day' ? t('stats.range_day') : t('stats.range_month'),
);

const cards = computed(() => [
    { key: 'bookings', value: n(props.overview.totals.bookings), tone: 'dark' },
    { key: 'revenue', value: money(props.overview.totals.revenue_cents), tone: 'light' },
    { key: 'occupancy', value: percent(props.overview.totals.occupancy), tone: 'light' },
    {
        key: 'booked_slots',
        value: t('stats.slots_of', {
            booked: n(props.overview.totals.booked_slots),
            total: n(props.overview.totals.total_slots),
        }),
        tone: 'light',
    },
]);

function changeLabel(change) {
    if (change === 0) return percent(0);
    return `${change > 0 ? '+' : ''}${n(change)}%`;
}

function changeTone(change) {
    if (change > 0) return 'badge badge-live';
    if (change < 0) return 'badge badge-danger';
    return 'badge badge-muted';
}
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('stats.title')" />

        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="eyebrow">{{ t('brand') }}</p>
                    <h2 class="page-title mt-1">{{ t('stats.title') }}</h2>
                </div>

                <div class="flex gap-2 text-sm">
                    <Link
                        :href="route('owner.stats', { period: 'day' })"
                        class="btn btn-sm"
                        :class="overview.period === 'day' ? 'btn-primary' : 'btn-secondary'"
                    >
                        {{ t('stats.today') }}
                    </Link>
                    <Link
                        :href="route('owner.stats', { period: 'month' })"
                        class="btn btn-sm"
                        :class="overview.period === 'month' ? 'btn-primary' : 'btn-secondary'"
                    >
                        {{ t('stats.this_month') }}
                    </Link>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    v-for="card in cards"
                    :key="card.key"
                    :label="t(`stats.${card.key}`)"
                    :value="card.value"
                    :tone="card.tone"
                />
            </div>

            <section class="card overflow-hidden">
                <h3 class="section-title border-b border-slate-100 px-5 py-4">
                    {{ t('stats.per_pitch', { period: periodLabel }) }}
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('stats.columns.pitch') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('stats.columns.bookings') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('stats.columns.revenue') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('stats.columns.occupancy') }}</th>
                                <th class="px-5 py-2.5 text-start font-semibold">{{ t('stats.columns.change') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in overview.pitches" :key="row.pitch.id" class="table-row">
                                <td class="px-5 py-3 font-medium text-slate-900">
                                    {{ row.pitch.name }}
                                    <span class="block text-xs font-normal text-slate-500">{{ row.pitch.city }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-700"><bdi>{{ n(row.current.bookings) }}</bdi></td>
                                <td class="px-5 py-3 text-slate-700">
                                    <bdi>{{ money(row.current.revenue_cents, row.pitch.currency) }}</bdi>
                                </td>
                                <td class="px-5 py-3 text-slate-700">
                                    <div class="flex items-center gap-2">
                                        <span class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100">
                                            <span
                                                class="block h-full rounded-full bg-pitch-600"
                                                :style="{ width: `${Math.min(100, Math.round(row.current.occupancy * 100))}%` }"
                                            />
                                        </span>
                                        <bdi>{{ percent(row.current.occupancy) }}</bdi>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <span
                                        v-if="row.change.revenue_cents === null"
                                        class="badge badge-muted"
                                    >
                                        {{ t('stats.new') }}
                                    </span>
                                    <span v-else :class="changeTone(row.change.revenue_cents)">
                                        <bdi>{{ changeLabel(row.change.revenue_cents) }}</bdi>
                                        {{ t('stats.revenue') }}
                                    </span>
                                    <span class="ms-2 text-xs text-slate-500">
                                        {{ t('stats.prev', { value: money(row.previous.revenue_cents, row.pitch.currency) }) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="overview.pitches.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500">{{ t('stats.empty') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card card-pad">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="section-title">{{ t('stats.trend', { range: rangeLabel, timezone: overview.timezone }) }}</h3>
                    <p class="muted">{{ t(`stats.period.${overview.period}`) }}</p>
                </div>

                <div class="mt-6 flex h-44 items-end gap-1.5">
                    <div
                        v-for="bucket in overview.trend"
                        :key="bucket.period"
                        class="group relative flex-1 rounded-t-md bg-pitch-700/85 transition hover:bg-pitch-900"
                        :style="{ height: `${Math.max(2, (bucket.revenue_cents / maxTrend) * 100)}%` }"
                        :title="`${bucket.period}: ${money(bucket.revenue_cents)} · ${n(bucket.bookings)}`"
                    >
                        <span
                            class="pointer-events-none absolute -top-7 start-1/2 hidden -translate-x-1/2 whitespace-nowrap rounded bg-slate-900 px-1.5 py-0.5 text-[10px] font-medium text-white group-hover:block rtl:translate-x-1/2"
                        >
                            <bdi>{{ money(bucket.revenue_cents) }}</bdi>
                        </span>
                    </div>
                </div>

                <div class="mt-2 flex justify-between text-xs text-slate-400">
                    <span class="num">{{ overview.trend[0]?.period }}</span>
                    <span class="num">{{ overview.trend[overview.trend.length - 1]?.period }}</span>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
