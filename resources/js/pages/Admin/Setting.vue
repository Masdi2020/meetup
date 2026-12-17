<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { AppButton, AppInput } from '@/components/atoms';
import { FormField, PageHeader } from '@/components/molecules';
import { update } from '@/routes/admin/settings';
const props = defineProps<{
    settings: {
        appName: string;
        sessionTimeout: number;
    };
}>();

const form = useForm({
    ...props.settings,
});

const page = usePage<{ name: string }>();

function save() {
    form.put(update.url(), {
        onError: (errors) => {
            document
                .getElementById(errors.appName ? 'app-name' : 'session-timeout')
                ?.focus();
        },
        onSuccess: () => {
            page.props.name = form.appName;
            document.title = form.appName;
        },
    });
}
</script>

<template>
    <form class="app-page max-w-(--ui-form-width)" @submit.prevent="save">
        <PageHeader
            title="Pengaturan"
            description="Konfigurasi aplikasi peminjaman ruangan."
        />

        <!-- Informasi -->

        <div class="ui-card">
            <div class="ui-card-header">
                <h2 class="text-lg font-semibold">Informasi Sistem</h2>
            </div>

            <div class="ui-card-body grid gap-field">
                <FormField
                    label="Nama Aplikasi"
                    for-id="app-name"
                    :error="form.errors.appName"
                    appearance="admin"
                    ><AppInput
                        id="app-name"
                        :aria-invalid="!!form.errors.appName"
                        :aria-describedby="
                            form.errors.appName ? 'app-name-error' : undefined
                        "
                        v-model="form.appName"
                        appearance="admin"
                /></FormField>
            </div>
        </div>

        <!-- Keamanan -->

        <div class="ui-card">
            <div class="ui-card-header">
                <h2 class="text-lg font-semibold">Keamanan</h2>
            </div>

            <div class="ui-card-body">
                <FormField
                    label="Batas Waktu Sesi (Menit)"
                    for-id="session-timeout"
                    :error="form.errors.sessionTimeout"
                    hint="Masukkan 1 hingga 43.200 menit."
                    appearance="admin"
                    ><AppInput
                        id="session-timeout"
                        :aria-invalid="!!form.errors.sessionTimeout"
                        :aria-describedby="
                            form.errors.sessionTimeout
                                ? 'session-timeout-error'
                                : 'session-timeout-hint'
                        "
                        v-model="form.sessionTimeout"
                        type="number"
                        appearance="admin"
                /></FormField>
            </div>
        </div>

        <div class="flex justify-end">
            <AppButton type="submit" :disabled="form.processing" size="lg">
                {{ form.processing ? 'Menyimpan…' : 'Simpan perubahan' }}
            </AppButton>
        </div>
    </form>
</template>
