<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    ActionIconButton,
    AddButton,
    AppButton,
    AppSelect,
    AppTextarea,
    BookingStatusBadge,
} from '@/components/atoms';
import {
    FormField,
    PageHeader,
    PagePagination,
    StatCard,
} from '@/components/molecules';
import {
    AdminBookingCreateModal,
    AdminBookingExportModal,
    AdminSearchPanel,
    AppModal,
    BookingEditModal,
    BookingResults,
    ConfirmModal,
    DetailModal,
} from '@/components/organisms';
import { useAdminFilters } from '@/composables/admin/useAdminFilters';
import { useBookingPageUpdates } from '@/composables/useBookingUpdates';
import { useModalManager } from '@/composables/useModal';
import type { BookingExportOptions } from '@/lib/bookingExport';
import { bookingStatusLabel } from '@/lib/eventStatusLabels';
import {
    index,
    update,
    cancel,
    approve as approveBooking,
    reject as rejectBooking,
    finish,
    destroy,
} from '@/routes/admin/bookings';
import {
    documentation,
    meetingMinutes,
    destroy as destroyResult,
    show as showResult,
} from '@/routes/admin/bookings/results';
import type {
    AdminBookingStatusOption,
    AdminBooking as Booking,
    BookingStats as Stats,
    BorrowerOption,
    Pagination,
    BookingRoomOption as Room,
} from '@/types/admin';
import type { BookingEdit } from '@/types/booking';

const props = defineProps<{
    canDeleteBookings: boolean;
    exportOptions: BookingExportOptions;
    bookings: Pagination<Booking>;
    rooms?: Room[];
    users?: BorrowerOption[];
    statuses?: AdminBookingStatusOption[];
    stats?: Stats;
    filters?: {
        search?: string;
        status?: string;
        room?: string;
    };
}>();

const search = ref(props.filters?.search ?? '');

useBookingPageUpdates(['bookings', 'stats']);
const statusFilter = ref(props.filters?.status ?? '');
const roomFilter = ref(props.filters?.room ?? '');
const { applyFilters, resetFilters, goToPage, loading } = useAdminFilters(
    index.url(),
    {
        debouncedSources: [search],
        instantSources: [statusFilter, roomFilter],
        query: () => ({
            search: search.value,
            status: statusFilter.value,
            room: roomFilter.value,
        }),
        reset: () => {
            search.value = '';
            statusFilter.value = '';
            roomFilter.value = '';
        },
    },
);

const showAddBookingModal = computed(() => isModalOpen('add'));
const { openModal, closeModal, isModalOpen } = useModalManager<
    'add' | 'edit' | 'approve' | 'reject' | 'finish' | 'detail' | 'export'
>();
const showEditBookingModal = computed(() => isModalOpen('edit'));
const showApproveModal = computed(() => isModalOpen('approve'));
const showRejectModal = computed(() => isModalOpen('reject'));
const showFinishModal = computed(() => isModalOpen('finish'));
const showDetailModal = computed(() => isModalOpen('detail'));
const showExportModal = computed(() => isModalOpen('export'));
const selectedBookingId = ref<number | null>(null);
const detailBooking = ref<Booking | null>(null);
const bookingToDelete = ref<Booking | null>(null);
const bookingToCancel = ref<Booking | null>(null);
const isCancellingBooking = ref(false);
const rejectReason = ref('');
const rejectValidationErrors = ref({ reason: '' });
const resultsBusy = ref(false);
const editingBooking = ref<BookingEdit | null>(null);

function openEditBookingModal(booking: Booking) {
    editingBooking.value = {
        id: booking.id,
        room_id: booking.room_id,
        title: booking.activity,
        date: booking.date,
        start_time: booking.start,
        end_time: booking.end,
        participants: booking.participants,
    };
    openModal('edit');
}

function closeEditBookingModal() {
    closeModal();
    editingBooking.value = null;
}

function openCancelBookingModal(booking: Booking) {
    bookingToCancel.value = booking;
}

function closeCancelBookingModal() {
    if (!isCancellingBooking.value) {
        bookingToCancel.value = null;
    }
}

function cancelApprovedBooking() {
    if (!bookingToCancel.value) {
        return;
    }

    isCancellingBooking.value = true;
    router.put(
        cancel.url(bookingToCancel.value.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isCancellingBooking.value = false;
                bookingToCancel.value = null;
            },
        },
    );
}

function openApproveModal(id: number) {
    selectedBookingId.value = id;
    openModal('approve');
}

function closeApproveModal() {
    closeModal();
    selectedBookingId.value = null;
}

function openRejectModal(id: number) {
    selectedBookingId.value = id;
    rejectReason.value = '';
    rejectValidationErrors.value.reason = '';
    openModal('reject');
}

function closeRejectModal() {
    closeModal();
    selectedBookingId.value = null;
    rejectReason.value = '';
    rejectValidationErrors.value.reason = '';
}

function openFinishModal(id: number) {
    selectedBookingId.value = id;
    openModal('finish');
}

function closeFinishModal() {
    closeModal();
    selectedBookingId.value = null;
}

watch(
    () => props.bookings.data,
    (bookings) => {
        if (detailBooking.value) {
            detailBooking.value =
                bookings.find(
                    (booking) => booking.id === detailBooking.value?.id,
                ) ?? null;
        }
    },
);

function openDetailModal(booking: Booking) {
    detailBooking.value = booking;
    openModal('detail');
}

function closeDetailModal() {
    if (resultsBusy.value) {
        return;
    }

    closeModal();
    detailBooking.value = null;
}

function openDeleteModal(booking: Booking) {
    bookingToDelete.value = booking;
}
function closeDeleteModal() {
    bookingToDelete.value = null;
}
function deleteBooking() {
    if (!bookingToDelete.value) {
        return;
    }

    router.delete(destroy.url(bookingToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => closeDeleteModal(),
    });
}
function confirmApprove() {
    if (!selectedBookingId.value) {
        return;
    }

    router.patch(
        approveBooking.url(selectedBookingId.value),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                closeApproveModal();
            },
        },
    );
}

function confirmReject() {
    rejectValidationErrors.value.reason = '';

    if (!rejectReason.value.trim()) {
        rejectValidationErrors.value.reason = 'Alasan penolakan wajib diisi.';

        return;
    }

    if (!selectedBookingId.value) {
        return;
    }

    router.patch(
        rejectBooking.url(selectedBookingId.value),
        { reason: rejectReason.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                closeRejectModal();
            },
        },
    );
}

function confirmFinish() {
    if (!selectedBookingId.value) {
        return;
    }

    router.patch(
        finish.url(selectedBookingId.value),
        {},
        {
            preserveScroll: true,
            onSuccess: () => closeFinishModal(),
        },
    );
}
</script>

<template>
    <div class="app-page">
        <PageHeader
            class="booking-header"
            title="Peminjaman"
            description="Kelola seluruh peminjaman ruangan."
        >
            <div class="flex shrink-0 gap-3">
                <AppButton
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="openModal('export')"
                >
                    Ekspor Data
                </AppButton>
                <AddButton
                    label="Peminjaman"
                    :show-verb="false"
                    aria-haspopup="dialog"
                    size="sm"
                    @click="openModal('add')"
                />
            </div>
        </PageHeader>

        <AdminBookingExportModal
            :open="showExportModal"
            :search="search"
            :room="roomFilter"
            :status="statusFilter"
            :options="exportOptions"
            @close="closeModal"
        />
        <AdminBookingCreateModal
            :open="showAddBookingModal"
            :rooms="rooms"
            :users="users"
            :statuses="statuses"
            @close="closeModal"
        />

        <BookingEditModal
            v-if="showEditBookingModal && editingBooking"
            :key="editingBooking.id"
            :booking="editingBooking"
            :update-url="update.url"
            @close="closeEditBookingModal"
        />

        <DetailModal
            v-if="showDetailModal"
            title="Detail Booking"
            max-width="3xl"
            @close="closeDetailModal"
        >
            <div class="grid grid-cols-2 gap-field wrap-anywhere">
                <div>
                    <p class="text-sm text-gray-500">ID Booking</p>
                    <p class="mt-1 font-medium">{{ detailBooking?.id }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Status</p>
                    <p class="mt-1 font-medium capitalize">
                        <BookingStatusBadge
                            v-if="detailBooking"
                            :status="detailBooking.status"
                        />
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Ruangan</p>
                    <p class="mt-1 font-medium">{{ detailBooking?.room }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Jumlah Peserta</p>
                    <p class="mt-1 font-medium">
                        {{ detailBooking?.participants }} orang
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Tanggal</p>
                    <p class="mt-1 font-medium">{{ detailBooking?.date }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Waktu</p>
                    <p class="mt-1 font-medium">
                        {{ detailBooking?.start }} - {{ detailBooking?.end }}
                    </p>
                </div>
                <div class="col-span-2">
                    <p class="text-sm text-gray-500">Peminjam</p>
                    <p class="mt-1 font-medium">
                        {{ detailBooking?.borrower }}
                    </p>
                </div>
                <div class="col-span-2">
                    <p class="text-sm text-gray-500">Kegiatan</p>
                    <p class="mt-1 font-medium">
                        {{ detailBooking?.activity }}
                    </p>
                </div>
                <div class="col-span-2">
                    <p class="text-sm text-gray-500">Catatan/Request</p>
                    <p class="mt-1 font-medium">
                        {{ detailBooking?.request || '-' }}
                    </p>
                </div>
                <div v-if="detailBooking?.room_has_display" class="col-span-2">
                    <p class="text-sm text-gray-500">Banner display</p>
                    <img
                        v-if="detailBooking.banner"
                        :src="`/storage/${detailBooking.banner.path}`"
                        :alt="detailBooking.banner.original_filename"
                        class="mt-2 max-h-56 w-full rounded-lg border object-contain"
                    />
                    <p v-else class="mt-1 font-medium text-slate-600">
                        Tidak Ada Banner
                    </p>
                </div>
                <div v-if="detailBooking?.processed_notes" class="col-span-2">
                    <p class="text-sm text-gray-500">Processed Note</p>
                    <p class="mt-1 font-medium">
                        {{ detailBooking.processed_notes }}
                    </p>
                </div>
                <div class="col-span-2">
                    <p class="text-sm text-gray-500">Hasil Rapat</p>
                    <BookingResults
                        v-if="detailBooking"
                        :key="detailBooking.id"
                        class="mt-3"
                        :booking-id="detailBooking.id"
                        :routes="{
                            documentation: documentation.url,
                            meetingMinutes: meetingMinutes.url,
                            destroy: destroyResult.url,
                            show: showResult.url,
                        }"
                        :documentations="detailBooking.documentations"
                        :meeting-minutes="detailBooking.meeting_minutes"
                        :meeting-minutes-link="
                            detailBooking.meeting_minutes_link
                        "
                        :editable="detailBooking.status === 'finished'"
                        @busy="resultsBusy = $event"
                    />
                </div>
            </div>
        </DetailModal>

        <ConfirmModal
            v-if="showApproveModal"
            title="Setujui Booking"
            :message="`Booking ID ${selectedBookingId} akan langsung disetujui.`"
            confirm-label="Setujui"
            tone="primary"
            @close="closeApproveModal"
            @confirm="confirmApprove"
        />

        <AppModal
            v-if="showRejectModal"
            title="Tolak Booking"
            max-width="lg"
            @close="closeRejectModal"
        >
            <div class="space-y-field">
                <FormField
                    label="Alasan Penolakan"
                    appearance="admin"
                    required
                    :error="rejectValidationErrors.reason"
                    ><AppTextarea v-model="rejectReason" rows="4"
                /></FormField>

                <div class="flex justify-end gap-action">
                    <AppButton
                        type="button"
                        variant="neutral"
                        size="sm"
                        @click="closeRejectModal"
                    >
                        Batal
                    </AppButton>
                    <AppButton
                        type="button"
                        variant="danger"
                        size="sm"
                        @click="confirmReject"
                    >
                        Tolak
                    </AppButton>
                </div>
            </div>
        </AppModal>

        <ConfirmModal
            v-if="showFinishModal"
            title="Akhiri Peminjaman"
            :message="`Peminjaman ID ${selectedBookingId} akan langsung ditandai selesai.`"
            confirm-label="Akhiri Sekarang"
            tone="primary"
            @close="closeFinishModal"
            @confirm="confirmFinish"
        />

        <section
            class="booking-summary ui-card px-4 py-3"
            aria-label="Ringkasan peminjaman"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="font-semibold text-amber-800"
                    >Menunggu persetujuan</span
                >
                <strong
                    class="rounded-lg bg-amber-100 px-3 py-1 text-xl text-amber-900"
                    >{{ stats?.pending ?? 0 }}</strong
                >
            </div>
            <div
                class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600"
            >
                <span
                    >Total <b>{{ stats?.total ?? 0 }}</b></span
                >
                <span
                    >Disetujui <b>{{ stats?.approved ?? 0 }}</b></span
                >
                <span
                    >Selesai <b>{{ stats?.finished ?? 0 }}</b></span
                >
            </div>
        </section>
        <div class="stats-grid booking-stats">
            <StatCard label="Total" :value="stats?.total" />
            <StatCard label="Menunggu" :value="stats?.pending" tone="warning" />
            <StatCard
                label="Disetujui"
                :value="stats?.approved"
                tone="success"
            />
            <StatCard label="Selesai" :value="stats?.finished" />
        </div>
        <!-- Filter -->

        <AdminSearchPanel
            v-model="search"
            placeholder="Cari peminjaman…"
            :filter-columns="2"
            :filters-active="Boolean(statusFilter || roomFilter)"
            @search="applyFilters"
            @reset="resetFilters"
        >
            <template #filters>
                <AppSelect
                    v-model="statusFilter"
                    aria-label="Filter status peminjaman"
                    class="rounded-lg border px-4 py-2"
                >
                    <option value="">Semua Status</option>
                    <option
                        v-for="status in statuses"
                        :key="status.code"
                        :value="status.code"
                    >
                        {{ bookingStatusLabel(status.code) }}
                    </option>
                </AppSelect>

                <AppSelect
                    v-model="roomFilter"
                    aria-label="Filter ruangan"
                    class="rounded-lg border px-4 py-2"
                >
                    <option value="">Semua Ruangan</option>
                    <option
                        v-for="room in rooms"
                        :key="room.id"
                        :value="room.id"
                    >
                        {{ room.name }}
                    </option>
                </AppSelect>
            </template>
        </AdminSearchPanel>

        <!-- Table -->

        <p
            v-if="!bookings.data.length"
            class="ui-card empty-state"
            role="status"
        >
            {{
                search || statusFilter || roomFilter
                    ? 'Tidak ada peminjaman yang cocok. Ubah pencarian atau filter.'
                    : 'Belum ada pengajuan peminjaman.'
            }}
        </p>
        <div v-else class="booking-list ui-card overflow-x-auto">
            <table class="w-full min-w-[1050px]">
                <thead class="bg-gray-100">
                    <tr class="text-left text-sm">
                        <th class="px-5 py-4">ID</th>
                        <th class="px-5 py-4">Peminjam</th>
                        <th class="px-5 py-4">Ruangan</th>
                        <th class="px-5 py-4">Kegiatan</th>
                        <th class="px-5 py-4">Jadwal</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="booking in bookings?.data"
                        :key="booking.id"
                        class="booking-row border-t hover:bg-gray-50"
                    >
                        <td class="booking-id px-5 py-4 font-medium">
                            {{ booking.id }}
                        </td>

                        <td class="booking-borrower px-5 py-4">
                            {{ booking.borrower }}
                        </td>

                        <td class="booking-room px-5 py-4">
                            {{ booking.room }}
                        </td>

                        <td class="booking-activity px-5 py-4">
                            <span class="desktop-activity">{{
                                booking.activity
                            }}</span>
                            <button
                                type="button"
                                class="card-detail text-left font-semibold text-slate-900"
                                :aria-label="`Detail peminjaman ${booking.activity}`"
                                @click="openDetailModal(booking)"
                            >
                                {{ booking.activity }}
                            </button>
                        </td>

                        <td class="booking-schedule px-5 py-4">
                            {{ booking.date }}

                            <div class="text-xs text-gray-500">
                                {{ booking.start }} - {{ booking.end }}
                            </div>
                        </td>

                        <td class="booking-status px-5 py-4">
                            <BookingStatusBadge :status="booking.status" />
                        </td>

                        <td class="booking-actions px-5 py-4">
                            <div class="flex flex-wrap justify-end gap-2">
                                <ActionIconButton
                                    action="detail"
                                    @click="openDetailModal(booking)"
                                />

                                <ActionIconButton
                                    v-if="booking.status === 'pending'"
                                    action="approve"
                                    @click="openApproveModal(booking.id)"
                                />

                                <ActionIconButton
                                    v-if="booking.status === 'approved'"
                                    action="edit"
                                    @click="openEditBookingModal(booking)"
                                />

                                <ActionIconButton
                                    v-if="booking.status === 'approved'"
                                    action="cancel"
                                    @click="openCancelBookingModal(booking)"
                                />

                                <ActionIconButton
                                    v-if="booking.status === 'approved'"
                                    action="finish"
                                    @click="openFinishModal(booking.id)"
                                />

                                <ActionIconButton
                                    v-if="booking.status === 'pending'"
                                    action="reject"
                                    @click="openRejectModal(booking.id)"
                                />
                                <ActionIconButton
                                    v-if="canDeleteBookings"
                                    action="delete"
                                    @click="openDeleteModal(booking)"
                                />
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->

        <PagePagination
            label="Halaman peminjaman"
            :current-page="bookings.current_page"
            :last-page="bookings.last_page"
            :total="bookings.total"
            :from="bookings.from"
            :to="bookings.to"
            :loading="loading"
            @navigate="goToPage"
        />
        <ConfirmModal
            v-if="bookingToCancel"
            title="Batalkan peminjaman yang disetujui"
            :message="`Booking ID ${bookingToCancel.id} milik ${bookingToCancel.borrower} akan dibatalkan.`"
            confirm-label="Batalkan Booking"
            :processing="isCancellingBooking"
            @close="closeCancelBookingModal"
            @confirm="cancelApprovedBooking"
        />
        <ConfirmModal
            v-if="bookingToDelete"
            title="Hapus Booking"
            :message="`Booking ID ${bookingToDelete.id} untuk ${bookingToDelete.room} akan dihapus. Jadwalnya akan tersedia kembali untuk dipinjam.`"
            confirm-label="Hapus"
            @close="closeDeleteModal"
            @confirm="deleteBooking"
        />
    </div>
</template>

<style scoped>
@media (width > 768px) {
    .booking-header {
        flex-wrap: nowrap;
        align-items: flex-start;
    }
}

.card-detail,
.booking-summary {
    display: none;
}
@media (max-width: 768px) {
    .booking-summary,
    .card-detail {
        display: block;
    }
    .booking-stats,
    .booking-list thead,
    .booking-id,
    .booking-borrower,
    .desktop-activity {
        display: none;
    }
    .booking-list {
        overflow: visible;
        border: 0;
        background: transparent;
        box-shadow: none;
    }
    .booking-list table,
    .booking-list tbody {
        display: block;
        width: 100%;
        min-width: 0;
    }
    .booking-list tbody {
        display: grid;
        gap: 12px;
    }
    .booking-row {
        position: relative;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        grid-template-areas: 'activity status' 'room room' 'schedule schedule' 'actions actions';
        align-items: start;
        gap: 4px 8px;
        padding: 16px;
        border: 1px solid var(--ui-border);
        border-radius: var(--ui-card-radius);
        background: var(--ui-surface);
        overflow-wrap: anywhere;
    }
    .booking-row td {
        padding: 0;
    }
    .booking-activity {
        grid-area: activity;
    }
    .booking-room {
        grid-area: room;
    }
    .booking-schedule {
        grid-area: schedule;
        display: flex;
        align-items: baseline;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 14px;
    }
    .booking-status {
        grid-area: status;
    }
    .booking-actions {
        grid-area: actions;
    }
    .booking-actions :deep(button) {
        position: relative;
        z-index: 1;
    }
    .card-detail::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: var(--ui-card-radius);
    }
    .card-detail:focus-visible::after {
        outline: 2px solid var(--ui-primary);
    }
}
</style>
