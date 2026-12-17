<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import { PageHeader, PasswordField } from '@/components/molecules';
import { update, password } from '@/routes/profile';
import type { ProfilePageProps } from '@/types/auth';

const page = usePage();
const props = page.props as unknown as ProfilePageProps;

const form = useForm({
    name: props.user?.name ?? '',
    username: props.user?.username ?? '',
    current_password: '',
    password: '',
    password_confirmation: '',
});

const originalProfile = ref({
    name: props.user?.name ?? '',
    username: props.user?.username ?? '',
});

const activeTab = ref<'profile' | 'password'>('profile');

const profileChanged = computed(() => {
    return (
        form.name !== originalProfile.value.name ||
        form.username !== originalProfile.value.username
    );
});

const profileCard = ref<HTMLElement | null>(null);

async function focusInvalidField() {
    await nextTick();
    profileCard.value
        ?.querySelector<HTMLInputElement>('input[aria-invalid="true"]')
        ?.focus();
}

function saveProfile() {
    form.post(update.url(), {
        preserveState: true,
        preserveScroll: true,
        only: ['errors', 'flash', 'auth', 'user'],
        onError: focusInvalidField,
        onSuccess: () => {
            originalProfile.value = {
                name: form.name,
                username: form.username,
            };
        },
    });
}

function removeUsernameWhitespace(event: Event) {
    const input = event.target as HTMLInputElement;
    form.username = input.value.replace(/\s/g, '');
}

function changePassword() {
    form.put(password.url(), {
        preserveState: true,
        preserveScroll: true,
        only: ['errors', 'flash'],
        onError: focusInvalidField,
        onSuccess: () => {
            form.current_password = '';
            form.password = '';
            form.password_confirmation = '';
        },
    });
}
</script>

<template>
    <div class="app-page profile-page">
        <PageHeader
            title="Pengaturan Profil"
            description="Kelola nama, username, dan password Anda."
        />

        <div ref="profileCard" class="profile-card ui-card ui-card-body">
            <div class="tabs">
                <button
                    :aria-pressed="activeTab === 'profile'"
                    :class="{ active: activeTab === 'profile' }"
                    @click="activeTab = 'profile'"
                >
                    Profil
                </button>
                <button
                    :aria-pressed="activeTab === 'password'"
                    :class="{ active: activeTab === 'password' }"
                    @click="activeTab = 'password'"
                >
                    Ganti Password
                </button>
            </div>

            <div class="content">
                <form
                    v-if="activeTab === 'profile'"
                    @submit.prevent="saveProfile"
                >
                    <div class="field">
                        <label for="profile-name">Nama</label>
                        <input
                            id="profile-name"
                            :aria-invalid="!!form.errors.name"
                            :aria-describedby="
                                form.errors.name
                                    ? 'profile-name-error'
                                    : undefined
                            "
                            v-model="form.name"
                            type="text"
                            required
                        />
                        <p
                            v-if="form.errors.name"
                            id="profile-name-error"
                            role="alert"
                            class="error"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="field">
                        <label for="profile-username">Username</label>
                        <input
                            id="profile-username"
                            :aria-invalid="!!form.errors.username"
                            :aria-describedby="
                                form.errors.username
                                    ? 'profile-username-error'
                                    : undefined
                            "
                            v-model="form.username"
                            type="text"
                            autocapitalize="none"
                            autocorrect="off"
                            autocomplete="username"
                            :spellcheck="false"
                            @keydown.space.prevent
                            @input="removeUsernameWhitespace"
                            required
                        />
                        <p
                            v-if="form.errors.username"
                            id="profile-username-error"
                            role="alert"
                            class="error"
                        >
                            {{ form.errors.username }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="!profileChanged || form.processing"
                    >
                        Simpan Profil
                    </button>
                </form>

                <form
                    v-if="activeTab === 'password'"
                    @submit.prevent="changePassword"
                >
                    <PasswordField
                        id="current-password"
                        v-model="form.current_password"
                        label="Password Lama"
                        :error="form.errors.current_password"
                        autocomplete="current-password"
                        required
                    />

                    <PasswordField
                        id="new-password"
                        v-model="form.password"
                        label="Password Baru"
                        :error="form.errors.password"
                        autocomplete="new-password"
                        required
                    />

                    <PasswordField
                        id="confirm-password"
                        v-model="form.password_confirmation"
                        label="Ulangi Password Baru"
                        :error="form.errors.password_confirmation"
                        autocomplete="new-password"
                        required
                    />

                    <button type="submit" :disabled="form.processing">
                        Ubah Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>

<style scoped>
.content form {
    display: grid;
    gap: var(--ui-field-gap);
}
.content :deep(.form-field) {
    margin-bottom: 0;
}

.tabs {
    display: flex;
    gap: var(--ui-action-gap);
    flex-wrap: wrap;
    margin: 0 0 var(--ui-gap);
}

.tabs button {
    min-height: var(--ui-control-height);
    padding: 10px 16px;
    border: 1px solid var(--ui-control-border);
    background: white;
    border-radius: var(--ui-radius);
    cursor: pointer;
    transition: background-color 0.15s ease;
}

.tabs button.active {
    background: var(--ui-primary);
    color: white;
    border-color: transparent;
}

.content {
    display: grid;
    gap: var(--ui-field-gap);
}

.field {
    display: grid;
    gap: var(--ui-label-gap);
}

.field label {
    font-weight: 600;
}

.field input {
    width: 100%;
    border: 1px solid var(--ui-control-border);
    border-radius: var(--ui-radius);
    min-height: var(--ui-control-height);
    padding: 10px 12px;
}

.error {
    color: var(--ui-danger);
    font-size: 13px;
}

button[type='submit'] {
    width: fit-content;
    min-height: var(--ui-control-height);
    padding: 10px 16px;
    border: none;
    border-radius: var(--ui-radius);
    background: var(--ui-primary);
    color: white;
    cursor: pointer;
}

button[type='submit']:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}
</style>
