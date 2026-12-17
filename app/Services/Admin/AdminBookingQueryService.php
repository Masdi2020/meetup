<?php

namespace App\Services\Admin;

use App\Enums\BookingAttachmentType;
use App\Models\Booking;
use App\Models\BookingAttachment;
use App\Models\BookingStatus;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AdminBookingQueryService
{
    /** @var array<string, string> */
    public const EXPORT_COLUMNS = [
        'id' => 'ID',
        'borrower' => 'Peminjam',
        'room' => 'Ruangan',
        'activity' => 'Kegiatan',
        'date' => 'Tanggal',
        'start' => 'Waktu Mulai',
        'end' => 'Waktu Selesai',
        'participants' => 'Jumlah Peserta',
        'status' => 'Status',
        'request' => 'Catatan/Request',
        'processed_notes' => 'Catatan Proses',
        'submitted_at' => 'Dibuat Pada',
        'processed_at' => 'Diproses Pada',
    ];

    /** @var array<int, string> */
    public const EXPORT_STATUSES = [
        'PENDING',
        'APPROVED',
        'REJECTED',
        'CANCELLED',
        'FINISHED',
    ];

    /** @return array<string, mixed> */
    public function indexData(string $search, string $status, ?int $roomId): array
    {
        $bookings = $this->filteredBookings($search, $status, $roomId)
            ->with([
                'documentations:id,booking_id,original_filename,path,url',
                'banner:id,booking_id,original_filename,path',
                'meetingMinutes:id,booking_id,original_filename,path,url',
                'meetingMinutesLink:id,booking_id,original_filename,path,url',
            ])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Booking $booking) => [
                'id' => $booking->id,
                'room_id' => $booking->room_id,
                'room' => $booking->room->name,
                'room_has_display' => (bool) $booking->room->has_display,
                'banner' => $booking->room->has_display && $booking->banner ? [
                    'original_filename' => (string) $booking->banner->original_filename,
                    'path' => (string) $booking->banner->path,
                ] : null,
                'borrower' => $booking->user->name ?? 'Pengguna dihapus',
                'activity' => $booking->title,
                'date' => $booking->date->format('d/m/Y'),
                'start' => $booking->start_time->format('H:i'),
                'end' => $booking->end_time->format('H:i'),
                'participants' => $booking->participants_count,
                'status' => strtolower($booking->status->code),
                'request' => $booking->notes,
                'processed_notes' => $booking->processed_notes,
                'documentations' => $booking->documentations->map(fn ($attachment) => [
                    'id' => (int) $attachment->id,
                    'original_filename' => (string) $attachment->original_filename,
                    'path' => $attachment->path,
                    'url' => $attachment->url,
                ])->values()->all(),
                'meeting_minutes' => $booking->meetingMinutes ? [
                    'id' => (int) $booking->meetingMinutes->id,
                    'original_filename' => (string) $booking->meetingMinutes->original_filename,
                    'path' => $booking->meetingMinutes->path,
                    'url' => $booking->meetingMinutes->url,
                ] : null,
                'meeting_minutes_link' => $booking->meetingMinutesLink ? [
                    'id' => (int) $booking->meetingMinutesLink->id,
                    'original_filename' => (string) $booking->meetingMinutesLink->original_filename,
                    'path' => $booking->meetingMinutesLink->path,
                    'url' => $booking->meetingMinutesLink->url,
                ] : null,
            ]);

        $statuses = BookingStatus::query()
            ->select('id', 'code', 'label')
            ->withCount('bookings')
            ->orderBy('id')
            ->get();
        $counts = $statuses->pluck('bookings_count', 'code');

        return [
            'bookings' => $bookings,
            'rooms' => Room::select('id', 'name', 'has_display')->orderBy('name')->get(),
            'users' => User::query()
                ->select('id', 'name', 'role_id')
                ->whereHas('assignedRole', fn ($query) => $query->whereIn('code', ['user', 'admin', 'super_admin']))
                ->orderBy('name')
                ->get(),
            'statuses' => $statuses->map(fn (BookingStatus $bookingStatus) => [
                'code' => strtolower($bookingStatus->code),
                'label' => ucfirst(strtolower($bookingStatus->label)),
            ]),
            'exportOptions' => [
                'columns' => collect(self::EXPORT_COLUMNS)->map(fn (string $label, string $key) => [
                    'key' => $key,
                    'label' => $label,
                ])->values(),
                'statuses' => collect(self::EXPORT_STATUSES)->map(fn (string $code) => [
                    'value' => strtolower($code),
                    'label' => ucfirst(strtolower($code)),
                ]),
            ],
            'stats' => [
                'total' => Booking::count(),
                'pending' => $counts->get('PENDING', 0),
                'approved' => $counts->get('APPROVED', 0),
                'finished' => $counts->get('FINISHED', 0),
            ],
            'filters' => [
                'search' => $search,
                'status' => strtolower($status),
                'room' => $roomId ? (string) $roomId : '',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function exportData(
        array $data,
        string $search,
        string $status,
        ?int $roomId,
    ): array {
        /** @var array<int, string> $selectedColumns */
        $selectedColumns = $data['columns'];
        $includeDocumentation = (bool) ($data['include_documentation'] ?? false);
        $includeMeetingMinutes = (bool) ($data['include_meeting_minutes'] ?? false);
        $bookingsQuery = $this->exportBookingsQuery($data, $search, $status, $roomId);
        $preview = (bool) ($data['preview'] ?? false);
        $total = $preview ? (clone $bookingsQuery)->count() : null;

        $attachmentRelations = [];

        if ($includeDocumentation) {
            $attachmentRelations[] = 'documentations:id,booking_id,original_filename,path,url,type';
        }

        if ($includeMeetingMinutes) {
            $attachmentRelations[] = 'meetingMinutes:id,booking_id,original_filename,path,url,type';
            $attachmentRelations[] = 'meetingMinutesLink:id,booking_id,original_filename,path,url,type';
        }

        if ($attachmentRelations !== []) {
            $bookingsQuery->with($attachmentRelations);
        }

        $bookings = $bookingsQuery
            ->when($preview, fn ($query) => $query->limit(20))
            ->get();

        $result = [
            'columns' => collect($selectedColumns)->map(fn (string $key) => [
                'key' => $key,
                'label' => self::EXPORT_COLUMNS[$key],
            ])->prepend(['key' => 'number', 'label' => 'No'])->values(),
            'rows' => $bookings->values()->map(fn (Booking $booking, int $index) => collect($selectedColumns)
                ->mapWithKeys(fn (string $column) => [$column => $this->exportValue($booking, $column)])
                ->prepend($index + 1, 'number')
                ->put('booking_id', $booking->id)),
            'meta' => [
                'total' => $total ?? $bookings->count(),
                'exported_at' => now()->format('d/m/Y H:i'),
            ],
        ];

        if ($includeDocumentation || $includeMeetingMinutes) {
            $result['attachments'] = $bookings->flatMap(function (Booking $booking) use (
                $includeDocumentation,
                $includeMeetingMinutes,
            ): array {
                $attachments = [];

                if ($includeDocumentation) {
                    $attachments = $booking->documentations
                        ->map(fn (BookingAttachment $attachment) => $this->exportAttachment($booking, $attachment))
                        ->all();
                }

                if ($includeMeetingMinutes) {
                    foreach ([$booking->meetingMinutes, $booking->meetingMinutesLink] as $attachment) {
                        if ($attachment instanceof BookingAttachment) {
                            $attachments[] = $this->exportAttachment($booking, $attachment);
                        }
                    }
                }

                return $attachments;
            })->values();
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createArchive(
        array $data,
        string $search,
        string $status,
        ?int $roomId,
        UploadedFile $bookingIndexFile,
        UploadedFile $attachmentIndexFile,
        string $format,
    ): string {
        $includeDocumentation = (bool) ($data['include_documentation'] ?? false);
        $includeMeetingMinutes = (bool) ($data['include_meeting_minutes'] ?? false);
        $bookingsQuery = $this->exportBookingsQuery($data, $search, $status, $roomId);
        $attachmentRelations = [];

        if ($includeDocumentation) {
            $attachmentRelations[] = 'documentations:id,booking_id,original_filename,path,url,type';
        }

        if ($includeMeetingMinutes) {
            $attachmentRelations[] = 'meetingMinutes:id,booking_id,original_filename,path,url,type';
            $attachmentRelations[] = 'meetingMinutesLink:id,booking_id,original_filename,path,url,type';
        }

        if ($attachmentRelations !== []) {
            $bookingsQuery->with($attachmentRelations);
        }

        $bookings = $bookingsQuery->get();
        $archivePath = tempnam(sys_get_temp_dir(), 'booking-export-');

        if ($archivePath === false) {
            throw new RuntimeException('Gagal menyiapkan file sementara untuk ekspor.');
        }

        $archive = new \ZipArchive;
        $opened = $archive->open($archivePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        if ($opened !== true) {
            $this->removeTemporaryArchive($archivePath);

            throw new RuntimeException('Gagal membuat arsip ZIP ekspor.');
        }

        try {
            $bookingIndexPath = $bookingIndexFile->getRealPath();

            if (
                ! $bookingIndexFile->isValid()
                || ! is_string($bookingIndexPath)
                || ! $archive->addFile($bookingIndexPath, "informasi-peminjaman.{$format}")
            ) {
                throw new RuntimeException('Gagal menambahkan informasi peminjaman ke arsip ekspor.');
            }

            $attachmentIndexPath = $attachmentIndexFile->getRealPath();

            if (
                ! $attachmentIndexFile->isValid()
                || ! is_string($attachmentIndexPath)
                || ! $archive->addFile($attachmentIndexPath, "indeks-lampiran.{$format}")
            ) {
                throw new RuntimeException('Gagal menambahkan indeks lampiran ke arsip ekspor.');
            }

            $disk = Storage::disk('local');

            foreach ($bookings as $booking) {
                $attachments = collect();

                if ($includeDocumentation) {
                    $attachments = $attachments->concat($booking->documentations);
                }

                if ($includeMeetingMinutes) {
                    $attachments = $attachments->concat(collect([
                        $booking->meetingMinutes,
                        $booking->meetingMinutesLink,
                    ])->filter());
                }

                foreach ($attachments as $attachment) {
                    if ($attachment->path === null) {
                        continue;
                    }

                    if (! $disk->exists($attachment->path)) {
                        throw new RuntimeException("File lampiran {$attachment->original_filename} tidak ditemukan.");
                    }

                    if (! $archive->addFile(
                        $disk->path($attachment->path),
                        $this->archivePath($booking, $attachment),
                    )) {
                        throw new RuntimeException("Gagal menambahkan file lampiran {$attachment->original_filename} ke arsip.");
                    }
                }
            }

            if (! $archive->close()) {
                throw new RuntimeException('Gagal menyelesaikan arsip ZIP ekspor.');
            }
        } catch (Throwable $exception) {
            $archive->close();
            $this->removeTemporaryArchive($archivePath);

            throw $exception;
        }

        return $archivePath;
    }

    /**
     * @param  array<int, string>|null  $statuses
     * @return Builder<Booking>
     */
    private function filteredBookings(
        string $search,
        string $status,
        ?int $roomId,
        ?array $statuses = null,
    ): Builder {
        $query = Booking::query()
            ->with([
                'room:id,name,has_display',
                'user:id,name',
                'status:id,code,label',
            ])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->orWhereHas('room', fn ($query) => $query->where('name', 'like', "%{$search}%"))))
            ->when($roomId, fn ($query) => $query->where('room_id', $roomId));

        if ($statuses !== null) {
            return $query->whereHas('status', fn ($query) => $query->whereIn('code', $statuses));
        }

        return $query->when(
            $status !== '',
            fn ($query) => $query->whereHas('status', fn ($query) => $query->where('code', $status))
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Builder<Booking>
     */
    private function exportBookingsQuery(
        array $data,
        string $search,
        string $status,
        ?int $roomId,
    ): Builder {
        /** @var array<int, string>|null $selectedStatuses */
        $selectedStatuses = $data['statuses'] ?? null;
        $query = $this->filteredBookings($search, $status, $roomId, $selectedStatuses);
        $period = $data['period'] ?? 'all';

        if ($period === 'date') {
            $query->whereDate('date', (string) $data['date']);
        } elseif ($period === 'range') {
            $query->whereBetween('date', [
                (string) $data['start_date'],
                (string) $data['end_date'],
            ]);
        } elseif ($period === 'month') {
            [$year, $month] = explode('-', (string) $data['month']);
            $query->whereYear('date', $year)->whereMonth('date', $month);
        } elseif ($period === 'year') {
            $query->whereYear('date', (int) $data['year']);
        }

        return $query
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->orderByDesc('id');
    }

    /** @return array<string, int|string|null> */
    private function exportAttachment(Booking $booking, BookingAttachment $attachment): array
    {
        return [
            'booking_id' => $booking->id,
            'id' => $attachment->id,
            'type' => $attachment->type->value,
            'original_filename' => $attachment->original_filename,
            'archive_path' => $attachment->path === null ? null : $this->archivePath($booking, $attachment),
            'url' => $attachment->url,
        ];
    }

    private function archivePath(Booking $booking, BookingAttachment $attachment): string
    {
        $category = match ($attachment->type) {
            BookingAttachmentType::Documentation => 'dokumentasi',
            BookingAttachmentType::MeetingMinutes => 'notulensi',
            default => throw new RuntimeException('Jenis lampiran tidak dapat dimasukkan ke arsip peminjaman.'),
        };
        $filename = basename(str_replace('\\', '/', $attachment->original_filename));
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) ?? '';
        $filename = trim($filename, '.-_') ?: 'lampiran';

        return sprintf(
            '%s/ID-%d/%s/%d-%s',
            $booking->date->format('Y'),
            $booking->id,
            $category,
            $attachment->id,
            $filename,
        );
    }

    private function removeTemporaryArchive(string $archivePath): void
    {
        if (is_file($archivePath) && ! unlink($archivePath)) {
            report(new RuntimeException('Gagal menghapus file sementara arsip ekspor.'));
        }
    }

    private function exportValue(Booking $booking, string $column): string|int
    {
        return match ($column) {
            'id' => $booking->id,
            'borrower' => $booking->user->name ?? 'Pengguna dihapus',
            'room' => $booking->room->name,
            'activity' => $booking->title,
            'date' => $booking->date->format('d/m/Y'),
            'start' => $booking->start_time->format('H:i'),
            'end' => $booking->end_time->format('H:i'),
            'participants' => $booking->participants_count,
            'status' => $booking->status->label,
            'request' => $booking->notes ?? '',
            'processed_notes' => $booking->processed_notes ?? '',
            'submitted_at' => $booking->created_at?->format('d/m/Y H:i') ?? '',
            'processed_at' => $booking->processed_at?->format('d/m/Y H:i') ?? '',
            default => 'Data tidak tersedia',
        };
    }
}
