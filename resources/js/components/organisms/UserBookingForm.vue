<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { computed, onMounted, ref, toRef, watch } from 'vue';
import { VCalendarInput } from '@/components/atoms';
import {
    BannerUploadField,
    PageHeader,
    RoomSummaryCard,
} from '@/components/molecules';
import { AppModal } from '@/components/organisms';
import { useBookingAvailability } from '@/composables/useBookingAvailability';
import { localDateString } from '@/lib/dates';
import { store } from '@/routes/booking';
import type { BookingRoom } from '@/types/room';

const today = localDateString();

const showSuccessDialog = ref(false);

const emit = defineEmits<{ success: [] }>();
const { rooms, sheet = false } = defineProps<{
    sheet?: boolean;
    rooms: BookingRoom[];
}>();

const form = useForm({
    room_id: null as number | null,
    date: '',
    start_time: '',
    end_time: '',
    title: '',
    participants: null as number | null,
    request: '',
    banner: null as File | null,
});

const submitted = ref(false);

const hasWarning = (field: string): boolean => {
    if (form.errors[field as keyof typeof form.errors]) {
        return true;
    }

    if (!submitted.value) {
        return false;
    }

    switch (field) {
        case 'room_id':
            return form.room_id === null;
        case 'date':
            return !form.date || form.date < today;
        case 'start_time':
            return !form.start_time;
        case 'end_time':
            return !form.end_time || isInvalidTimeRange.value;
        case 'title':
            return !form[field];
        case 'participants':
            return !form.participants || form.participants < 1;
        default:
            return false;
    }
};

const {
    bookedIntervals,
    isLoading: isLoadingAvailability,
    loadError: availabilityError,
    availableStartTimes,
    availableEndTimes,
    startRules,
    endRules,
} = useBookingAvailability({
    roomId: toRef(form, 'room_id'),
    date: toRef(form, 'date'),
    startTime: toRef(form, 'start_time'),
    endTime: toRef(form, 'end_time'),
});

const submitBooking = () => {
    submitted.value = true;
    form.clearErrors();

    if (
        hasWarning('room_id') ||
        hasWarning('date') ||
        hasWarning('start_time') ||
        hasWarning('end_time') ||
        hasWarning('title') ||
        hasWarning('participants') ||
        isInvalidTimeRange.value
    ) {
        return;
    }

    form.post(store.url(), {
        forceFormData: true,
        preserveScroll: sheet,
        onSuccess: () => {
            if (sheet) {
                emit('success');
            } else {
                showSuccessDialog.value = true;
            }

            form.reset();
            submitted.value = false;
        },
    });
};

const isInvalidTimeRange = computed(() => {
    if (!form.start_time || !form.end_time) {
        return false;
    }

    return form.end_time <= form.start_time;
});

const selectedRoom = computed(() => {
    return rooms.find((room) => room.id === form.room_id);
});

const hasDisplay = computed(() => {
    return selectedRoom.value?.has_display ?? false;
});

onMounted(() => {
    const savedRoomId = localStorage.getItem('booking_room_id');

    if (!savedRoomId) {
        return;
    }

    const roomId = Number(savedRoomId);

    const roomExists = rooms.some((room) => room.id === roomId);

    if (roomExists) {
        form.room_id = roomId;
    } else {
        localStorage.removeItem('booking_room_id');
        form.room_id = null;
    }
});

watch(
    () => form.room_id,
    () => {
        form.clearErrors('room_id');
    },
);

watch([() => form.room_id, () => form.date], () => {
    form.start_time = '';
    form.end_time = '';
});

watch(
    () => form.room_id,
    (roomId) => {
        if (roomId !== null) {
            localStorage.setItem('booking_room_id', String(roomId));
        }
    },
);

watch(hasDisplay, (roomHasDisplay) => {
    if (!roomHasDisplay && form.banner) {
        form.banner = null;
        form.clearErrors('banner');
    }
});
</script>

<template>
    <div
        class="app-page booking-page"
        :class="{ 'booking-form--sheet': sheet }"
    >
        <PageHeader v-if="!sheet" title="Formulir Peminjaman" />

        <div class="page-card">
            <form
                class="booking-card ui-card ui-card-body"
                novalidate
                @submit.prevent="submitBooking"
            >
                <div class="booking-fields">
                    <fieldset
                        class="room-selector"
                        :class="{ warning: hasWarning('room_id') }"
                    >
                        <legend>Ruangan <span class="required">*</span></legend>
                        <div class="room-options">
                            <label
                                v-for="room in rooms"
                                :key="room.id"
                                class="room-option room-option--booking"
                            >
                                <input
                                    v-model="form.room_id"
                                    type="radio"
                                    name="room_id"
                                    :value="room.id"
                                    :aria-invalid="hasWarning('room_id')"
                                    :aria-describedby="
                                        hasWarning('room_id')
                                            ? 'room-error'
                                            : undefined
                                    "
                                />
                                <span>
                                    <span class="block">{{ room.name }}</span>
                                    <span
                                        class="block text-xs font-normal text-slate-500"
                                    >
                                        {{ room.capacity }} orang ·
                                        {{ room.location }}
                                    </span>
                                </span>
                            </label>
                        </div>
                        <RoomSummaryCard
                            v-if="selectedRoom"
                            class="mt-4"
                            :room="selectedRoom"
                        />
                        <p
                            v-if="form.errors.room_id"
                            id="room-error"
                            class="warning-text"
                        >
                            {{ form.errors.room_id }}
                        </p>
                        <p
                            v-else-if="hasWarning('room_id')"
                            id="room-error"
                            class="warning-text"
                        >
                            Ruangan wajib dipilih.
                        </p>
                    </fieldset>

                    <div
                        class="form-group"
                        :class="{ warning: hasWarning('date') }"
                    >
                        <label> Tanggal <span class="required">*</span> </label>
                        <VCalendarInput
                            v-model="form.date"
                            mode="date"
                            :min-date="today"
                            :invalid="hasWarning('date')"
                        />
                        <p
                            v-if="form.date && form.date < today"
                            class="warning-text"
                        >
                            Tanggal tidak boleh kurang dari hari ini.
                        </p>
                        <p v-else-if="hasWarning('date')" class="warning-text">
                            Tanggal wajib diisi.
                        </p>
                    </div>

                    <div class="booking-time-row">
                        <div
                            class="form-group"
                            :class="{ warning: hasWarning('start_time') }"
                        >
                            <label>
                                Dari Jam <span class="required">*</span>
                            </label>
                            <VCalendarInput
                                v-model="form.start_time"
                                mode="time"
                                :rules="startRules"
                                :disabled="
                                    !form.room_id ||
                                    !form.date ||
                                    isLoadingAvailability ||
                                    Boolean(availabilityError) ||
                                    availableStartTimes.length === 0
                                "
                                :invalid="hasWarning('start_time')"
                            />
                            <p
                                v-if="form.errors.start_time"
                                class="warning-text"
                            >
                                {{ form.errors.start_time }}
                            </p>
                            <p
                                v-else-if="hasWarning('start_time')"
                                class="warning-text"
                            >
                                Waktu mulai wajib dipilih.
                            </p>
                        </div>

                        <div
                            class="form-group"
                            :class="{ warning: hasWarning('end_time') }"
                        >
                            <label>
                                Sampai Jam <span class="required">*</span>
                            </label>
                            <VCalendarInput
                                v-model="form.end_time"
                                mode="time"
                                :rules="endRules"
                                :disabled="
                                    !form.start_time ||
                                    isLoadingAvailability ||
                                    Boolean(availabilityError) ||
                                    availableEndTimes.length === 0
                                "
                                :invalid="hasWarning('end_time')"
                            />

                            <p v-if="isInvalidTimeRange" class="warning-text">
                                Waktu selesai harus lebih besar dari waktu mulai
                            </p>

                            <p v-if="form.errors.end_time" class="warning-text">
                                {{ form.errors.end_time }}
                            </p>

                            <p
                                v-else-if="hasWarning('end_time')"
                                class="warning-text"
                            >
                                Waktu selesai wajib dipilih.
                            </p>
                        </div>
                    </div>

                    <p
                        v-if="isLoadingAvailability"
                        class="availability-message"
                    >
                        Memuat jam yang tersedia...
                    </p>
                    <p v-else-if="availabilityError" class="warning-text">
                        {{ availabilityError }} Muat ulang halaman untuk mencoba
                        lagi.
                    </p>
                    <p
                        v-else-if="
                            form.room_id &&
                            form.date &&
                            availableStartTimes.length === 0
                        "
                        class="warning-text"
                    >
                        Tidak ada jam yang tersedia pada tanggal ini.
                    </p>
                    <p
                        v-else-if="
                            form.room_id && form.date && bookedIntervals.length
                        "
                        class="availability-message"
                    >
                        Jam yang sudah terbooking otomatis disembunyikan dari
                        pilihan.
                    </p>

                    <div
                        class="form-group"
                        :class="{ warning: hasWarning('title') }"
                    >
                        <label>
                            Judul Rapat <span class="required">*</span>
                        </label>
                        <input type="text" v-model="form.title" />
                        <p v-if="hasWarning('title')" class="warning-text">
                            Judul rapat wajib diisi.
                        </p>
                    </div>

                    <div
                        class="form-group"
                        :class="{ warning: hasWarning('participants') }"
                    >
                        <label>
                            Jumlah Orang <span class="required">*</span>
                        </label>
                        <input
                            type="number"
                            min="1"
                            v-model.number="form.participants"
                        />
                        <p
                            v-if="hasWarning('participants')"
                            class="warning-text"
                        >
                            Jumlah orang wajib diisi dan minimal 1.
                        </p>
                    </div>

                    <div class="form-group">
                        <label>Permintaan Khusus</label>
                        <textarea
                            rows="3"
                            placeholder="contoh: penataan meja dan kursi"
                            v-model="form.request"
                        ></textarea>
                    </div>

                    <BannerUploadField
                        v-if="hasDisplay"
                        v-model="form.banner"
                        :error="form.errors.banner"
                        :disabled="form.processing"
                        @change="form.clearErrors('banner')"
                    />
                </div>
                <div class="button-wrapper">
                    <button type="submit" :disabled="form.processing">
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : sheet
                                  ? 'Ajukan Peminjaman'
                                  : 'Booking'
                        }}
                    </button>
                </div>
            </form>
        </div>

        <AppModal
            v-if="showSuccessDialog"
            title="Booking Berhasil Diajukan"
            max-width="md"
            @close="showSuccessDialog = false"
        >
            <div class="text-center">
                <div class="dialog-icon" aria-hidden="true">
                    <Check :size="36" :stroke-width="3" />
                </div>
                <p>
                    Permintaan peminjaman ruangan telah berhasil dikirim dan
                    sedang menunggu persetujuan admin.
                </p>
            </div>
            <template #actions
                ><button type="button" @click="showSuccessDialog = false">
                    Tutup
                </button></template
            >
        </AppModal>
    </div>
</template>

<style scoped>
.room-selector {
    min-width: 0;
    margin: 0 0 var(--ui-field-gap);
    padding: 0;
    border: 0;
}

.room-selector legend {
    margin-bottom: var(--ui-label-gap);
}

.room-option--booking {
    font-weight: 600;
    cursor: pointer;
}

.room-option--booking input {
    width: 18px;
    height: 18px;
    padding: 0;
    accent-color: #173b7a;
}

.form-group {
    display: flex;
    flex-direction: column;
    min-width: 0;
    margin-bottom: var(--ui-field-gap);
}

.booking-time-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--ui-field-gap);
}

.form-group label {
    font-weight: 600;
    margin-bottom: var(--ui-label-gap);
    color: #2c2c2c;
}

input:not([type='radio']),
select,
textarea {
    width: 100%;
    min-height: var(--ui-control-height);
    padding: 10px 12px;
    border: 1px solid var(--ui-border);
    border-radius: 8px;
    background: white;
    font-size: 14px;
    box-sizing: border-box;
}

.form-group.warning input,
.form-group.warning select,
.room-selector.warning .room-option,
.form-group.warning textarea {
    border: 1px solid #dc3545;
    background: #fff5f5;
}

.required {
    color: #dc3545;
}

.warning-text {
    margin-top: var(--ui-copy-gap);
    color: #dc3545;
    font-size: 13px;
}

.availability-message {
    margin: 0 0 var(--ui-field-gap);
    color: #475569;
    font-size: 13px;
}

textarea {
    resize: vertical;
}

.button-wrapper {
    display: flex;
    justify-content: flex-end;
}

button {
    min-height: var(--ui-control-height);
    background: var(--ui-primary);
    color: white;
    border: none;
    border-radius: var(--ui-radius);
    padding: 10px 16px;
    cursor: pointer;
    font-weight: bold;
    transition: 0.2s;
}

button:hover {
    background: var(--ui-primary-hover);
}

@media (max-width: 768px) {
    input:not([type='radio']),
    textarea {
        font-size: 16px;
    }
}

.error {
    margin-top: var(--ui-copy-gap);
    color: #dc3545;
    font-size: 13px;
}

.dialog-icon {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    background: #28a745;
    color: white;

    margin: 0 auto var(--ui-field-gap);

    display: flex;
    justify-content: center;
    align-items: center;
}

.booking-form--sheet,
.booking-form--sheet .page-card,
.booking-form--sheet .booking-card {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
}
.booking-form--sheet .booking-card {
    border: 0;
    padding: 0;
    box-shadow: none;
}
.booking-form--sheet .booking-fields {
    flex: 1;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 16px;
}
.booking-form--sheet .button-wrapper {
    border-top: 1px solid var(--ui-border);
    padding: 12px 16px max(12px, env(safe-area-inset-bottom));
}
.booking-form--sheet .button-wrapper button {
    width: 100%;
}
</style>
