<script setup lang="ts">
import { X } from '@lucide/vue';
import { useMediaQuery } from '@vueuse/core';
import { ref } from 'vue';
import { AddButton } from '@/components/atoms';
import UserBookingForm from '@/components/organisms/UserBookingForm.vue';
import { index as bookingIndex } from '@/routes/booking';
import type { BookingRoom } from '@/types/room';

defineProps<{ rooms: BookingRoom[] }>();
const dialog = ref<HTMLDialogElement | null>(null);
const started = ref(false);
const isMobile = useMediaQuery('(max-width: 768px)');

function open() {
    started.value = true;
    dialog.value?.showModal();
}
</script>

<template>
    <div class="contents">
        <AddButton
            v-if="!isMobile"
            label="Peminjaman"
            :show-verb="false"
            :href="bookingIndex.url()"
            size="sm"
        />
        <AddButton
            v-else
            label="Peminjaman"
            :show-verb="false"
            size="sm"
            aria-label="Ajukan Peminjaman"
            aria-haspopup="dialog"
            @click="open"
        />
        <Teleport to="body">
            <dialog
                ref="dialog"
                aria-label="Ajukan Peminjaman"
                class="booking-sheet"
            >
                <header
                    class="flex items-center justify-between gap-3 border-b px-4 py-2"
                >
                    <h2 class="text-lg font-bold text-slate-900">
                        Ajukan Peminjaman
                    </h2>
                    <button
                        type="button"
                        class="grid size-11 place-items-center rounded-lg text-slate-600"
                        aria-label="Tutup formulir"
                        @click="dialog?.close()"
                    >
                        <X :size="20" aria-hidden="true" />
                    </button>
                </header>
                <UserBookingForm
                    v-if="started"
                    :rooms="rooms"
                    sheet
                    @success="dialog?.close()"
                />
            </dialog>
        </Teleport>
    </div>
</template>

<style scoped>
:deep(.add-action--link) {
    display: inline-flex;
    min-height: 36px;
    border-radius: var(--ui-radius);
}

.booking-sheet {
    position: fixed;
    inset: auto 0 0;
    margin: 0;
    width: 100%;
    max-width: none;
    height: 92dvh;
    max-height: calc(100dvh - env(safe-area-inset-top) - 12px);
    overflow: clip;
    border: 0;
    border-radius: 20px 20px 0 0;
    padding: 0;
    background: var(--ui-surface);
}
.booking-sheet[open] {
    display: flex;
    flex-direction: column;
}
.booking-sheet::backdrop {
    background: rgb(15 23 42 / 45%);
}
@media (width > 768px) {
    .booking-sheet {
        inset: 0;
        margin: auto;
        max-width: var(--ui-form-width);
        border-radius: var(--ui-card-radius);
    }
}
</style>
