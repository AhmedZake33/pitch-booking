<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';

const { t } = useI18n();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-mist lg:flex-row">
        <!-- Brand panel: hidden on phones, a full-height statement on desktop. -->
        <aside class="panel-dark pitch-lines hidden w-full max-w-md flex-col justify-between p-10 lg:flex">
            <Link href="/" class="flex items-center gap-3">
                <ApplicationLogo class="h-10 w-10 text-turf-400" />
                <span class="leading-tight">
                    <span class="block text-sm font-bold text-white">{{ t('brand') }}</span>
                    <span class="block text-[11px] text-pitch-200">{{ t('brand_tagline') }}</span>
                </span>
            </Link>

            <div>
                <h2 class="text-3xl font-bold leading-snug text-white">
                    {{ t('auth.panel_title') }}
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-pitch-100">
                    {{ t('auth.panel_body') }}
                </p>

                <ul class="mt-8 space-y-3 text-sm text-pitch-100">
                    <li v-for="point in ['panel_point_one', 'panel_point_two', 'panel_point_three']" :key="point" class="flex items-start gap-3">
                        <span class="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-turf-400 text-pitch-950">
                            <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                <path
                                    fill-rule="evenodd"
                                    d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </span>
                        <span>{{ t(`auth.${point}`) }}</span>
                    </li>
                </ul>
            </div>

            <p class="text-xs text-pitch-300">{{ t('footer.built_with') }}</p>
        </aside>

        <div class="flex flex-1 flex-col">
            <div class="flex items-center justify-between px-4 py-4 sm:px-8">
                <Link href="/" class="flex items-center gap-2.5 lg:invisible">
                    <ApplicationLogo class="h-9 w-9 text-pitch-800" />
                    <span class="text-sm font-bold tracking-tight text-slate-900">{{ t('brand') }}</span>
                </Link>
                <LanguageSwitcher />
            </div>

            <div class="flex flex-1 items-center justify-center px-4 pb-12 sm:px-8">
                <div class="w-full max-w-md">
                    <div class="card card-pad sm:p-8">
                        <slot />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
