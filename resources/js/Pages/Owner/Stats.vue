<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    overview: { type: Object, required: true },
});

const maxTrend = computed(() => Math.max(1, ...props.overview.trend.map((bucket) => bucket.revenue_cents)));

const money = (cents) => (cents / 100).toFixed(2);

function changeLabel(change) {
    if (change === null) return 'new';
    if (change === 0) return '0%';
    return `${change > 0 ? '+' : ''}${change}%`;
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Stats" />

        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Stats</h2>
                <div class="flex gap-2 text-sm">
                    <Link
                        :href="route('owner.stats', { period: 'day' })"
                        class="rounded-md px-3 py-1.5 font-medium"
                        :class="overview.period === 'day' ? 'bg-slate-900 text-white' : 'border border-slate-300 bg-white text-slate-700'"
                    >
                        Today
                    </Link>
                    <Link
                        :href="route('owner.stats', { period: 'month' })"
                        class="rounded-md px-3 py-1.5 font-medium"
                        :class="overview.period === 'month' ? 'bg-slate-900 text-white' : 'border border-slate-300 bg-white text-slate-700'"
                    >
                        This month
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 sm:px-6 lg:px-8">
                <div class="grid gap-4 sm:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Bookings</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ overview.totals.bookings }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Revenue</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ money(overview.totals.revenue_cents) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Occupancy</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ Math.round(overview.totals.occupancy * 100) }}%</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Booked slots</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">
                            {{ overview.totals.booked_slots }}<span class="text-base font-medium text-slate-400">/{{ overview.totals.total_slots }}</span>
                        </p>
                    </div>
                </div>

                <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <h3 class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-700">
                        Per pitch · {{ overview.period === 'day' ? 'today' : 'this month' }} vs previous
                    </h3>
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-2">Pitch</th>
                                <th class="px-5 py-2">Bookings</th>
                                <th class="px-5 py-2">Revenue</th>
                                <th class="px-5 py-2">Occupancy</th>
                                <th class="px-5 py-2">vs previous</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in overview.pitches" :key="row.pitch.id" class="border-t border-slate-100">
                                <td class="px-5 py-3 font-medium text-slate-900">
                                    {{ row.pitch.name }}
                                    <span class="block text-xs font-normal text-slate-500">{{ row.pitch.city }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-700">{{ row.current.bookings }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ money(row.current.revenue_cents) }} {{ row.pitch.currency }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ Math.round(row.current.occupancy * 100) }}%</td>
                                <td class="px-5 py-3">
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-medium"
                                        :class="{
                                            'bg-emerald-100 text-emerald-800': row.change.revenue_cents > 0,
                                            'bg-red-100 text-red-700': row.change.revenue_cents < 0,
                                            'bg-slate-100 text-slate-600': !row.change.revenue_cents,
                                        }"
                                    >
                                        {{ changeLabel(row.change.revenue_cents) }} revenue
                                    </span>
                                    <span class="ml-2 text-xs text-slate-500">prev {{ money(row.previous.revenue_cents) }}</span>
                                </td>
                            </tr>
                            <tr v-if="overview.pitches.length === 0">
                                <td colspan="5" class="px-5 py-8 text-center text-slate-500">No pitches yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-700">
                        Revenue trend ({{ overview.period === 'day' ? 'last 14 days' : 'last 6 months' }}, {{ overview.timezone }})
                    </h3>
                    <div class="mt-4 flex h-40 items-end gap-1">
                        <div
                            v-for="bucket in overview.trend"
                            :key="bucket.period"
                            class="group relative flex-1 rounded-t bg-slate-800/80 hover:bg-slate-900"
                            :style="{ height: Math.max(2, (bucket.revenue_cents / maxTrend) * 100) + '%' }"
                            :title="`${bucket.period}: ${money(bucket.revenue_cents)} · ${bucket.bookings} bookings`"
                        />
                    </div>
                    <div class="mt-2 flex justify-between text-xs text-slate-400">
                        <span>{{ overview.trend[0]?.period }}</span>
                        <span>{{ overview.trend[overview.trend.length - 1]?.period }}</span>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
