<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';

const props = defineProps({
    status: {
        type: String,
    },
});

const { t } = useI18n();

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.verify_title')" />

        <h1 class="text-xl font-bold text-slate-900">{{ t('auth.verify_title') }}</h1>
        <p class="muted mt-1">{{ t('auth.verify_body') }}</p>

        <div v-if="verificationLinkSent" class="mt-4 rounded-lg bg-pitch-50 px-3 py-2 text-sm font-medium text-pitch-800">
            {{ t('auth.verified_sent') }}
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="submit">
            <PrimaryButton class="w-full" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                {{ t('auth.resend') }}
            </PrimaryButton>

            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="block w-full text-center text-sm font-medium text-slate-500 hover:text-slate-800 hover:underline"
            >
                {{ t('nav.logout') }}
            </Link>
        </form>
    </GuestLayout>
</template>
