<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    pitches: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    cities: { type: Array, default: () => [] },
});

const city = ref(props.filters.city ?? '');
const q = ref(props.filters.q ?? '');

function search() {
    router.get(route('home'), { city: city.value || undefined, q: q.value || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PublicLayout>
        <section class="mb-8">
            <h1 class="text-3xl font-bold text-slate-900">Book a pitch</h1>
            <p class="mt-2 text-slate-600">
                Pick a pitch, pick your hour, pay online. A slot is never sold twice.
            </p>
        </section>

        <form class="mb-6 flex flex-wrap gap-3" @submit.prevent="search">
            <input
                v-model="q"
                type="text"
                placeholder="Search by name"
                class="w-56 rounded-md border-slate-300 shadow-sm focus:border-slate-500 focus:ring-slate-500"
            />
            <select v-model="city" class="rounded-md border-slate-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                <option value="">All cities</option>
                <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
            </select>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                Search
            </button>
        </form>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="pitch in pitches.data"
                :key="pitch.id"
                :href="route('pitches.show', pitch.slug)"
                class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-400 hover:shadow-md"
            >
                <div class="flex items-start justify-between">
                    <h2 class="text-lg font-semibold text-slate-900 group-hover:text-slate-700">{{ pitch.name }}</h2>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                        {{ pitch.capacity }} players
                    </span>
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ pitch.address }}, {{ pitch.city }}</p>
                <p class="mt-3 text-sm text-slate-600">
                    {{ pitch.price_per_hour.formatted }} / hour
                    <span class="text-slate-400">· {{ pitch.opens_at }}–{{ pitch.closes_at }}</span>
                </p>
            </Link>
        </div>

        <p v-if="pitches.data.length === 0" class="rounded-lg border border-dashed border-slate-300 p-8 text-center text-slate-500">
            No pitches match that search yet.
        </p>

        <nav v-if="pitches.links.length > 3" class="mt-6 flex flex-wrap gap-2">
            <Link
                v-for="link in pitches.links"
                :key="link.label"
                :href="link.url ?? ''"
                class="rounded-md border px-3 py-1 text-sm"
                :class="link.active ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-600'"
                v-html="link.label"
            />
        </nav>
    </PublicLayout>
</template>
