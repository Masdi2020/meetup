<script setup lang="ts">
import dayjs from 'dayjs';
import 'dayjs/locale/id';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';

import { BookingStatusBadge } from '@/components/atoms';
import { CalendarToolbar } from '@/components/molecules';
import DayView from '@/components/organisms/calendar/DayView.vue';
import MonthView from '@/components/organisms/calendar/MonthView.vue';
import WeekView from '@/components/organisms/calendar/WeekView.vue';
import type { CalendarEvent } from '@/types/calendar';

const props = defineProps<{
    events: CalendarEvent[];
    month: number;
    year: number;
    date: string;
    view: 'month' | 'week' | 'day';
    roomIds: number[];
    readonly?: boolean;
    collapsibleLegend?: boolean;
}>();

const emit = defineEmits<{
    navigate: [date: string];
    'change-view': [view: 'month' | 'week' | 'day'];
}>();

const currentDate = ref(dayjs());
const now = ref(dayjs());
let clockTimer: ReturnType<typeof setInterval> | undefined;
function updateClock() {
    now.value = dayjs();
}
onMounted(() => {
    clockTimer = setInterval(updateClock, 30_000);
    document.addEventListener('visibilitychange', updateClock);
});
onBeforeUnmount(() => {
    clearInterval(clockTimer);
    document.removeEventListener('visibilitychange', updateClock);
});
const selectedEvent = ref<CalendarEvent | null>(null);
const selectedDay = ref('');
const dayDialog = ref<HTMLDialogElement | null>(null);
const dayEvents = computed(() =>
    props.events.filter((event) => event.date === selectedDay.value),
);

async function openDay(date: string) {
    selectedDay.value = date;
    await nextTick();
    dayDialog.value?.showModal();
}

watch(
    () => props.events,
    (events) => {
        if (selectedEvent.value) {
            selectedEvent.value =
                events.find((event) => event.id === selectedEvent.value?.id) ??
                null;
        }
    },
);

const startOfWeek = computed(() => {
    const weekday = currentDate.value.day();

    return currentDate.value.subtract(weekday === 0 ? 6 : weekday - 1, 'day');
});
const endOfWeek = computed(() => startOfWeek.value.add(6, 'day'));
const title = computed(() => {
    if (props.view === 'month') {
        return currentDate.value.format('MMMM YYYY');
    }

    if (props.view === 'day') {
        return currentDate.value.format('dddd, D MMMM YYYY');
    }

    if (startOfWeek.value.month() === endOfWeek.value.month()) {
        return `${startOfWeek.value.date()}-${endOfWeek.value.date()} ${endOfWeek.value.format('MMMM YYYY')}`;
    }

    return `${startOfWeek.value.format('D MMM')}-${endOfWeek.value.format('D MMM YYYY')}`;
});

watch(
    () => props.date,
    (date) => {
        currentDate.value = dayjs(date).locale('id');
    },
    { immediate: true },
);

function today() {
    currentDate.value = dayjs().locale('id');
    emit('navigate', currentDate.value.format('YYYY-MM-DD'));
}

function navigate(direction: -1 | 1) {
    const unit =
        props.view === 'day' ? 'day' : props.view === 'week' ? 'week' : 'month';
    emit(
        'navigate',
        currentDate.value.add(direction, unit).format('YYYY-MM-DD'),
    );
}

async function closeDetails() {
    selectedEvent.value = null;
    await nextTick();

    if (document.activeElement instanceof HTMLElement) {
        document.activeElement.blur();
    }
}

function closeDetailsOnEscape(event: KeyboardEvent) {
    if (event.key === 'Escape' && selectedEvent.value) {
        closeDetails();
    }
}

onMounted(() => window.addEventListener('keydown', closeDetailsOnEscape));
onBeforeUnmount(() =>
    window.removeEventListener('keydown', closeDetailsOnEscape),
);

const formattedSelectedDate = computed(() => {
    if (!selectedEvent.value) {
        return '';
    }

    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(`${selectedEvent.value.date}T00:00:00Z`));
});
</script>

<template>
    <div class="calendar">
        <CalendarToolbar
            v-if="!props.readonly"
            :title="title"
            :view="props.view"
            @previous="navigate(-1)"
            @next="navigate(1)"
            @today="today"
            @update:view="emit('change-view', $event)"
        />
        <h2 v-else class="text-xl font-bold">{{ title }}</h2>

        <component
            :is="collapsibleLegend ? 'details' : 'div'"
            class="calendar-legends"
            aria-label="Keterangan kalender"
        >
            <summary
                v-if="collapsibleLegend"
                class="cursor-pointer py-3 text-sm font-medium text-slate-700"
            >
                Keterangan warna dan status
            </summary>
            <slot name="room-legend" />
            <div class="calendar-legend">
                <span class="rounded border bg-white px-2 py-1">Kosong</span>
                <span class="rounded bg-yellow-200 px-2 py-1 text-yellow-900"
                    >Ada peminjaman</span
                >
                <span class="rounded bg-red-200 px-2 py-1 text-red-900"
                    >Penuh 07:30–16:00</span
                >
                <BookingStatusBadge appearance="calendar" status="PENDING" />
                <BookingStatusBadge appearance="calendar" status="APPROVED" />
                <BookingStatusBadge appearance="calendar" status="FINISHED" />
                <span class="today-label">Hari ini</span>
            </div>
        </component>
        <div
            class="calendar-scroll"
            :class="{ 'month-scroll': props.view === 'month' }"
        >
            <MonthView
                v-if="props.view === 'month'"
                :date="currentDate"
                :now="now"
                :events="props.events"
                :room-ids="props.roomIds"
                :readonly="props.readonly"
                @open-day="openDay"
            />
            <WeekView
                v-else-if="props.view === 'week'"
                :date="currentDate"
                :now="now"
                :events="props.events"
                @select="selectedEvent = $event"
            />
            <DayView
                v-else
                :date="currentDate"
                :now="now"
                :events="props.events"
                @select="selectedEvent = $event"
            />
        </div>

        <Teleport to="body">
            <dialog
                ref="dayDialog"
                class="detail-modal day-dialog mobile-sheet"
                aria-labelledby="day-bookings-title"
                @click.self="dayDialog?.close()"
            >
                <div class="detail-header">
                    <div>
                        <span class="detail-eyebrow">Daftar Peminjaman</span>
                        <h3 id="day-bookings-title">
                            {{
                                dayjs(selectedDay)
                                    .locale('id')
                                    .format('dddd, D MMMM YYYY')
                            }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        class="detail-close"
                        aria-label="Tutup daftar peminjaman"
                        @click="dayDialog?.close()"
                    >
                        &times;
                    </button>
                </div>
                <p v-if="!dayEvents.length" class="py-6 text-slate-500">
                    Tidak ada peminjaman pada tanggal ini.
                </p>
                <ul v-else class="divide-y divide-slate-200">
                    <li
                        v-for="event in dayEvents"
                        :key="event.id"
                        class="space-y-2 py-4"
                    >
                        <h4 class="font-bold text-slate-900">
                            {{ event.title }}
                        </h4>
                        <BookingStatusBadge
                            appearance="calendar"
                            :status="event.status"
                        />
                        <p>
                            {{ event.start_time }}–{{ event.end_time }} ·
                            {{ event.room }}
                        </p>
                        <p class="text-sm text-slate-600">
                            {{ event.borrower }} ·
                            {{ event.participants_count }} peserta
                        </p>
                        <p
                            v-if="event.notes"
                            class="text-sm whitespace-pre-wrap text-slate-600"
                        >
                            {{ event.notes }}
                        </p>
                    </li>
                </ul>
            </dialog>
            <div
                v-if="selectedEvent"
                class="detail-overlay"
                @click.self="closeDetails"
            >
                <section
                    class="detail-modal mobile-sheet"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="booking-detail-title"
                >
                    <div class="detail-header">
                        <div>
                            <span class="detail-eyebrow"
                                >Rincian Peminjaman</span
                            >
                            <h3 id="booking-detail-title">
                                {{ selectedEvent.title }}
                            </h3>
                        </div>
                        <button
                            type="button"
                            class="detail-close"
                            aria-label="Tutup rincian"
                            @click="closeDetails"
                        >
                            &times;
                        </button>
                    </div>
                    <dl class="detail-list">
                        <div>
                            <dt>Status</dt>
                            <dd>
                                <BookingStatusBadge
                                    appearance="calendar"
                                    :status="selectedEvent.status"
                                />
                            </dd>
                        </div>
                        <div>
                            <dt>Peminjam</dt>
                            <dd>{{ selectedEvent.borrower }}</dd>
                        </div>
                        <div>
                            <dt>Ruangan</dt>
                            <dd>{{ selectedEvent.room }}</dd>
                        </div>
                        <div>
                            <dt>Tanggal</dt>
                            <dd>{{ formattedSelectedDate }}</dd>
                        </div>
                        <div>
                            <dt>Waktu</dt>
                            <dd>
                                {{ selectedEvent.start_time }} -
                                {{ selectedEvent.end_time }}
                            </dd>
                        </div>
                        <div>
                            <dt>Jumlah peserta</dt>
                            <dd>
                                {{ selectedEvent.participants_count }} orang
                            </dd>
                        </div>
                        <div class="detail-notes">
                            <dt>Catatan</dt>
                            <dd>
                                {{
                                    selectedEvent.notes || 'Tidak ada catatan.'
                                }}
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
.calendar-legends {
    display: grid;
    gap: 12px;
    padding: 12px;
    background: var(--ui-surface-soft);
    border-radius: var(--ui-radius);
    border: 1px solid var(--ui-border);
}
details.calendar-legends {
    padding-block: 0;
}
details.calendar-legends[open] {
    padding-bottom: 12px;
}
.calendar-legend {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    color: #475569;
    font-size: 12px;
}
.calendar :deep(.pending-event) {
    border: 2px dashed #92400e;
}
.calendar :deep(.today-label) {
    display: inline-block;
    border-radius: 4px;
    padding: 2px 5px;
    background: #dbeafe;
    color: #1d4ed8;
    font-size: 12px;
    font-weight: 700;
    line-height: 16px;
}
.calendar {
    container-type: inline-size;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.calendar-scroll {
    min-width: 0;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.month-scroll {
    overflow: visible;
}
.detail-overlay {
    position: fixed;
    z-index: 1100;
    inset: 0;
    display: grid;
    place-items: center;
    padding: 16px;
    background: rgba(15, 23, 42, 0.58);
}
.detail-modal {
    width: min(520px, 100%);
    max-height: calc(100dvh - 32px);
    overflow-y: auto;
    border-radius: var(--ui-card-radius);
    background: #fff;
    padding: var(--ui-card-padding);
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.28);
}
.day-dialog {
    margin: auto;
    border: 0;
}
.day-dialog::backdrop {
    background: rgba(15, 23, 42, 0.58);
}
.detail-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid #e2e8f0;
}
.detail-eyebrow {
    color: #2563eb;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}
.detail-header h3 {
    margin: 4px 0 0;
    color: var(--ui-heading);
    font-size: 20px;
}
.detail-close {
    flex: 0 0 auto;
    width: 44px;
    height: 44px;
    border: 0;
    border-radius: 50%;
    background: #f1f5f9;
    color: #334155;
    cursor: pointer;
    font-size: 25px;
    line-height: 1;
}
.detail-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 24px;
    margin: 22px 0 0;
}
.detail-list div {
    min-width: 0;
}
.detail-list dt {
    margin-bottom: 4px;
    color: #64748b;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}
.detail-list dd {
    margin: 0;
    color: #1e293b;
    overflow-wrap: anywhere;
}
.detail-notes {
    grid-column: 1 / -1;
    padding-top: 16px;
    border-top: 1px solid #e2e8f0;
    white-space: pre-wrap;
}
@media (max-width: 520px) {
    .detail-modal {
        padding: 20px;
    }
    .detail-list {
        grid-template-columns: 1fr;
    }
    .detail-notes {
        grid-column: auto;
    }
}
@media (max-width: 768px) {
    .detail-overlay {
        align-items: end;
        padding: 0;
    }
    .day-dialog {
        margin: auto 0 0;
    }
    .detail-modal {
        width: 100%;
        padding: var(--ui-card-padding);
    }
    .calendar :deep(.number .today-label) {
        display: none;
    }
}
</style>
