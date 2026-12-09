<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useI18n } from '@/i18n';

const props = defineProps({
    pitches: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    cities: { type: Array, default: () => [] },
});

const { t, tp, money } = useI18n();

const city = ref(props.filters.city ?? '');
const q = ref(props.filters.q ?? '');

const hasFilters = computed(() => Boolean(q.value || city.value));
const total = computed(() => props.pitches.total ?? props.pitches.data.length);

function search() {
    router.get(
        route('home'),
        { city: city.value || undefined, q: q.value || undefined },
        { preserveState: true, replace: true },
    );
}

function clearFilters() {
    q.value = '';
    city.value = '';
    search();
}

const trust = [
    { key: 'trust_one', icon: 'shield' },
    { key: 'trust_two', icon: 'card' },
    { key: 'trust_three', icon: 'clock' },
];
</script>

<template>
    <PublicLayout>
        <section class="panel-dark pitch-lines">
            <div class="relative z-10 px-6 py-10 sm:px-10 sm:py-14">
                <p class="eyebrow text-turf-300">{{ t('home.eyebrow') }}</p>

                <h1 class="mt-3 max-w-2xl text-3xl font-bold leading-tight text-white text-balance sm:text-4xl">
                    {{ t('home.title') }}
                </h1>

                <p class="mt-3 max-w-xl text-sm leading-relaxed text-pitch-100">
                    {{ t('home.subtitle') }}
                </p>

                <form
                    class="mt-7 flex flex-col gap-2 rounded-2xl bg-white/95 p-2 shadow-lift backdrop-blur sm:flex-row sm:items-center"
                    @submit.prevent="search"
                >
                    <div class="relative flex-1">
                        <svg
                            class="pointer-events-none absolute inset-y-0 start-3 my-auto h-4 w-4 text-slate-400"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        <input
                            v-model="q"
                            type="text"
                            :placeholder="t('home.search_placeholder')"
                            class="w-full rounded-xl border-0 bg-transparent py-2.5 pe-3 ps-9 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                        />
                    </div>

                    <select
                        v-model="city"
                        class="rounded-xl border-slate-200 bg-white py-2.5 text-sm text-slate-700 focus:border-pitch-500 focus:ring-pitch-500 sm:w-44"
                    >
                        <option value="">{{ t('home.all_cities') }}</option>
                        <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
                    </select>

                    <button type="submit" class="btn btn-primary sm:px-6">
                        {{ t('common.search') }}
                    </button>
                </form>
            </div>
        </section>

        <section class="mt-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="section-title">{{ t('home.search_title') }}</h2>
                    <p class="muted mt-1">{{ tp('home.results', total) }}</p>
                </div>

                <button v-if="hasFilters" type="button" class="btn btn-ghost btn-sm" @click="clearFilters">
                    {{ t('home.clear_filters') }}
                </button>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="pitch in pitches.data"
                    :key="pitch.id"
                    :href="route('pitches.show', pitch.slug)"
                    class="card card-hover group flex flex-col overflow-hidden"
                >
                    <div class="pitch-lines relative h-24 bg-gradient-to-br from-pitch-700 to-pitch-900">
                        <span class="absolute end-3 top-3 rounded-full bg-white/15 px-2.5 py-1 text-xs font-semibold text-white backdrop-blur">
                            {{ tp('home.capacity', pitch.capacity) }}
                        </span>
                        <span class="absolute bottom-3 start-4 text-xs font-medium text-pitch-100">
                            {{ t(`surface.${pitch.surface}`) }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="text-lg font-semibold text-slate-900 transition group-hover:text-pitch-800">
                            {{ pitch.name }}
                        </h3>
                        <p class="mt-1 text-sm text-slate-500">{{ pitch.address }}, {{ pitch.city }}</p>

                        <div class="mt-auto flex items-end justify-between gap-3 border-t border-slate-100 pt-4">
                            <div>
                                <p class="text-lg font-bold text-slate-900">
                                    <bdi>{{ money(pitch.price_per_hour.cents, pitch.currency) }}</bdi>
                                </p>
                                <p class="text-xs text-slate-500">{{ t('common.per_hour') }}</p>
                            </div>
                            <p class="text-xs text-slate-500">
                                <bdi>{{ pitch.opens_at }}–{{ pitch.closes_at }}</bdi>
                            </p>
                        </div>

                        <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-pitch-700">
                            {{ t('home.view_slots') }}
                            <svg class="flip-icon h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path
                                    fill-rule="evenodd"
                                    d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </span>
                    </div>
                </Link>
            </div>

            <div v-if="pitches.data.length === 0" class="card mt-5 p-10 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <svg class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                        <path
                            fill-rule="evenodd"
                            d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z"
                            clip-rule="evenodd"
                        />
                    </svg>
                </div>
                <p class="mt-3 font-semibold text-slate-900">{{ t('home.empty_title') }}</p>
                <p class="muted mt-1">{{ t('home.empty_body') }}</p>
                <button v-if="hasFilters" type="button" class="btn btn-secondary btn-sm mt-4" @click="clearFilters">
                    {{ t('home.clear_filters') }}
                </button>
            </div>

            <nav v-if="pitches.links.length > 3" class="mt-6 flex flex-wrap gap-1.5">
                <template v-for="link in pitches.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="min-w-9 rounded-lg border px-3 py-1.5 text-center text-sm transition"
                        :class="
                            link.active
                                ? 'border-pitch-800 bg-pitch-800 font-semibold text-white'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'
                        "
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="min-w-9 cursor-not-allowed rounded-lg border border-slate-100 px-3 py-1.5 text-center text-sm text-slate-300"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </section>

        <section class="mt-10 grid gap-4 sm:grid-cols-3">
            <div v-for="item in trust" :key="item.key" class="card card-pad">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-pitch-50 text-pitch-700">
                    <svg v-if="item.icon === 'shield'" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path
                            fill-rule="evenodd"
                            d="M10 1.944A11.95 11.95 0 012.166 5.4a.75.75 0 00-.416.672v4.352a8.25 8.25 0 003.826 6.973l3.5 2.07a1.75 1.75 0 001.848 0l3.5-2.07a8.25 8.25 0 003.826-6.973V6.072a.75.75 0 00-.416-.672A11.95 11.95 0 0110 1.944zm3.28 5.31a.75.75 0 10-1.06-1.06L9 9.414 7.28 7.694a.75.75 0 10-1.06 1.06l2.25 2.25a.75.75 0 001.06 0l3.75-3.75z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    <svg v-else-if="item.icon === 'card'" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path
                            fill-rule="evenodd"
                            d="M2.5 4A2.5 2.5 0 000 6.5v7A2.5 2.5 0 002.5 16h15a2.5 2.5 0 002.5-2.5v-7A2.5 2.5 0 0017.5 4h-15zM1.5 7.5h17v1.25h-17V7.5z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    <svg v-else class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .2.08.39.22.53l3 3a.75.75 0 101.06-1.06l-2.78-2.78V5z"
                            clip-rule="evenodd"
                        />
                    </svg>
                </div>
                <p class="mt-3 text-sm font-semibold text-slate-900">{{ t(`home.${item.key}_title`) }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ t(`home.${item.key}_body`) }}</p>
            </div>
        </section>
    </PublicLayout>
</template>
