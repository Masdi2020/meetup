<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { ref, computed, watch } from 'vue';
import { PageHeader, RoomSelector } from '@/components/molecules';
import { Calendar, RoomDetailModal } from '@/components/organisms';
import BookingSheet from '@/components/organisms/BookingSheet.vue';
import { useBookingPageUpdates } from '@/composables/useBookingUpdates';
import { getRoomColor } from '@/lib/roomColors';
import { index } from '@/routes/availability';
import type { Auth } from '@/types/auth';
import type { CalendarEvent } from '@/types/calendar';
import type { BookingRoom, RoomDetails } from '@/types/room';

const props = defineProps<{
    rooms: (BookingRoom & { is_available: boolean })[];
    events: CalendarEvent[];
    month: number;
    year: number;
    date: string;
    view: 'month' | 'week' | 'day';
    selectedRoomIds: number[];
}>();

const rooms = props.rooms;
const bookableRooms = computed(() =>
    props.rooms.filter((room) => room.is_available),
);
const page = usePage<{ auth: Auth }>();
const isMobile = useMediaQuery('(max-width: 768px)');

useBookingPageUpdates(['events']);

const selectedRoomIds = ref<number[]>([...props.selectedRoomIds]);
const selectedDetailRoom = ref<RoomDetails | null>(null);
const filteredRooms = computed(() =>
    rooms.filter((room) => selectedRoomIds.value.includes(room.id)),
);
const roomFilter = computed(() => {
    if (!selectedRoomIds.value.length) {
        return 'none';
    }

    return selectedRoomIds.value.length === rooms.length
        ? 'all'
        : selectedRoomIds.value.join(',');
});

function loadCalendar(date: string, view = props.view) {
    router.get(
        index.url(),
        { room: roomFilter.value, date, view },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['events', 'month', 'year', 'date', 'view'],
        },
    );
}

function changeView(view: 'month' | 'week' | 'day') {
    loadCalendar(props.date, view);
}
watch(selectedRoomIds, () => {
    router.get(
        index.url(),
        {
            room: roomFilter.value,
            date: props.date,
            view: props.view,
        },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['events', 'selectedRoomIds'],
        },
    );
});
</script>

<template>
    <div class="app-page availability">
        <PageHeader title="Ketersediaan Ruangan">
            <BookingSheet
                v-if="page.props.auth.user?.role === 'user'"
                :rooms="bookableRooms"
            />
        </PageHeader>

        <div class="page-grid ui-card ui-card-body availability-body">
            <component :is="isMobile ? 'details' : 'div'">
                <summary
                    v-if="isMobile"
                    class="cursor-pointer py-3 text-sm font-semibold text-slate-700"
                >
                    Filter ruangan · {{ filteredRooms.length }} dipilih
                </summary>
                <RoomSelector
                    v-model="selectedRoomIds"
                    :rooms="rooms"
                    @detail="selectedDetailRoom = $event"
                />
            </component>

            <div class="calendar-card">
                <Calendar
                    :events="events"
                    :month="month"
                    :year="year"
                    :date="date"
                    :view="view"
                    :room-ids="props.selectedRoomIds"
                    :collapsible-legend="isMobile"
                    @navigate="loadCalendar"
                    @change-view="changeView"
                >
                    <template #room-legend>
                        <div class="room-legend" v-if="filteredRooms.length">
                            <span class="legend-title">Legenda Ruangan</span>
                            <div class="legend-items">
                                <div
                                    class="legend-item"
                                    v-for="room in filteredRooms"
                                    :key="room.id"
                                >
                                    <span
                                        class="legend-swatch"
                                        :style="{
                                            backgroundColor: getRoomColor(
                                                room.name,
                                            ),
                                        }"
                                    ></span>
                                    <span>{{ room.name }}</span>
                                </div>
                            </div>
                        </div>
                    </template>
                </Calendar>
            </div>
        </div>
    </div>
    <RoomDetailModal
        v-if="selectedDetailRoom"
        :room="selectedDetailRoom"
        @close="selectedDetailRoom = null"
    />
</template>

<style scoped>
.room-legend {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
}

.legend-title {
    font-weight: 600;
    color: #173b7a;
    white-space: nowrap;
}

.legend-items {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 20px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: #374151;
}

.legend-swatch {
    width: 14px;
    height: 14px;
    border-radius: 4px;
    flex-shrink: 0;
    border: 1px solid rgba(0, 0, 0, 0.1);
}

@media (max-width: 768px) {
    .availability-body {
        --calendar-bottom-space: 96px;
        padding: 12px 8px;
        gap: 8px;
    }
}

.calendar-card {
    min-width: 0;
}

.calendar-frame {
    width: 100%;
    height: 100%;
    border: none;
}
</style>
