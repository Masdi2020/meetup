import type { CalendarEvent } from './calendar';

export type BookingStatus =
    'pending' | 'approved' | 'rejected' | 'cancelled' | 'finished';

export type BookingHistoryStatus = Capitalize<BookingStatus>;
export type BookingStatusCode = Uppercase<BookingStatus>;

export interface BookingHistory {
    id: number;
    room_id: number;
    room: string;
    date: string;
    time: string;
    start_time: string;
    end_time: string;
    participants: number;
    title: string;
    status: BookingHistoryStatus;
    results_available: boolean;
    documentations: BookingResultAttachment[];
    meeting_minutes: BookingResultAttachment | null;
    meeting_minutes_link: BookingResultAttachment | null;
}

export interface BookingResultFile {
    id: number;
    original_filename: string;
    path: string | null;
    url: string | null;
}

export interface BookingResultAttachment extends BookingResultFile {
    mime_type: string | null;
}

export interface HistoryStatusOption {
    value: BookingHistoryStatus;
    label: string;
}

export interface BookingAttachment {
    path: string;
}

export interface BannerBooking {
    title: string;
    start_time: string;
    end_time: string;
    attachments: BookingAttachment[];
}

export interface BannerPageProps {
    booking: BannerBooking | null;
    next_change: string | null;
    now: string;
    calendar: {
        date: string;
        room: { id: number; name: string };
        events: CalendarEvent[];
    };
}

export interface BookingEdit {
    id: number;
    room_id: number;
    title: string;
    date: string;
    start_time: string;
    end_time: string;
    participants: number;
}
