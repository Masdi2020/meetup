<script setup lang="ts">
import type { Dayjs } from 'dayjs';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { calendarOccupancy, visibleEventCount } from '@/lib/calendarOccupancy';
import { eventStatusLabels } from '@/lib/eventStatusLabels';
import { getRoomColor, getRoomTextColor } from '@/lib/roomColors';
import type { CalendarEvent } from '@/types/calendar';

const props = defineProps<{
    date: Dayjs;
    now: Dayjs;
    events: CalendarEvent[];
    roomIds: number[];
    readonly?: boolean;
}>();

const emit = defineEmits<{
    'open-day': [date: string];
}>();

const weekDays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const grid = ref<HTMLElement | null>(null);
const gridHeight = ref(420);
let observer: ResizeObserver | undefined;
let frame = 0;
function resizeGrid() {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(() => {
        if (!grid.value) {
            return;
        }

        const top = grid.value.getBoundingClientRect().top + window.scrollY;
        const mobile = window.matchMedia('(max-width: 768px)').matches;
        const style = getComputedStyle(grid.value);
        const actionSpace =
            parseFloat(style.getPropertyValue('--floating-action-space')) || 0;
        const minCellHeight = actionSpace
            ? 56
            : mobile || props.readonly
              ? 68
              : 90;
        const bottomSpace =
            parseFloat(style.getPropertyValue('--calendar-bottom-space')) || 48;
        gridHeight.value = Math.max(
            (days.value.length / 7) * (minCellHeight + 1) + 32,
            window.innerHeight - top - bottomSpace - actionSpace,
        );
    });
}
onMounted(() => {
    observer = new ResizeObserver(resizeGrid);

    if (grid.value) {
        observer.observe(grid.value);
        const page = grid.value.closest('.availability');

        if (page) {
            observer.observe(page);
        }
    }

    window.addEventListener('resize', resizeGrid);
    resizeGrid();
});
onBeforeUnmount(() => {
    observer?.disconnect();
    window.removeEventListener('resize', resizeGrid);
    cancelAnimationFrame(frame);
});
watch(() => props.date, resizeGrid, { flush: 'post' });

const days = computed(() => {
    const firstDay = props.date.startOf('month');
    const lastDay = props.date.endOf('month');

    const firstWeekday = firstDay.day();
    const daysToMonday = firstWeekday === 0 ? 6 : firstWeekday - 1;
    const start = firstDay.subtract(daysToMonday, 'day');

    const lastWeekday = lastDay.day();
    const daysToSunday = lastWeekday === 0 ? 0 : 7 - lastWeekday;
    const end = lastDay.add(daysToSunday, 'day');

    const totalDays = end.diff(start, 'day') + 1;

    return Array.from({ length: totalDays }, (_, index) =>
        start.add(index, 'day'),
    );
});

const calendarDays = computed(() => {
    const cellHeight = (gridHeight.value - 32) / (days.value.length / 7) - 1;

    return days.value.map((day) => {
        const date = day.format('YYYY-MM-DD');
        const events = props.events.filter((event) => event.date === date);

        return {
            day,
            events,
            visibleCount: visibleEventCount(events.length, cellHeight),
        };
    });
});
</script>

<template>
    <div
        ref="grid"
        class="calendar-grid"
        :style="{
            height: `${gridHeight}px`,
            gridTemplateRows: `28px repeat(${days.length / 7}, minmax(0, 1fr))`,
        }"
    >
        <div class="header" v-for="day in weekDays" :key="day">
            {{ day }}
        </div>

        <div
            v-for="{ day, events, visibleCount } in calendarDays"
            :key="day.toString()"
            class="cell"
            :class="[
                calendarOccupancy(events, props.roomIds),
                {
                    other: day.month() !== props.date.month(),
                    today: day.isSame(now, 'day'),
                },
            ]"
            :aria-current="day.isSame(now, 'day') ? 'date' : undefined"
            @click.self="
                !props.readonly && emit('open-day', day.format('YYYY-MM-DD'))
            "
        >
            <button
                type="button"
                class="number"
                :disabled="props.readonly"
                :aria-label="`Lihat peminjaman ${day.format('DD/MM/YYYY')}`"
                @click="emit('open-day', day.format('YYYY-MM-DD'))"
            >
                {{ day.date() }}
                <span v-if="day.isSame(now, 'day')" class="today-label"
                    >Hari ini</span
                >
            </button>

            <div v-if="events.length" class="event-list">
                <div
                    v-for="event in events.slice(0, visibleCount)"
                    :key="`${event.id}-${event.date}`"
                    class="event-pill"
                    :class="{ 'pending-event': event.status === 'PENDING' }"
                    :role="props.readonly ? undefined : 'button'"
                    :tabindex="props.readonly ? undefined : 0"
                    :aria-label="`${event.title}, ${event.start_time}-${event.end_time}, ${eventStatusLabels[event.status]}`"
                    :title="`${event.title}, ${event.start_time}-${event.end_time}, ${eventStatusLabels[event.status]}`"
                    :style="{
                        backgroundColor: getRoomColor(event.room),
                        color: getRoomTextColor(),
                    }"
                    @click="!props.readonly && emit('open-day', event.date)"
                    @keydown.enter="
                        !props.readonly && emit('open-day', event.date)
                    "
                    @keydown.space.prevent="
                        !props.readonly && emit('open-day', event.date)
                    "
                >
                    <span class="event-title"
                        >{{ event.start_time }} {{ event.title }}</span
                    >
                    <span class="event-status">{{
                        eventStatusLabels[event.status]
                    }}</span>
                </div>
                <button
                    v-if="events.length > visibleCount"
                    type="button"
                    class="event-more"
                    :disabled="props.readonly"
                    :aria-label="`Lihat semua ${events.length} jadwal pada ${day.format('DD/MM/YYYY')}`"
                    @click="emit('open-day', day.format('YYYY-MM-DD'))"
                >
                    {{ visibleCount ? '+' : ''
                    }}{{ events.length - visibleCount }}
                    <span>rapat</span>
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 1px;
    padding: 1px;
    border: 1px solid #cbd5e1;
    background: #cbd5e1;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.header {
    background: var(--ui-primary);
    color: white;
    padding: 4px;
    font-weight: bold;
    text-align: center;
    box-sizing: border-box;
}

.cell {
    background: white;
    min-height: 0;
    min-width: 0;
    padding: 4px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-sizing: border-box;
}

.number {
    border: 0;
    background: transparent;
    padding: 0;
    color: inherit;
    min-height: 24px;
    font-variant-numeric: tabular-nums;
    cursor: pointer;
    display: flex;
    white-space: nowrap;
    align-items: center;
    gap: 4px;
    font-weight: bold;
    line-height: 16px;
}

.other {
    color: var(--ui-muted);
    background: var(--ui-surface-soft);
}

.today {
    box-shadow: inset 0 0 0 2px #2563eb;
}

.cell.partial {
    background: #fef08a;
    color: #713f12;
}

.cell.full {
    background: #fecaca;
    color: #7f1d1d;
}

.number:only-child {
    flex: 1;
    align-items: flex-start;
}
.number:focus-visible,
.event-pill:focus-visible,
.event-more:focus-visible {
    outline: 2px solid var(--ui-primary);
    outline-offset: -2px;
}
.number:disabled,
.event-more:disabled {
    cursor: default;
    opacity: 1;
}

.event-list {
    display: flex;
    flex-direction: column;
    gap: 2px;
    margin-top: 2px;
    flex: 1;
    min-height: 0;
}

.event-pill {
    box-sizing: border-box;
    flex-direction: row;
    width: 100%;
    border-radius: 6px;
    padding: 2px 4px;
    font-size: 12px;
    line-height: 1.3;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 4px;
    height: 24px;
    flex-shrink: 0;
    overflow: hidden;
    cursor: pointer;
    text-align: left;
}

.event-pill:hover,
.event-pill:focus-visible {
    filter: brightness(0.92);
}

.event-title {
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    flex: 1;
}

.event-time {
    white-space: nowrap;
    font-weight: 600;
}

.event-more {
    border: 0;
    padding: 0;
    min-height: 24px;
    background: transparent;
    cursor: pointer;
    text-align: left;
    font-size: 12px;
    color: #1e3a8a;
}
.event-status {
    font-size: 12px;
    flex-shrink: 0;
}

@container (max-width: 860px) {
    .event-status,
    .number .today-label {
        display: none;
    }
}
@media (max-width: 768px) {
    .header {
        padding: 4px 0;
        font-size: 12px;
    }
    .cell {
        padding: 0;
    }
    .number {
        padding: 4px;
        font-size: 12px;
        height: 24px;
    }
    .event-pill {
        width: 100%;
        padding: 1px;
        font-size: 12px;
        gap: 1px;
    }
    .today .number {
        color: var(--ui-primary);
    }
    .event-more {
        text-align: center;
        font-weight: 600;
        line-height: 14px;
    }
}
</style>
