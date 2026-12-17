<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { AppButton, AppInput } from '@/components/atoms';
import { FormField, PasswordField, SurfaceCard } from '@/components/molecules';
import { csrfToken } from '@/routes';
import { store } from '@/routes/login';

const page = usePage();
const form = useForm({ username: '', password: '' });
const showUsernameWarning = ref(false);
const showPasswordWarning = ref(false);

const usernameError = computed(
    () =>
        form.errors.username ||
        (showUsernameWarning.value && !form.username.trim()
            ? 'Masukkan username Anda.'
            : ''),
);
const passwordError = computed(
    () =>
        form.errors.password ||
        (showPasswordWarning.value && !form.password.trim()
            ? 'Masukkan password Anda.'
            : ''),
);

const submit = async () => {
    form.clearErrors();
    showUsernameWarning.value = form.username.trim() === '';
    showPasswordWarning.value = form.password.trim() === '';

    if (showUsernameWarning.value || showPasswordWarning.value) {
        document
            .getElementById(showUsernameWarning.value ? 'username' : 'password')
            ?.focus();

        return;
    }

    const response = await fetch(csrfToken.url(), {
        method: 'GET',
        credentials: 'same-origin',
    });

    if (!response.ok) {
        window.location.reload();

        return;
    }

    form.post(store.url(), {
        onError: (errors) => {
            document
                .getElementById(errors.username ? 'username' : 'password')
                ?.focus();
        },
    });
};

function removeUsernameWhitespace(event: Event) {
    const input = event.target as HTMLInputElement;
    form.username = input.value.replace(/\s/g, '');
}
</script>

<template>
    <main class="login-page">
        <SurfaceCard class="login-card">
            <div class="login-brand">
                <img src="/favicon.svg" alt="" width="40" height="40" />
                <span>{{ page.props.name }}</span>
            </div>
            <h1 class="title">Masuk ke akun Anda</h1>
            <p class="login-description">
                Lihat jadwal dan ajukan peminjaman ruangan.
            </p>

            <form novalidate @submit.prevent="submit">
                <FormField
                    label="Username"
                    for-id="username"
                    :error="usernameError"
                    required
                >
                    <AppInput
                        id="username"
                        :aria-invalid="!!usernameError"
                        :aria-describedby="
                            usernameError ? 'username-error' : undefined
                        "
                        v-model="form.username"
                        type="text"
                        placeholder="Masukkan username"
                        autocapitalize="none"
                        autocorrect="off"
                        autocomplete="username"
                        :spellcheck="false"
                        @keydown.space.prevent
                        @input="removeUsernameWhitespace"
                        required
                    />
                </FormField>

                <PasswordField
                    id="password"
                    v-model="form.password"
                    autocomplete="current-password"
                    label="Password"
                    :error="passwordError"
                    placeholder="Masukkan password"
                    required
                />

                <AppButton type="submit" block :disabled="form.processing">
                    {{ form.processing ? 'Sedang masuk…' : 'Masuk' }}
                </AppButton>
            </form>
            <p class="login-help">Jika Anda tidak bisa masuk, hubungi admin.</p>
        </SurfaceCard>
    </main>
</template>

<style scoped>
* {
    box-sizing: border-box;
}
.login-page {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    min-height: 100dvh;
    padding: var(--ui-page-padding);
    background: var(--ui-background);
}
.login-card {
    width: 100%;
    max-width: 440px;
    padding: var(--ui-card-padding);
}
.login-brand {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: var(--ui-label-gap);
    margin-bottom: var(--ui-gap);
    color: var(--ui-heading);
    font-size: 18px;
    font-weight: 600;
    text-align: center;
    overflow-wrap: anywhere;
}
.title {
    margin-bottom: var(--ui-copy-gap);
    color: var(--ui-heading);
    font-size: 26px;
    font-weight: 600;
    line-height: 1.25;
    letter-spacing: -0.025em;
    text-align: center;
}
.login-description {
    margin-bottom: var(--ui-field-gap);
    color: var(--ui-muted);
    text-align: center;
}
.login-help {
    margin-top: var(--ui-field-gap);
    padding-top: var(--ui-field-gap);
    border-top: 1px solid var(--ui-border);
    color: var(--ui-muted);
    font-size: 13px;
    text-align: center;
}
</style>
