import { useIntervalFn, useNow } from '@vueuse/core';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import type { Ref } from 'vue';
import type { VCalendarTimeRules } from '@/components/atoms/VCalendarInput.vue';
import { useBookingUpdates } from '@/composables/useBookingUpdates';
import { localDateString } from '@/lib/dates';
import { availability } from '@/routes/booking';

export interface BookedInterval {
    start_time: string;
    end_time: string;
}

interface AvailabilityResponse {
    booked_intervals: BookedInterval[];
}

interface ActiveAvailabilityRequest {
    queryKey: string;
    controller: AbortController;
    promise: Promise<void>;
}

interface BookingAvailabilityOptions {
    roomId: Ref<number | null>;
    date: Ref<string>;
    startTime: Ref<string>;
    endTime: Ref<string>;
    ignoreBookingId?: Ref<number | null>;
    allowPast?: boolean;
    originalStart?: { date: string; time: string };
}

const SLOT_INTERVAL = 15;
const FIRST_SLOT = 7 * 60;
const LAST_SLOT = 23 * 60 + 45;
const AVAILABILITY_CACHE_TTL = 30_000;
const availabilityCache = new Map<
    string,
    { bookedIntervals: BookedInterval[]; fetchedAt: number }
>();

function timeToMinutes(time: string): number {
    const [hours = 0, minutes = 0] = time.slice(0, 5).split(':').map(Number);

    return hours * 60 + minutes;
}

function minutesToTime(minutes: number): string {
    return `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`;
}

function sameBookedIntervals(
    current: BookedInterval[],
    next: BookedInterval[],
): boolean {
    return (
        current.length === next.length &&
        current.every(
            (interval, index) =>
                interval.start_time === next[index].start_time &&
                interval.end_time === next[index].end_time,
        )
    );
}

function cacheAvailability(
    queryKey: string,
    bookedIntervals: BookedInterval[],
): void {
    availabilityCache.delete(queryKey);
    availabilityCache.set(queryKey, {
        bookedIntervals,
        fetchedAt: Date.now(),
    });

    if (availabilityCache.size > 50) {
        const oldestQueryKey = availabilityCache.keys().next().value;

        if (oldestQueryKey) {
            availabilityCache.delete(oldestQueryKey);
        }
    }
}

function createTimeRules(slots: Ref<string[]>): Ref<VCalendarTimeRules> {
    return computed(() => {
        const minutes = new Set(slots.value.map(timeToMinutes));

        return {
            hours: (hour: number) =>
                slots.value.some((time) =>
                    time.startsWith(`${String(hour).padStart(2, '0')}:`),
                ),
            minutes: (minute: number, parts) =>
                minutes.has(parts.hours * 60 + minute),
            seconds: 0,
            milliseconds: 0,
        };
    });
}

export function useBookingAvailability(options: BookingAvailabilityOptions) {
    const bookedIntervals = ref<BookedInterval[]>([]);
    const isLoading = ref(false);
    const loadError = ref('');
    const ignoreBookingId = options.ignoreBookingId ?? ref<number | null>(null);
    let activeRequest: ActiveAvailabilityRequest | null = null;
    let pendingRefreshKey: string | null = null;
    let loadedQueryKey: string | null = null;

    const now = useNow({ scheduler: (update) => useIntervalFn(update, 1000) });

    const minimumStartMinute = computed(() => {
        if (options.allowPast) {
            return FIRST_SLOT;
        }

        if (options.date.value !== localDateString(now.value)) {
            return FIRST_SLOT;
        }

        const currentMinute =
            now.value.getHours() * 60 + now.value.getMinutes();

        return Math.max(
            FIRST_SLOT,
            Math.ceil(currentMinute / SLOT_INTERVAL) * SLOT_INTERVAL,
        );
    });

    const bookedMinuteRanges = computed(() =>
        bookedIntervals.value.map((interval) => ({
            start: timeToMinutes(interval.start_time),
            end: timeToMinutes(interval.end_time),
        })),
    );

    const availableStartTimes = computed(() => {
        const slots: string[] = [];
        const originalStart = options.originalStart;
        const originalMinute =
            originalStart?.date === options.date.value
                ? timeToMinutes(originalStart.time)
                : null;

        for (
            let minute = Math.min(FIRST_SLOT, originalMinute ?? FIRST_SLOT);
            minute <= LAST_SLOT - SLOT_INTERVAL;
            minute += SLOT_INTERVAL
        ) {
            if (
                minute < minimumStartMinute.value &&
                minute !== originalMinute
            ) {
                continue;
            }

            const overlaps = bookedMinuteRanges.value.some(
                (booking) =>
                    minute < booking.end &&
                    minute + SLOT_INTERVAL > booking.start,
            );

            if (!overlaps) {
                slots.push(minutesToTime(minute));
            }
        }

        return slots;
    });

    const availableEndTimes = computed(() => {
        if (!options.startTime.value) {
            return [];
        }

        const start = timeToMinutes(options.startTime.value);
        const slots: string[] = [];

        for (
            let minute = start + SLOT_INTERVAL;
            minute <= LAST_SLOT;
            minute += SLOT_INTERVAL
        ) {
            const overlaps = bookedMinuteRanges.value.some(
                (booking) => start < booking.end && minute > booking.start,
            );

            if (overlaps) {
                break;
            }

            slots.push(minutesToTime(minute));
        }

        return slots;
    });

    const startRules = createTimeRules(availableStartTimes);
    const endRules = createTimeRules(availableEndTimes);

    async function loadAvailability() {
        const roomId = options.roomId.value;
        const date = options.date.value;
        const ignoredBookingId = ignoreBookingId.value;

        if (!roomId || !date) {
            activeRequest?.controller.abort();
            activeRequest = null;
            pendingRefreshKey = null;
            loadedQueryKey = null;
            bookedIntervals.value = [];
            loadError.value = '';
            isLoading.value = false;

            return;
        }

        const queryKey = `${roomId}:${date}:${ignoredBookingId ?? ''}`;

        if (activeRequest?.queryKey === queryKey) {
            pendingRefreshKey = queryKey;
            await activeRequest.promise;

            return;
        }

        activeRequest?.controller.abort();

        if (pendingRefreshKey !== queryKey) {
            pendingRefreshKey = null;
        }

        const controller = new AbortController();

        if (loadedQueryKey !== queryKey) {
            const cached = availabilityCache.get(queryKey);
            const cacheIsFresh =
                cached !== undefined &&
                Date.now() - cached.fetchedAt < AVAILABILITY_CACHE_TTL;

            bookedIntervals.value = cached?.bookedIntervals ?? [];
            loadedQueryKey = cacheIsFresh ? queryKey : null;
            isLoading.value = !cacheIsFresh;
        }

        loadError.value = '';

        const promise = (async () => {
            try {
                const response = await fetch(
                    availability.url({
                        query: {
                            room_id: roomId,
                            date,
                            ignore_booking_id: ignoredBookingId || undefined,
                        },
                    }),
                    {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                        signal: controller.signal,
                    },
                );

                if (!response.ok) {
                    throw new Error('Availability request failed');
                }

                const data = (await response.json()) as AvailabilityResponse;

                if (
                    controller.signal.aborted ||
                    activeRequest?.controller !== controller
                ) {
                    return;
                }

                if (
                    !sameBookedIntervals(
                        bookedIntervals.value,
                        data.booked_intervals,
                    )
                ) {
                    bookedIntervals.value = data.booked_intervals;
                }

                cacheAvailability(queryKey, data.booked_intervals);
                loadedQueryKey = queryKey;

                if (
                    options.startTime.value &&
                    !availableStartTimes.value.includes(options.startTime.value)
                ) {
                    options.startTime.value = '';
                }
            } catch (error) {
                if (
                    activeRequest?.controller === controller &&
                    !controller.signal.aborted &&
                    !(error instanceof Error && error.name === 'AbortError')
                ) {
                    loadError.value = 'Jadwal terbooking gagal dimuat.';
                }
            } finally {
                if (activeRequest?.controller === controller) {
                    isLoading.value = false;
                }
            }
        })();
        const request: ActiveAvailabilityRequest = {
            queryKey,
            controller,
            promise,
        };
        activeRequest = request;

        await promise;

        if (activeRequest === request) {
            activeRequest = null;

            if (pendingRefreshKey === queryKey) {
                pendingRefreshKey = null;
                void loadAvailability();
            }
        }
    }

    // The immediate query watcher already fetches on mount.
    useBookingUpdates(loadAvailability, { refreshOnMount: false });

    watch(
        [options.roomId, options.date, ignoreBookingId],
        () => void loadAvailability(),
        { immediate: true },
    );

    watch(
        [availableEndTimes, options.endTime, isLoading, loadError],
        ([availableTimes, endTime, loading, error]) => {
            if (loading || error || availableTimes.includes(endTime)) {
                return;
            }

            // Replace an invalid end time directly with a valid slot. Clearing
            // it first can leave VCalendar's time controls in an invalid state.
            const nextEndTime = availableTimes[0] ?? '';

            if (endTime !== nextEndTime) {
                options.endTime.value = nextEndTime;
            }
        },
        { immediate: true },
    );

    onBeforeUnmount(() => activeRequest?.controller.abort());

    return {
        bookedIntervals,
        isLoading,
        loadError,
        availableStartTimes,
        availableEndTimes,
        startRules,
        endRules,
        reloadAvailability: loadAvailability,
    };
}
