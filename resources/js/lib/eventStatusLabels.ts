import type { BookingStatusCode } from '@/types/booking';

export const eventStatusLabels: Record<BookingStatusCode, string> = {
    PENDING: 'Menunggu Persetujuan',
    APPROVED: 'Disetujui',
    FINISHED: 'Selesai',
    REJECTED: 'Ditolak',
    CANCELLED: 'Dibatalkan',
};

export function bookingStatusLabel(status: string): string {
    return (
        eventStatusLabels[status.toUpperCase() as BookingStatusCode] ?? status
    );
}
