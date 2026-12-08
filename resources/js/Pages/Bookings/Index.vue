<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FlashMessage from '@/Components/FlashMessage.vue';

defineProps({
    bookings: { type: Object, required: true },
});

const badge = {
    pending: 'bg-amber-100 text-amber-800',
    confirmed: 'bg-emerald-100 text-emerald-800',
    cancelled: 'bg-slate-200 text-slate-600',
    expired: 'bg-red-100 text-red-700',
};

function cancel(booking) {
    if (confirm(`Cancel booking ${booking.reference}?`)) {
        router.delete(route('bookings.cancel', booking.reference), { preserveScroll: true });
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="My bookings" />

        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">My bookings</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                <FlashMessage />

                <p v-if="bookings.data.length === 0" class="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-500">
                    No bookings yet. <Link :href="route('home')" class="font-medium text-slate-900 underline">Find a pitch</Link>.
                </p>

                <article
                    v-for="booking in bookings.data"
                    :key="booking.id"
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-mono text-slate-500">{{ booking.reference }}</p>
                            <h3 class="mt-1 text-lg font-semibold text-slate-900">
                                <Link :href="route('pitches.show', booking.pitch.slug)" class="hover:underline">
                                    {{ booking.pitch.name }}
                                </Link>
                            </h3>
                            <p class="text-sm text-slate-500">{{ booking.pitch.city }}</p>
                        </div>

                        <div class="text-right">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="badge[booking.status]">
                                {{ booking.status }}
                            </span>
                            <p class="mt-2 text-lg font-semibold text-slate-900">{{ booking.total.formatted }}</p>
                        </div>
                    </div>

                    <ul class="mt-3 flex flex-wrap gap-2 text-sm text-slate-700">
                        <li v-for="slot in booking.slots" :key="slot.id" class="rounded-md bg-slate-100 px-2 py-1">
                            {{ slot.date_local }} · {{ slot.starts_at_local }}–{{ slot.ends_at_local }}
                        </li>
                    </ul>

                    <p v-if="booking.notes" class="mt-3 text-sm text-slate-600">“{{ booking.notes }}”</p>

                    <div class="mt-4 flex items-center justify-between">
                        <p class="text-xs text-slate-500">
                            <span v-if="booking.payments?.length">
                                Payment: {{ booking.payments[0].status }} · {{ booking.payments[0].amount }}
                            </span>
                            <span v-else>No payment recorded yet.</span>
                        </p>

                        <button
                            v-if="['pending', 'confirmed'].includes(booking.status)"
                            type="button"
                            class="rounded-md border border-red-200 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50"
                            @click="cancel(booking)"
                        >
                            Cancel
                        </button>
                    </div>
                </article>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
