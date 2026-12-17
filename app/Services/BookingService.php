<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatus;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class BookingService
{
    /**
     * @return Collection<int, array{start_time: string, end_time: string}>
     */
    public function activeIntervals(int $roomId, string $date, ?int $ignoreBookingId = null): Collection
    {
        return Booking::query()
            ->where('room_id', $roomId)
            ->whereDate('date', $date)
            ->when($ignoreBookingId, fn ($query) => $query->whereKeyNot($ignoreBookingId))
            ->active()
            ->orderBy('start_time')
            ->get(['start_time', 'end_time'])
            ->map(fn (Booking $booking) => [
                'start_time' => $booking->start_time->format('H:i'),
                'end_time' => $booking->end_time->format('H:i'),
            ]);
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function history(int $userId, string $status = ''): LengthAwarePaginator
    {
        return Booking::with([
            'room:id,name',
            'status:id,code,label',
            'documentations:id,booking_id,original_filename,path,mime_type,size,type,url',
            'meetingMinutes:id,booking_id,original_filename,path,mime_type,size,type,url',
            'meetingMinutesLink:id,booking_id,original_filename,path,mime_type,size,type,url',
        ])->where('user_id', $userId)
            ->when($status !== '', fn ($query) => $query->whereHas('status', fn ($query) => $query->where('code', $status)))
            ->orderBy('created_at')->orderBy('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Booking $booking): array => $this->formatHistoryBooking($booking));
    }

    /**
     * @return array<string, mixed>
     */
    private function formatHistoryBooking(Booking $booking): array
    {
        return [
            'id' => (int) $booking->id,
            'room_id' => (int) $booking->room_id,
            'room' => (string) $booking->room->name,
            'date' => (string) $booking->date->format('d/m/Y'),
            'time' => (string) $booking->start_time->format('H:i').' - '.$booking->end_time->format('H:i'),
            'start_time' => $booking->start_time->format('H:i'),
            'end_time' => $booking->end_time->format('H:i'),
            'participants' => $booking->participants_count,
            'title' => (string) $booking->title,
            'status' => ucfirst(strtolower((string) $booking->status->code)),
            'results_available' => $booking->status->code === 'FINISHED',
            'documentations' => $booking->documentations->map(fn ($attachment) => [
                'id' => (int) $attachment->id,
                'original_filename' => (string) $attachment->original_filename,
                'path' => $attachment->path,
                'mime_type' => $attachment->mime_type,
                'url' => $attachment->url,
            ])->values()->all(),
            'meeting_minutes' => $booking->meetingMinutes ? [
                'id' => (int) $booking->meetingMinutes->id,
                'original_filename' => (string) $booking->meetingMinutes->original_filename,
                'path' => $booking->meetingMinutes->path,
                'mime_type' => $booking->meetingMinutes->mime_type,
                'url' => $booking->meetingMinutes->url,
            ] : null,
            'meeting_minutes_link' => $booking->meetingMinutesLink ? [
                'id' => (int) $booking->meetingMinutesLink->id,
                'original_filename' => (string) $booking->meetingMinutesLink->original_filename,
                'path' => $booking->meetingMinutesLink->path,
                'mime_type' => $booking->meetingMinutesLink->mime_type,
                'url' => $booking->meetingMinutesLink->url,
            ] : null,
        ];
    }

    /** @return Collection<int, array{value: string, label: string}> */
    public function historyStatuses(): Collection
    {
        return BookingStatus::query()
            ->select(['code', 'label'])
            ->orderBy('id')
            ->get()
            ->map(fn (BookingStatus $status) => [
                'value' => ucfirst(strtolower($status->code)),
                'label' => ucfirst(strtolower($status->label)),
            ]);
    }
}
