<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import { useI18n } from '@/i18n';

const props = defineProps({
    pitch: { type: Object, required: true },
    slots: { type: Array, required: true },
    date: { type: String, required: true },
    timezone: { type: String, required: true },
    canBook: { type: Boolean, required: true },
});

const { t, tp, money, date: formatDate } = useI18n();

const selected = ref([]);
const day = ref(props.date);

const form = useForm({
    pitch_id: props.pitch.id,
    slots: [],
    notes: '',
});

const selectedSlots = computed(() => props.slots.filter((slot) => selected.value.includes(slot.id)));
const totalCents = computed(() => selectedSlots.value.reduce((sum, slot) => sum + slot.price.cents, 0));

const dayHeading = computed(() => formatDate(`${day.value}T12:00:00`, { weekday: 'long', day: 'numeric', month: 'long' }));
const bookedCount = computed(() => props.slots.filter((slot) => !slot.is_bookable).length);

function isoDay(offset = 0) {
    const now = new Date();
    now.setDate(now.getDate() + offset);

    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
}

function jump(offset) {
    day.value = isoDay(offset);
    changeDay();
}

function toggle(slot) {
    if (!slot.is_bookable) {
        return;
    }

    selected.value = selected.value.includes(slot.id)
        ? selected.value.filter((id) => id !== slot.id)
        : [...selected.value, slot.id];
}

function changeDay() {
    router.get(route('pitches.show', props.pitch.slug), { date: day.value }, { preserveState: false });
}

function book() {
    form.slots = selected.value;
    form.post(route('bookings.store'), {
        onSuccess: () => {
            selected.value = [];
            form.reset('notes');
        },
    });
}
</script>

<template>
    <PublicLayout>
        <Head :title="pitch.name" />

        <nav class="flex items-center gap-2 text-sm text-slate-500">
            <Link :href="route('home')" class="hover:text-slate-800">{{ t('nav.pitches') }}</Link>
            <span class="text-slate-300">/</span>
            <span class="font-medium text-slate-800">{{ pitch.name }}</span>
        </nav>

        <header class="mt-4 flex flex-wrap items-start justify-between gap-5">
            <div>
                <h1 class="page-title">{{ pitch.name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ pitch.address }}, {{ pitch.city }}</p>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span class="chip">{{ t(`surface.${pitch.surface}`) }}</span>
                    <span class="chip">{{ tp('home.capacity', pitch.capacity) }}</span>
                    <span class="badge badge-accent">
                        <bdi>{{ money(pitch.price_per_hour.cents, pitch.currency) }}</bdi>
                        {{ t('common.per_hour') }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="day" class="label">{{ t('common.day') }}</label>
                    <input
                        id="day"
                        v-model="day"
                        type="date"
                        class="field num w-44"
                        @change="changeDay"
                    />
                </div>
                <div class="flex gap-1.5 pb-0.5">
                    <button type="button" class="btn btn-secondary btn-sm" @click="jump(0)">
                        {{ t('pitch.jump_today') }}
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" @click="jump(1)">
                        {{ t('pitch.jump_tomorrow') }}
                    </button>
                </div>
            </div>
        </header>

        <FlashMessage />

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
            <section class="lg:col-span-2">
                <div class="card card-pad">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="section-title">{{ t('pitch.available_slots') }}</h2>
                            <p class="muted mt-0.5">{{ dayHeading }} · {{ t('pitch.timezone_note', { timezone }) }}</p>
                        </div>
                        <p class="muted">{{ tp('pitch.slots_count', slots.length) }}</p>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-4 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-3 w-3 rounded border border-slate-300 bg-white"></span>
                            {{ t('pitch.legend_available') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-3 w-3 rounded border border-pitch-800 bg-pitch-800"></span>
                            {{ t('pitch.legend_selected') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-3 w-3 rounded bg-slate-200"></span>
                            {{ t('pitch.legend_booked') }}
                        </span>
                    </div>

                    <div v-if="slots.length === 0" class="mt-6 rounded-xl border border-dashed border-slate-300 p-10 text-center">
                        <p class="font-semibold text-slate-900">{{ t('pitch.no_slots_title') }}</p>
                        <p class="muted mt-1">{{ t('pitch.no_slots_body') }}</p>
                    </div>

                    <div v-else class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        <button
                            v-for="slot in slots"
                            :key="slot.id"
                            type="button"
                            class="slot"
                            :class="[
                                slot.is_bookable ? 'slot-free' : 'slot-taken',
                                selected.includes(slot.id) ? 'slot-picked' : '',
                            ]"
                            :disabled="!slot.is_bookable"
                            :aria-pressed="selected.includes(slot.id)"
                            @click="toggle(slot)"
                        >
                            <span class="block font-semibold">
                                <bdi>{{ slot.starts_at_local }} – {{ slot.ends_at_local }}</bdi>
                            </span>
                            <span class="mt-1 block text-xs opacity-80">
                                <bdi>{{ money(slot.price.cents, pitch.currency) }}</bdi>
                            </span>
                            <span v-if="!slot.is_bookable" class="mt-1 block text-[11px] font-semibold uppercase">
                                {{ t('status.booked') }}
                            </span>
                            <span
                                v-if="selected.includes(slot.id)"
                                class="absolute end-2 top-2 flex h-4 w-4 items-center justify-center rounded-full bg-turf-400 text-pitch-950"
                            >
                                <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                    <path
                                        fill-rule="evenodd"
                                        d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                            </span>
                        </button>
                    </div>
                </div>
            </section>

            <aside class="lg:sticky lg:top-24">
                <div class="card card-pad">
                    <div class="flex items-center justify-between">
                        <h2 class="section-title">{{ t('pitch.your_booking') }}</h2>
                        <span class="badge badge-muted">{{ tp('pitch.selected_count', selected.length) }}</span>
                    </div>

                    <p v-if="selected.length === 0" class="muted mt-3">{{ t('pitch.pick_slots') }}</p>

                    <ul v-else class="mt-3 divide-y divide-slate-100 text-sm">
                        <li v-for="slot in selectedSlots" :key="slot.id" class="flex items-center justify-between py-2">
                            <span class="font-medium text-slate-800">
                                <bdi>{{ slot.starts_at_local }} – {{ slot.ends_at_local }}</bdi>
                            </span>
                            <span class="text-slate-600">
                                <bdi>{{ money(slot.price.cents, pitch.currency) }}</bdi>
                            </span>
                        </li>
                    </ul>

                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                        <span class="text-sm font-medium text-slate-600">{{ t('common.total') }}</span>
                        <span class="text-lg font-bold text-slate-900">
                            <bdi>{{ money(totalCents, pitch.currency) }}</bdi>
                        </span>
                    </div>

                    <div class="mt-4">
                        <label for="notes" class="label">{{ t('pitch.notes_label') }}</label>
                        <textarea
                            id="notes"
                            v-model="form.notes"
                            rows="2"
                            class="field text-sm"
                            :placeholder="t('pitch.notes_placeholder')"
                        />
                    </div>

                    <button
                        v-if="canBook"
                        type="button"
                        class="btn btn-primary mt-4 w-full"
                        :disabled="selected.length === 0 || form.processing"
                        @click="book"
                    >
                        {{ t('pitch.confirm_booking') }}
                    </button>

                    <Link
                        v-else
                        :href="route('login')"
                        class="btn btn-primary mt-4 w-full"
                    >
                        {{ t('pitch.login_to_book') }}
                    </Link>

                    <p class="mt-3 flex items-start gap-1.5 text-xs text-slate-500">
                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .2.08.39.22.53l3 3a.75.75 0 101.06-1.06l-2.78-2.78V5z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        <span>{{ t('pitch.hold_notice') }}</span>
                    </p>
                </div>

                <div v-if="bookedCount > 0" class="card card-pad mt-4">
                    <p class="eyebrow">{{ t('pitch.day_occupancy') }}</p>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ t('pitch.booked_of', { booked: bookedCount, total: slots.length }) }}
                    </p>
                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full bg-pitch-600"
                            :style="{ width: `${(bookedCount / Math.max(1, slots.length)) * 100}%` }"
                        />
                    </div>
                </div>
            </aside>
        </div>
    </PublicLayout>
</template>
