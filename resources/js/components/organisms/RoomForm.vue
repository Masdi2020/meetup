<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Check, X } from '@lucide/vue';
import { useId } from 'vue';
import { AppButton, AppInput } from '@/components/atoms';
import RoomStatusSwitch from '@/components/atoms/RoomStatusSwitch.vue';
import { CheckboxGroup, FormField } from '@/components/molecules';
import { store, update } from '@/routes/admin/rooms';
import type { AdminRoom, FacilityOption } from '@/types/admin';

const props = defineProps<{
    compact?: boolean;
    room: AdminRoom | null;
    facilities: FacilityOption[];
}>();
const emit = defineEmits<{ close: [] }>();
const id = useId();
const originalRoom = props.room;
const form = useForm({
    name: props.room?.name ?? '',
    location: props.room?.location ?? '',
    capacity: props.room?.capacity ?? 1,
    facilities: [...(props.room?.facility_ids ?? [])],
    is_available: props.room?.is_available ?? true,
});

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') };

    if (!originalRoom) {
        form.post(store.url(), options);

        return;
    }

    const changes: Partial<ReturnType<typeof form.data>> = {};

    if (form.name.trim() !== originalRoom.name.trim()) {
        changes.name = form.name.trim();
    }

    if (form.location.trim() !== originalRoom.location.trim()) {
        changes.location = form.location.trim();
    }

    if (Number(form.capacity) !== originalRoom.capacity) {
        changes.capacity = Number(form.capacity);
    }

    if (
        form.facilities.length !== originalRoom.facility_ids.length ||
        form.facilities.some((id) => !originalRoom.facility_ids.includes(id))
    ) {
        changes.facilities = form.facilities;
    }

    if (Object.keys(changes).length === 0) {
        emit('close');

        return;
    }

    form.transform(() => changes).patch(update.url(originalRoom.id), options);
}
</script>

<template>
    <form @submit.prevent="submit">
        <fieldset v-if="compact" :disabled="form.processing" class="min-w-0">
            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-2">
                <input
                    v-model="form.name"
                    aria-label="Nama Ruangan"
                    placeholder="Nama ruangan"
                    class="font-semibold inline-field"
                    required
                    maxlength="255"
                />
                <div class="flex gap-1">
                    <button
                        type="button"
                        aria-label="Batal"
                        title="Batal"
                        class="grid size-9 place-items-center rounded-md border text-slate-600"
                        @click="emit('close')"
                    >
                        <X :size="18" />
                    </button>
                    <button
                        type="submit"
                        aria-label="Simpan"
                        title="Simpan"
                        class="grid size-9 place-items-center rounded-md bg-blue-600 text-white"
                    >
                        <Check :size="18" />
                    </button>
                </div>
            </div>
            <div
                class="mt-2 grid grid-cols-[minmax(0,1fr)_minmax(4.5rem,6rem)_auto] items-center gap-2"
            >
                <input
                    v-model="form.location"
                    aria-label="Lokasi"
                    placeholder="Lokasi"
                    class="inline-field"
                    maxlength="255"
                    required
                />
                <input
                    v-model="form.capacity"
                    aria-label="Kapasitas"
                    type="number"
                    min="1"
                    class="inline-field"
                    required
                />
                <span class="text-sm text-slate-600">orang</span>
            </div>
            <fieldset
                class="mt-2 grid min-w-0 grid-cols-[repeat(auto-fit,minmax(min(100%,5.5rem),1fr))] gap-1"
            >
                <legend class="sr-only">Fasilitas</legend>
                <label
                    v-for="facility in facilities"
                    :key="facility.id"
                    class="flex min-h-8 items-center gap-1 rounded-md border px-1.5 text-xs wrap-anywhere has-checked:border-blue-300 has-checked:bg-blue-50"
                >
                    <input
                        v-model="form.facilities"
                        type="checkbox"
                        :value="facility.id"
                    />{{ facility.name }}
                </label>
                <span v-if="!facilities.length" class="text-xs"
                    >Belum ada fasilitas</span
                >
            </fieldset>
            <p
                v-for="(error, field) in form.errors"
                :key="field"
                role="alert"
                class="text-sm text-red-700"
            >
                {{ error }}
            </p>
        </fieldset>
        <fieldset v-else class="space-y-field" :disabled="form.processing">
            <FormField
                label="Nama Ruangan"
                :for-id="id + '-name'"
                :error="form.errors.name"
                appearance="admin"
                required
            >
                <AppInput
                    :id="id + '-name'"
                    v-model="form.name"
                    appearance="admin"
                    required
                />
            </FormField>
            <div class="grid gap-field md:grid-cols-2">
                <FormField
                    label="Lokasi"
                    :for-id="id + '-location'"
                    :error="form.errors.location"
                    appearance="admin"
                    required
                >
                    <AppInput
                        :id="id + '-location'"
                        v-model="form.location"
                        appearance="admin"
                        required
                    />
                </FormField>
                <FormField
                    label="Kapasitas"
                    :for-id="id + '-capacity'"
                    :error="form.errors.capacity"
                    appearance="admin"
                    required
                >
                    <AppInput
                        :id="id + '-capacity'"
                        v-model="form.capacity"
                        appearance="admin"
                        type="number"
                        min="1"
                        required
                    />
                </FormField>
            </div>
            <CheckboxGroup
                v-model="form.facilities"
                label="Fasilitas"
                :options="facilities"
            />
            <p v-if="form.errors.facilities" class="text-sm text-red-700">
                {{ form.errors.facilities }}
            </p>
            <div>
                <div
                    v-if="!room"
                    class="flex items-center justify-between border-t pt-1"
                >
                    <span class="text-sm font-medium">Status</span>
                    <RoomStatusSwitch
                        :active="form.is_available"
                        :room-name="form.name || 'ruangan'"
                        :disabled="form.processing"
                        @click="form.is_available = !form.is_available"
                    />
                </div>
                <div class="flex justify-end gap-action">
                    <AppButton
                        type="button"
                        variant="neutral"
                        size="sm"
                        @click="emit('close')"
                        >Batal</AppButton
                    >
                    <AppButton type="submit" size="sm">{{
                        room ? 'Simpan' : 'Tambah Ruangan'
                    }}</AppButton>
                </div>
            </div>
        </fieldset>
    </form>
</template>

<style scoped>
.inline-field {
    width: 100%;
    min-width: 0;
    min-height: 44px;
    padding: 8px 10px;
    border: 1px solid var(--ui-border);
    border-radius: 8px;
    background: var(--ui-surface);
    font-size: 16px;
}
.inline-field:focus {
    border-color: var(--ui-primary);
    outline: 2px solid var(--ui-primary);
    outline-offset: 1px;
}
</style>
