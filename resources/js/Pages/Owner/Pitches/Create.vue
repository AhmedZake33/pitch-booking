<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { useI18n } from '@/i18n';

const { t } = useI18n();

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

const surfaces = ['artificial_grass', 'natural_grass', 'futsal_court', 'concrete'];
const slotLengths = [30, 60, 90, 120];

function submit() {
    form.post(route('owner.pitches.store'));
}
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('owner.create_title')" />

        <template #header>
            <div>
                <p class="eyebrow">{{ t('brand') }}</p>
                <h2 class="page-title mt-1">{{ t('owner.create_title') }}</h2>
            </div>
        </template>

        <form class="mx-auto max-w-3xl space-y-5" @submit.prevent="submit">
            <section class="card card-pad">
                <h3 class="section-title">{{ t('owner.section_basics') }}</h3>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="label" for="name">{{ t('owner.fields.name') }}</label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            class="field"
                            :placeholder="t('owner.fields.name_placeholder')"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div>
                        <label class="label" for="description">{{ t('owner.fields.description') }}</label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            class="field"
                            :placeholder="t('owner.fields.description_placeholder')"
                        />
                        <InputError :message="form.errors.description" />
                    </div>
                </div>
            </section>

            <section class="card card-pad">
                <h3 class="section-title">{{ t('owner.section_location') }}</h3>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="city">{{ t('owner.fields.city') }}</label>
                        <input
                            id="city"
                            v-model="form.city"
                            type="text"
                            class="field"
                            :placeholder="t('owner.fields.city_placeholder')"
                        />
                        <InputError :message="form.errors.city" />
                    </div>
                    <div>
                        <label class="label" for="address">{{ t('owner.fields.address') }}</label>
                        <input
                            id="address"
                            v-model="form.address"
                            type="text"
                            class="field"
                            :placeholder="t('owner.fields.address_placeholder')"
                        />
                        <InputError :message="form.errors.address" />
                    </div>
                </div>
            </section>

            <section class="card card-pad">
                <h3 class="section-title">{{ t('owner.section_play') }}</h3>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label" for="surface">{{ t('owner.fields.surface') }}</label>
                        <select id="surface" v-model="form.surface" class="field">
                            <option v-for="surface in surfaces" :key="surface" :value="surface">
                                {{ t(`surface.${surface}`) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.surface" />
                    </div>
                    <div>
                        <label class="label" for="capacity">{{ t('owner.fields.capacity') }}</label>
                        <input id="capacity" v-model.number="form.capacity" type="number" min="2" max="30" class="field num" />
                        <InputError :message="form.errors.capacity" />
                    </div>
                    <div>
                        <label class="label" for="price">{{ t('owner.fields.price_per_hour') }}</label>
                        <input
                            id="price"
                            v-model.number="form.price_per_hour_cents"
                            type="number"
                            min="1000"
                            step="500"
                            class="field num"
                        />
                        <p class="hint">{{ t('owner.fields.price_hint') }}</p>
                        <InputError :message="form.errors.price_per_hour_cents" />
                    </div>
                </div>
            </section>

            <section class="card card-pad">
                <h3 class="section-title">{{ t('owner.section_hours') }}</h3>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label" for="opens_at">{{ t('owner.fields.opens_at') }}</label>
                        <input id="opens_at" v-model="form.opens_at" type="time" class="field num" />
                        <InputError :message="form.errors.opens_at" />
                    </div>
                    <div>
                        <label class="label" for="closes_at">{{ t('owner.fields.closes_at') }}</label>
                        <input id="closes_at" v-model="form.closes_at" type="time" class="field num" />
                        <InputError :message="form.errors.closes_at" />
                    </div>
                    <div>
                        <label class="label" for="slot_minutes">{{ t('owner.fields.slot_length') }}</label>
                        <select id="slot_minutes" v-model.number="form.slot_minutes" class="field">
                            <option v-for="minutes in slotLengths" :key="minutes" :value="minutes">
                                {{ t('owner.fields.slot_minutes', { count: minutes }) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.slot_minutes" />
                    </div>
                </div>

                <p class="hint mt-4">{{ t('owner.generated_note') }}</p>
            </section>

            <div class="flex items-center gap-3">
                <button type="submit" class="btn btn-primary" :disabled="form.processing">
                    {{ t('owner.create') }}
                </button>
                <Link :href="route('owner.dashboard')" class="btn btn-ghost">
                    {{ t('common.cancel') }}
                </Link>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
