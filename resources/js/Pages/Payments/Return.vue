<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useI18n } from '@/i18n';

const props = defineProps({
    booking: { type: Object, required: true },
    payable: { type: Boolean, default: false },
});

const { t, money } = useI18n();

/**
 * The booking state comes from our database. Paymob's query string is not
 * authenticated, so nothing from it is read here: until the webhook lands the
 * page keeps saying the payment is still being confirmed.
 */
const state = computed(() => {
    if (props.booking.status === 'confirmed') {
        return 'paid';
    }

    if (props.booking.status === 'expired') {
        return 'expired';
    }

    if (props.booking.status === 'cancelled') {
        return 'cancelled';
    }

    const payment = props.booking.payments?.[0];

    if (payment?.status === 'failed') {
        return 'failed';
    }

    if (payment?.status === 'refunded') {
        return 'refunded';
    }

    return 'pending';
});

const tone = computed(() => (state.value === 'paid' ? 'good' : state.value === 'pending' ? 'wait' : 'bad'));
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('payment.title')" />

        <template #header>
            <div>
                <p class="eyebrow">{{ t('brand') }}</p>
                <h2 class="page-title mt-1">{{ t('payment.title') }}</h2>
            </div>
        </template>

        <div class="mx-auto max-w-2xl">
            <div class="card card-pad">
                <div class="flex items-start gap-4">
                    <span
                        class="mt-0.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                        :class="tone === 'good' ? 'bg-pitch-100 text-pitch-700' : tone === 'wait' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700'"
                    >
                        <svg v-if="tone === 'good'" class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        <svg v-else-if="tone === 'wait'" class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        <svg v-else class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                            <path
                                fill-rule="evenodd"
                                d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </span>

                    <div class="min-w-0">
                        <h3 class="text-lg font-semibold text-slate-900">{{ t(`payment.${state}_title`) }}</h3>
                        <p class="muted mt-1">{{ t(`payment.${state}_body`) }}</p>
                    </div>
                </div>

                <dl class="mt-6 grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">{{ t('common.reference') }}</dt>
                        <dd class="num font-semibold text-slate-900">{{ booking.reference }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">{{ t('booking.status_label') }}</dt>
                        <dd class="mt-0.5"><StatusBadge :status="booking.status" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">{{ t('common.total') }}</dt>
                        <dd class="font-semibold text-slate-900">
                            <bdi>{{ money(booking.total.cents, booking.currency) }}</bdi>
                        </dd>
                    </div>
                    <div v-if="booking.pitch">
                        <dt class="text-xs font-medium text-slate-500">{{ t('nav.pitches') }}</dt>
                        <dd class="font-semibold text-slate-900">{{ booking.pitch.name }}</dd>
                    </div>
                </dl>

                <div class="mt-6 flex flex-wrap items-center gap-2">
                    <a
                        v-if="state === 'pending' && payable"
                        :href="route('bookings.pay', booking.reference)"
                        class="btn btn-primary btn-sm"
                    >
                        {{ t('booking.pay') }}
                    </a>
                    <a
                        v-if="state === 'pending'"
                        :href="route('payments.paymob.return', booking.reference)"
                        class="btn btn-secondary btn-sm"
                    >
                        {{ t('payment.refresh') }}
                    </a>
                    <Link :href="route('bookings.index')" class="btn btn-secondary btn-sm">
                        {{ t('payment.back') }}
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
