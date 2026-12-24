<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header class="border-b border-rpg-wood pb-3">
            <h2 class="font-display text-sm tracking-wider uppercase text-rpg-gold">
                Update Password
            </h2>

            <p class="mt-1 text-xs text-rpg-muted">
                Ensure your account is using a long, random password to stay
                secure.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-5 space-y-5">
            <div>
                <InputLabel for="current_password" value="Current Password" class="!text-rpg-muted !text-xs uppercase tracking-wider" />

                <TextInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    class="mt-1 block w-full !bg-rpg-inset !border-rpg-wood !text-rpg-text focus:!border-rpg-gold focus:!ring-rpg-gold/30"
                    autocomplete="current-password"
                />

                <InputError
                    :message="form.errors.current_password"
                    class="mt-2 !text-rpg-wax-red-bright"
                />
            </div>

            <div>
                <InputLabel for="password" value="New Password" class="!text-rpg-muted !text-xs uppercase tracking-wider" />

                <TextInput
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    class="mt-1 block w-full !bg-rpg-inset !border-rpg-wood !text-rpg-text focus:!border-rpg-gold focus:!ring-rpg-gold/30"
                    autocomplete="new-password"
                />

                <InputError :message="form.errors.password" class="mt-2 !text-rpg-wax-red-bright" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Confirm Password"
                    class="!text-rpg-muted !text-xs uppercase tracking-wider"
                />

                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    class="mt-1 block w-full !bg-rpg-inset !border-rpg-wood !text-rpg-text focus:!border-rpg-gold focus:!ring-rpg-gold/30"
                    autocomplete="new-password"
                />

                <InputError
                    :message="form.errors.password_confirmation"
                    class="mt-2 !text-rpg-wax-red-bright"
                />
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
