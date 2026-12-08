<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
    role: { type: String, required: true },
    canManagePitches: { type: Boolean, required: true },
    stats: { type: Object, required: true },
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Dashboard" />

        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Dashboard</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 sm:px-6 lg:px-8">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Upcoming bookings</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.upcoming_bookings }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">All my bookings</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.total_bookings }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">My pitches</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.pitches }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs uppercase tracking-wide text-slate-500">Bookings on my pitches</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.bookings_on_my_pitches }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <Link :href="route('home')" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                        Book a pitch
                    </Link>
                    <Link :href="route('bookings.index')" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        My bookings
                    </Link>
                    <Link
                        v-if="canManagePitches"
                        :href="route('owner.dashboard')"
                        class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Owner dashboard
                    </Link>
                </div>

                <p class="text-sm text-slate-500">Signed in as a {{ role.replace('_', ' ') }}.</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
