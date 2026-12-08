<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

const form = useForm({
    name: '',
    description: '',
    address: '',
    city: '',
    surface: 'artificial_grass',
    capacity: 10,
    price_per_hour_cents: 30000,
    currency: 'EGP',
    opens_at: '16:00',
    closes_at: '23:00',
    slot_minutes: 60,
});

function submit() {
    form.post(route('owner.pitches.store'));
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="New pitch" />

        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">New pitch</h2>
        </template>

        <div class="py-8">
            <form class="mx-auto max-w-3xl space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:px-8" @submit.prevent="submit">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Name</label>
                    <input v-model="form.name" type="text" class="mt-1 w-full rounded-md border-slate-300 shadow-sm" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">City</label>
                        <input v-model="form.city" type="text" class="mt-1 w-full rounded-md border-slate-300 shadow-sm" />
                        <InputError :message="form.errors.city" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Address</label>
                        <input v-model="form.address" type="text" class="mt-1 w-full rounded-md border-slate-300 shadow-sm" />
                        <InputError :message="form.errors.address" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Surface</label>
                        <select v-model="form.surface" class="mt-1 w-full rounded-md border-slate-300 shadow-sm">
                            <option value="artificial_grass">Artificial grass</option>
                            <option value="natural_grass">Natural grass</option>
                            <option value="futsal_court">Futsal court</option>
                            <option value="concrete">Concrete</option>
                        </select>
                        <InputError :message="form.errors.surface" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Capacity</label>
                        <input v-model.number="form.capacity" type="number" min="2" max="30" class="mt-1 w-full rounded-md border-slate-300 shadow-sm" />
                        <InputError :message="form.errors.capacity" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Price per hour (piastres)</label>
                        <input v-model.number="form.price_per_hour_cents" type="number" min="1000" step="500" class="mt-1 w-full rounded-md border-slate-300 shadow-sm" />
                        <InputError :message="form.errors.price_per_hour_cents" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Opens at</label>
                        <input v-model="form.opens_at" type="time" class="mt-1 w-full rounded-md border-slate-300 shadow-sm" />
                        <InputError :message="form.errors.opens_at" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Closes at</label>
                        <input v-model="form.closes_at" type="time" class="mt-1 w-full rounded-md border-slate-300 shadow-sm" />
                        <InputError :message="form.errors.closes_at" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Slot length</label>
                        <select v-model.number="form.slot_minutes" class="mt-1 w-full rounded-md border-slate-300 shadow-sm">
                            <option :value="30">30 min</option>
                            <option :value="60">60 min</option>
                            <option :value="90">90 min</option>
                            <option :value="120">120 min</option>
                        </select>
                        <InputError :message="form.errors.slot_minutes" />
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700">Description</label>
                    <textarea v-model="form.description" rows="3" class="mt-1 w-full rounded-md border-slate-300 shadow-sm" />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" :disabled="form.processing">
                        Create pitch
                    </button>
                    <Link :href="route('owner.dashboard')" class="text-sm text-slate-600 hover:text-slate-900">Cancel</Link>
                </div>

                <p class="text-xs text-slate-500">A 14-day slot grid is generated automatically from the opening hours.</p>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
