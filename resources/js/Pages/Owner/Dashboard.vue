<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FlashMessage from '@/Components/FlashMessage.vue';

defineProps({
    pitches: { type: Array, required: true },
    bookings: { type: Object, required: true },
    stats: { type: Object, required: true },
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Owner dashboard" />

        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Owner dashboard</h2>
                <div class="flex gap-2">
                    <Link :href="route('owner.stats')" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Stats
                    </Link>
                    <Link :href="route('owner.pitches.create')" class="rounded-md bg-slate-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-slate-700">
                        New pitch
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 sm:px-6 lg:px-8">
                <FlashMessage />

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Pitches</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.pitches }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Bookings this month</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.bookings_this_month }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Revenue this month</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">
                            {{ (stats.revenue_this_month_cents / 100).toFixed(2) }}
                        </p>
                    </div>
                </div>

                <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <h3 class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-700">My pitches</h3>
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-2">Name</th>
                                <th class="px-5 py-2">City</th>
                                <th class="px-5 py-2">Slots</th>
                                <th class="px-5 py-2">Price / hour</th>
                                <th class="px-5 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="pitch in pitches" :key="pitch.id" class="border-t border-slate-100">
                                <td class="px-5 py-3 font-medium text-slate-900">
                                    <Link :href="route('pitches.show', pitch.slug)" class="hover:underline">{{ pitch.name }}</Link>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ pitch.city }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ pitch.slots_count }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ (pitch.price_per_hour_cents / 100).toFixed(2) }} {{ pitch.currency }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="pitch.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'">
                                        {{ pitch.is_active ? 'live' : 'paused' }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="pitches.length === 0">
                                <td colspan="5" class="px-5 py-8 text-center text-slate-500">No pitches yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <h3 class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-700">Latest bookings</h3>
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-2">Reference</th>
                                <th class="px-5 py-2">Pitch</th>
                                <th class="px-5 py-2">Slots</th>
                                <th class="px-5 py-2">Status</th>
                                <th class="px-5 py-2">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="booking in bookings.data" :key="booking.id" class="border-t border-slate-100">
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ booking.reference }}</td>
                                <td class="px-5 py-3 text-slate-900">{{ booking.pitch.name }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    <span v-for="slot in booking.slots" :key="slot.id" class="mr-2">{{ slot.date_local }} {{ slot.starts_at_local }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ booking.status }}</td>
                                <td class="px-5 py-3 text-slate-900">{{ booking.total.formatted }}</td>
                            </tr>
                            <tr v-if="bookings.data.length === 0">
                                <td colspan="5" class="px-5 py-8 text-center text-slate-500">No bookings yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
