<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';

defineProps({
    status: {
        type: String,
    },
});

const { t } = useI18n();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.reset_title')" />

        <h1 class="text-xl font-bold text-slate-900">{{ t('auth.reset_title') }}</h1>
        <p class="muted mt-1">{{ t('auth.reset_subtitle') }}</p>

        <div v-if="status" class="mt-4 rounded-lg bg-pitch-50 px-3 py-2 text-sm font-medium text-pitch-800">
            {{ status }}
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="email" :value="t('auth.email')" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <PrimaryButton class="w-full" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                {{ t('auth.send_link') }}
            </PrimaryButton>
        </form>
    </GuestLayout>
</template>
