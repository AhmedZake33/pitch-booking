<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import FlashMessage from '@/Components/FlashMessage.vue';

const props = defineProps({
    pitch: { type: Object, required: true },
    slots: { type: Array, required: true },
    date: { type: String, required: true },
    timezone: { type: String, required: true },
    canBook: { type: Boolean, required: true },
});

const selected = ref([]);
const day = ref(props.date);

const form = useForm({
    pitch_id: props.pitch.id,
    slots: [],
    notes: '',
});

const selectedSlots = computed(() => props.slots.filter((slot) => selected.value.includes(slot.id)));
const totalCents = computed(() => selectedSlots.value.reduce((sum, slot) => sum + slot.price.cents, 0));

function toggle(slot) {
    if (!slot.is_bookable) return;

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

        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-900">{{ pitch.name }}</h1>
                <p class="mt-1 text-slate-600">{{ pitch.address }}, {{ pitch.city }}</p>
                <p class="mt-1 text-sm text-slate-500">
                    {{ pitch.surface.replace('_', ' ') }} · {{ pitch.capacity }} players · {{ pitch.price_per_hour.formatted }} / hour
                </p>
            </div>

            <div class="flex items-end gap-2">
                <div>
                    <label for="day" class="block text-xs font-medium text-slate-500">Day ({{ timezone }})</label>
                    <input
                        id="day"
                        v-model="day"
                        type="date"
                        class="mt-1 rounded-md border-slate-300 shadow-sm focus:border-slate-500 focus:ring-slate-500"
                        @change="changeDay"
                    />
                </div>
            </div>
        </div>

        <FlashMessage />

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="lg:col-span-2">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Available slots</h2>

                <div v-if="slots.length === 0" class="rounded-lg border border-dashed border-slate-300 p-8 text-center text-slate-500">
                    No slots on this day. Try another date.
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <button
                        v-for="slot in slots"
                        :key="slot.id"
                        type="button"
                        class="rounded-lg border px-3 py-3 text-left text-sm transition"
                        :class="[
                            slot.is_bookable
                                ? 'border-slate-200 bg-white hover:border-slate-900'
                                : 'cursor-not-allowed border-slate-100 bg-slate-100 text-slate-400',
                            selected.includes(slot.id) ? 'border-slate-900 ring-2 ring-slate-900' : '',
                        ]"
                        :disabled="!slot.is_bookable"
                        @click="toggle(slot)"
                    >
                        <span class="block font-semibold">{{ slot.starts_at_local }} – {{ slot.ends_at_local }}</span>
                        <span class="mt-1 block text-xs">{{ slot.price.formatted }}</span>
                        <span v-if="!slot.is_bookable" class="mt-1 block text-xs font-medium uppercase">Booked</span>
                    </button>
                </div>
            </section>

            <aside class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Your booking</h2>

                <p v-if="selected.length === 0" class="mt-3 text-sm text-slate-500">Pick one or more slots.</p>

                <ul v-else class="mt-3 space-y-1 text-sm text-slate-700">
                    <li v-for="slot in selectedSlots" :key="slot.id" class="flex justify-between">
                        <span>{{ slot.starts_at_local }} – {{ slot.ends_at_local }}</span>
                        <span>{{ slot.price.formatted }}</span>
                    </li>
                </ul>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-sm font-semibold text-slate-900">
                    <span>Total</span>
                    <span>{{ pitch.currency }} {{ (totalCents / 100).toFixed(2) }}</span>
                </div>

                <div class="mt-4">
                    <label for="notes" class="block text-xs font-medium text-slate-500">Notes (optional)</label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="2"
                        class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500"
                    />
                </div>

                <button
                    v-if="canBook"
                    type="button"
                    class="mt-4 w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:opacity-50"
                    :disabled="selected.length === 0 || form.processing"
                    @click="book"
                >
                    Confirm booking
                </button>

                <Link
                    v-else
                    :href="route('login')"
                    class="mt-4 block rounded-md bg-slate-900 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-slate-700"
                >
                    Log in to book
                </Link>

                <p class="mt-3 text-xs text-slate-500">
                    Your slot is held for 30 minutes while payment is pending.
                </p>
            </aside>
        </div>
    </PublicLayout>
</template>
