import type { CalendarEvent } from '../types/calendar';

export function visibleEventCount(total: number, cellHeight: number): number {
    const dateAndPadding = 32;
    const eventWithGap = 26;
    const rows = Math.max(
        1,
        Math.floor((cellHeight - dateAndPadding) / eventWithGap),
    );

    return Math.min(3, total > rows ? rows - 1 : total);
}

export function calendarOccupancy(
    events: CalendarEvent[],
    roomIds: number[],
): 'empty' | 'partial' | 'full' {
    const selectedEvents = events.filter((event) =>
        roomIds.includes(event.room_id),
    );

    if (!selectedEvents.length) {
        return 'empty';
    }

    const full = roomIds.every((roomId) => {
        const bookings = selectedEvents
            .filter(
                (event) =>
                    event.room_id === roomId && event.status !== 'PENDING',
            )
            .sort((a, b) => a.start_time.localeCompare(b.start_time));
        let coveredUntil = '07:30';

        for (const booking of bookings) {
            if (booking.start_time > coveredUntil) {
                break;
            }

            if (booking.end_time > coveredUntil) {
                coveredUntil = booking.end_time;
            }

            if (coveredUntil >= '16:00') {
                return true;
            }
        }

        return false;
    });

    return full ? 'full' : 'partial';
}
