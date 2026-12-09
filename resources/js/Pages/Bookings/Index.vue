<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import HoldCountdown from '@/Components/HoldCountdown.vue';
import { useI18n } from '@/i18n';

defineProps({
    bookings: { type: Object, required: true },
    onlinePayment: { type: Boolean, default: false },
});

const { t, money, date } = useI18n();

function cancel(booking) {
    if (confirm(t('booking.cancel_confirm', { reference: booking.reference }))) {
        router.delete(route('bookings.cancel', booking.reference), { preserveScroll: true });
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('booking.my_bookings')" />

        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="eyebrow">{{ t('brand') }}</p>
                    <h2 class="page-title mt-1">{{ t('booking.my_bookings') }}</h2>
                </div>
                <Link :href="route('home')" class="btn btn-primary btn-sm">
                    {{ t('booking.find_pitch') }}
                </Link>
            </div>
        </template>

        <FlashMessage />

        <div class="space-y-4">
            <div v-if="bookings.data.length === 0" class="card p-10 text-center">
                <p class="font-semibold text-slate-900">{{ t('booking.empty_title') }}</p>
                <p class="muted mt-1">{{ t('booking.empty_body') }}</p>
                <Link :href="route('home')" class="btn btn-primary btn-sm mt-4">
                    {{ t('booking.find_pitch') }}
                </Link>
            </div>

            <article v-for="booking in bookings.data" :key="booking.id" class="card card-pad">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="num text-xs font-semibold tracking-wide text-slate-400">{{ booking.reference }}</p>
                        <h3 class="mt-1 text-lg font-semibold text-slate-900">
                            <Link :href="route('pitches.show', booking.pitch.slug)" class="hover:text-pitch-800">
                                {{ booking.pitch.name }}
                            </Link>
                        </h3>
                        <p class="text-sm text-slate-500">{{ booking.pitch.city }}</p>
                    </div>

                    <div class="text-end">
                        <StatusBadge :status="booking.status" />
                        <p class="mt-2 text-lg font-bold text-slate-900">
                            <bdi>{{ money(booking.total.cents, booking.currency) }}</bdi>
                        </p>
                    </div>
                </div>

                <ul class="mt-4 flex flex-wrap gap-2">
                    <li
                        v-for="slot in booking.slots"
                        :key="slot.id"
                        class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700"
                    >
                        <bdi>{{ slot.date_local }} · {{ slot.starts_at_local }}–{{ slot.ends_at_local }}</bdi>
                    </li>
                </ul>

                <p v-if="booking.notes" class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
                    {{ booking.notes }}
                </p>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                    <p class="text-xs text-slate-500">
                        <span v-if="booking.payments?.length">
                            {{ t('booking.payment') }}: {{ t(`status.${booking.payments[0].status}`) }} ·
                            <bdi>{{ money(booking.payments[0].amount_cents ?? booking.total.cents, booking.payments[0].currency ?? booking.currency) }}</bdi>
                        </span>
                        <span v-else>{{ t('booking.no_payment') }}</span>
                    </p>

                    <div class="flex flex-wrap items-center gap-2">
                        <HoldCountdown
                            v-if="booking.status === 'pending' && onlinePayment"
                            v-slot="{ label, active }"
                            :expires-at="booking.expires_at"
                        >
                            <template v-if="active">
                                <span class="chip num">{{ t('booking.hold_left', { time: label }) }}</span>
                                <a :href="route('bookings.pay', booking.reference)" class="btn btn-primary btn-sm">
                                    {{ t('booking.pay') }}
                                </a>
                            </template>
                            <span v-else class="chip">{{ t('booking.hold_expired') }}</span>
                        </HoldCountdown>

                        <button
                            v-if="['pending', 'confirmed'].includes(booking.status)"
                            type="button"
                            class="btn btn-danger btn-sm"
                            @click="cancel(booking)"
                        >
                            {{ t('booking.cancel') }}
                        </button>
                    </div>
                </div>
            </article>
        </div>
    </AuthenticatedLayout>
</template>
