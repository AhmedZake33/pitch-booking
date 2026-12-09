<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import { useI18n } from '@/i18n';

const page = usePage();
const { t } = useI18n();

const user = computed(() => page.props.auth?.user ?? null);
</script>

<template>
    <Head :title="t('brand')" />

    <div class="flex min-h-screen flex-col bg-mist">
        <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur">
            <div class="mx-auto flex max-w-content items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="flex items-center gap-2.5">
                    <ApplicationLogo class="h-9 w-9 text-pitch-800" />
                    <span class="leading-tight">
                        <span class="block text-sm font-bold tracking-tight text-slate-900">{{ t('brand') }}</span>
                        <span class="hidden text-[11px] text-slate-500 sm:block">{{ t('brand_tagline') }}</span>
                    </span>
                </Link>

                <nav class="ms-6 hidden items-center gap-1 text-sm md:flex">
                    <Link
                        :href="route('home')"
                        class="rounded-lg px-3 py-2 font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                    >
                        {{ t('nav.pitches') }}
                    </Link>
                    <Link
                        v-if="user"
                        :href="route('bookings.index')"
                        class="rounded-lg px-3 py-2 font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                    >
                        {{ t('nav.my_bookings') }}
                    </Link>
                </nav>

                <div class="ms-auto flex items-center gap-2">
                    <LanguageSwitcher />

                    <template v-if="user">
                        <Link :href="route('dashboard')" class="btn btn-primary btn-sm hidden sm:inline-flex">
                            {{ t('nav.dashboard') }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="btn btn-ghost btn-sm hidden sm:inline-flex"
                        >
                            {{ t('nav.login') }}
                        </Link>
                        <Link :href="route('register')" class="btn btn-primary btn-sm">
                            {{ t('nav.register') }}
                        </Link>
                    </template>
                </div>
            </div>

            <!-- Small screens: the same two destinations, one scrollable row. -->
            <div class="flex gap-1 overflow-x-auto border-t border-slate-100 px-4 py-2 text-sm md:hidden">
                <Link
                    :href="route('home')"
                    class="whitespace-nowrap rounded-lg px-3 py-1.5 font-medium text-slate-600 hover:bg-slate-100"
                >
                    {{ t('nav.pitches') }}
                </Link>
                <Link
                    v-if="user"
                    :href="route('bookings.index')"
                    class="whitespace-nowrap rounded-lg px-3 py-1.5 font-medium text-slate-600 hover:bg-slate-100"
                >
                    {{ t('nav.my_bookings') }}
                </Link>
                <Link
                    :href="user ? route('dashboard') : route('login')"
                    class="whitespace-nowrap rounded-lg px-3 py-1.5 font-medium text-slate-600 hover:bg-slate-100"
                >
                    {{ user ? t('nav.dashboard') : t('nav.login') }}
                </Link>
            </div>
        </header>

        <main class="mx-auto w-full max-w-content flex-1 px-4 py-8 sm:px-6 lg:px-8">
            <slot />
        </main>

        <footer class="border-t border-slate-200/70 bg-white">
            <div
                class="mx-auto flex max-w-content flex-col gap-2 px-4 py-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8"
            >
                <p class="flex items-center gap-2">
                    <ApplicationLogo class="h-5 w-5 text-pitch-800" />
                    <span>{{ t('brand') }} · {{ t('footer.tagline') }}</span>
                </p>
                <p class="num">{{ t('footer.built_with') }}</p>
            </div>
        </footer>
    </div>
</template>
