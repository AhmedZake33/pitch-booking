<script setup>
import { computed, ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';

const showingNavigationDropdown = ref(false);

const page = usePage();
const { t } = useI18n();

const user = computed(() => page.props.auth?.user ?? null);
const canManagePitches = computed(() => ['pitch_owner', 'admin'].includes(user.value?.role));
</script>

<template>
    <div class="min-h-screen bg-mist">
        <nav class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur">
            <div class="mx-auto max-w-content px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center gap-3">
                    <Link :href="route('dashboard')" class="flex items-center gap-2.5">
                        <ApplicationLogo class="h-9 w-9 text-pitch-800" />
                        <span class="hidden text-sm font-bold tracking-tight text-slate-900 sm:block">
                            {{ t('brand') }}
                        </span>
                    </Link>

                    <div class="ms-4 hidden items-center gap-1 sm:flex">
                        <NavLink :href="route('dashboard')" :active="route().current('dashboard')">
                            {{ t('nav.dashboard') }}
                        </NavLink>
                        <NavLink
                            :href="route('home')"
                            :active="route().current('home') || route().current('pitches.*')"
                        >
                            {{ t('nav.pitches') }}
                        </NavLink>
                        <NavLink
                            :href="route('bookings.index')"
                            :active="route().current('bookings.*')"
                        >
                            {{ t('nav.my_bookings') }}
                        </NavLink>
                        <NavLink
                            v-if="canManagePitches"
                            :href="route('owner.dashboard')"
                            :active="route().current('owner.*')"
                        >
                            {{ t('nav.owner') }}
                        </NavLink>
                    </div>

                    <div class="ms-auto flex items-center gap-2">
                        <LanguageSwitcher />

                        <div class="relative hidden sm:block">
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pe-2 ps-1 text-sm font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                                    >
                                        <span
                                            class="flex h-7 w-7 items-center justify-center rounded-full bg-pitch-100 text-xs font-bold text-pitch-800"
                                        >
                                            {{ (user?.name ?? '?').slice(0, 1).toUpperCase() }}
                                        </span>
                                        <span class="max-w-32 truncate">{{ user?.name }}</span>
                                        <svg
                                            class="h-4 w-4 text-slate-400"
                                            xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 20 20"
                                            fill="currentColor"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </button>
                                </template>

                                <template #content>
                                    <div class="border-b border-slate-100 px-4 py-2">
                                        <p class="truncate text-sm font-semibold text-slate-900">{{ user?.name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ user?.email }}</p>
                                    </div>
                                    <DropdownLink :href="route('profile.edit')">
                                        {{ t('nav.profile') }}
                                    </DropdownLink>
                                    <DropdownLink :href="route('logout')" method="post" as="button">
                                        {{ t('nav.logout') }}
                                    </DropdownLink>
                                </template>
                            </Dropdown>
                        </div>

                        <button
                            type="button"
                            class="inline-flex items-center justify-center rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 sm:hidden"
                            :aria-label="showingNavigationDropdown ? t('nav.close_menu') : t('nav.open_menu')"
                            @click="showingNavigationDropdown = !showingNavigationDropdown"
                        >
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path
                                    :class="{ hidden: showingNavigationDropdown, 'inline-flex': !showingNavigationDropdown }"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h16"
                                />
                                <path
                                    :class="{ hidden: !showingNavigationDropdown, 'inline-flex': showingNavigationDropdown }"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile menu -->
            <div v-show="showingNavigationDropdown" class="border-t border-slate-100 sm:hidden">
                <div class="space-y-1 px-3 pb-3 pt-2">
                    <ResponsiveNavLink :href="route('dashboard')" :active="route().current('dashboard')">
                        {{ t('nav.dashboard') }}
                    </ResponsiveNavLink>
                    <ResponsiveNavLink
                        :href="route('home')"
                        :active="route().current('home') || route().current('pitches.*')"
                    >
                        {{ t('nav.pitches') }}
                    </ResponsiveNavLink>
                    <ResponsiveNavLink
                        :href="route('bookings.index')"
                        :active="route().current('bookings.*')"
                    >
                        {{ t('nav.my_bookings') }}
                    </ResponsiveNavLink>
                    <ResponsiveNavLink
                        v-if="canManagePitches"
                        :href="route('owner.dashboard')"
                        :active="route().current('owner.*')"
                    >
                        {{ t('nav.owner_dashboard') }}
                    </ResponsiveNavLink>
                </div>

                <div class="border-t border-slate-100 pb-2 pt-3">
                    <div class="px-4">
                        <p class="text-sm font-semibold text-slate-900">{{ user?.name }}</p>
                        <p class="text-xs text-slate-500">{{ user?.email }}</p>
                    </div>

                    <div class="mt-2 space-y-1">
                        <ResponsiveNavLink :href="route('profile.edit')">
                            {{ t('nav.profile') }}
                        </ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('logout')" method="post" as="button">
                            {{ t('nav.logout') }}
                        </ResponsiveNavLink>
                    </div>
                </div>
            </div>
        </nav>

        <header v-if="$slots.header" class="border-b border-slate-200/70 bg-white">
            <div class="mx-auto max-w-content px-4 py-5 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <main class="mx-auto max-w-content px-4 py-8 sm:px-6 lg:px-8">
            <slot />
        </main>
    </div>
</template>
