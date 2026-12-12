<script setup>
import { setLocale, useI18n } from '@/i18n';

const props = defineProps({
    tone: {
        type: String,
        default: 'light', // light | dark
    },
});

const { locale, t } = useI18n();

const options = [
    { value: 'en', label: 'EN', title: 'language.switch_to_en' },
    { value: 'ar', label: 'ع', title: 'language.switch_to_ar' },
];

function choose(value) {
    if (value === locale.value) {
        return;
    }

    // Instant: the shared locale flips here, so every string, the text
    // direction and the RTL-only styling update in this render pass. The
    // session is saved in the background for the next full page load.
    setLocale(value, { persistUrl: route('language.update', value) });
}
</script>

<template>
    <div
        role="group"
        :aria-label="t('language.label')"
        class="inline-flex items-center gap-0.5 rounded-full border p-0.5"
        :class="tone === 'dark' ? 'border-white/25 bg-white/10' : 'border-slate-200 bg-slate-100/70'"
    >
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            class="min-w-9 rounded-full px-2.5 py-1 text-xs font-semibold leading-5 transition"
            :class="[
                locale === option.value
                    ? tone === 'dark'
                        ? 'bg-turf-400 text-pitch-950'
                        : 'bg-pitch-800 text-white shadow-sm'
                    : tone === 'dark'
                      ? 'text-white/70 hover:text-white'
                      : 'text-slate-500 hover:text-slate-900',
                option.value === 'ar' ? 'text-[13px]' : '',
            ]"
            :aria-pressed="locale === option.value"
            :title="t(option.title)"
            @click="choose(option.value)"
        >
            {{ option.label }}
        </button>
    </div>
</template>
