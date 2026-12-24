<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section>
        <header class="border-b border-rpg-wood pb-3">
            <h2 class="font-display text-sm tracking-wider uppercase text-rpg-gold">
                Profile Information
            </h2>

            <p class="mt-1 text-xs text-rpg-muted">
                Update your account's profile information and email address.
            </p>
        </header>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="mt-5 space-y-5"
        >
            <div>
                <InputLabel for="name" value="Name" class="!text-rpg-muted !text-xs uppercase tracking-wider" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1 block w-full !bg-rpg-inset !border-rpg-wood !text-rpg-text focus:!border-rpg-gold focus:!ring-rpg-gold/30"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-2 !text-rpg-wax-red-bright" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" class="!text-rpg-muted !text-xs uppercase tracking-wider" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full !bg-rpg-inset !border-rpg-wood !text-rpg-text focus:!border-rpg-gold focus:!ring-rpg-gold/30"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-2 !text-rpg-wax-red-bright" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-xs text-rpg-text">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="underline text-rpg-gold hover:text-rpg-text"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-xs font-medium text-[#7ed19a]"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <button
                    type="submit"
                    class="rpg-btn px-4 py-2 text-xs font-semibold uppercase tracking-wider"
                    :disabled="form.processing"
                >
                    Save
                </button>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-xs text-[#7ed19a]"
                    >
                        Saved.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
