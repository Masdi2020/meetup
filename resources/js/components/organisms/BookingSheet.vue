<script setup lang="ts">
import { X } from '@lucide/vue';
import { ref } from 'vue';
import { AddButton } from '@/components/atoms';
import UserBookingForm from '@/components/organisms/UserBookingForm.vue';
import type { BookingRoom } from '@/types/room';

defineProps<{ rooms: BookingRoom[] }>();
const dialog = ref<HTMLDialogElement | null>(null);
const started = ref(false);

function open() {
    started.value = true;
    dialog.value?.showModal();
}
</script>

<template>
    <div class="contents">
        <AddButton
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
@media (prefers-reduced-motion: no-preference) {
    .booking-sheet[open] {
        animation: sheet-in 200ms ease-out;
    }
    @keyframes sheet-in {
        from {
            transform: translateY(100%);
        }
    }
}
</style>
