<?php

namespace App\Services;

use App\Enums\BookingAttachmentType;
use App\Models\Booking;
use App\Models\BookingAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

class BookingResultService
{
    public function __construct(private BookingAttachmentService $attachments) {}

    /** @param array<int, UploadedFile> $files */
    public function uploadDocumentation(Booking $booking, User $actor, array $files, ?string $url = null): void
    {
        $stored = [];

        try {
            DB::transaction(function () use ($booking, $actor, $files, $url, &$stored) {
                DB::table('bookings')->where('id', $booking->id)->update(['updated_at' => DB::raw('updated_at')]);
                $booking = Booking::findOrFail($booking->id);
                $this->assertCanManage($booking, $actor);

                $existingFileCount = $booking->documentations()->whereNull('url')->count();

                if ($files !== [] && $existingFileCount + count($files) > 3) {
                    throw ValidationException::withMessages([
                        'documentation' => 'Maksimal 3 foto dokumentasi. Hapus foto yang tersimpan sebelum menambahkan lagi.',
                    ]);
                }

                if ($url !== null) {
                    $this->storeLink($booking, $actor, $url, BookingAttachmentType::Documentation);
                }

                foreach ($files as $file) {
                    $stored[] = $this->attachments->store($booking, $actor->id, $file, BookingAttachmentType::Documentation);
                }
            });
        } catch (Throwable $exception) {
            foreach ($stored as $attachment) {
                $this->attachments->deleteFile($attachment->path, $attachment->type);
            }

            throw $exception;
        }
    }

    public function uploadMeetingMinutes(
        Booking $booking,
        User $actor,
        ?UploadedFile $file,
        ?string $url = null,
    ): void {
        if ($file === null && $url === null) {
            throw ValidationException::withMessages([
                'meeting_minutes' => 'Pilih file notulensi atau masukkan tautannya.',
            ]);
        }

        $stored = [];

        try {
            DB::transaction(function () use ($booking, $actor, $file, $url, &$stored) {
                DB::table('bookings')->where('id', $booking->id)->update(['updated_at' => DB::raw('updated_at')]);
                $booking = Booking::findOrFail($booking->id);
                $this->assertCanManage($booking, $actor);

                if ($file !== null && $booking->meetingMinutes()->exists()) {
                    throw ValidationException::withMessages([
                        'meeting_minutes' => 'Slot file notulensi sudah terisi. Hapus file yang tersimpan sebelum menambahkan lagi.',
                    ]);
                }

                if ($url !== null) {
                    $this->storeLink($booking, $actor, $url, BookingAttachmentType::MeetingMinutes);
                }

                if ($file !== null) {
                    $stored[] = $this->attachments->store(
                        $booking,
                        $actor->id,
                        $file,
                        BookingAttachmentType::MeetingMinutes,
                    );
                }
            });
        } catch (Throwable $exception) {
            foreach ($stored as $attachment) {
                if ($attachment->path !== null) {
                    $this->attachments->deleteFile($attachment->path, $attachment->type);
                }
            }

            throw $exception;
        }
    }

    public function response(Booking $booking, BookingAttachment $attachment, User $actor): StreamedResponse
    {
        $this->assertCanManage($booking, $actor);
        $this->assertResultAttachment($booking, $attachment);
        abort_unless($attachment->url === null && is_string($attachment->path), 404);
        $disk = Storage::disk('local');

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->response($attachment->path, $attachment->original_filename, [
            'Content-Type' => $attachment->mime_type ?? 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function delete(Booking $booking, BookingAttachment $attachment, User $actor): void
    {
        $this->assertCanManage($booking, $actor);

        $this->assertResultAttachment($booking, $attachment);
        DB::transaction(fn () => $this->remove($attachment));
    }

    private function assertResultAttachment(Booking $booking, BookingAttachment $attachment): void
    {
        abort_unless(
            $attachment->booking_id === $booking->id
                && in_array($attachment->getRawOriginal('type'), [
                    BookingAttachmentType::Documentation->value,
                    BookingAttachmentType::MeetingMinutes->value,
                ], true),
            404,
            'Lampiran tidak ditemukan.',
        );
    }

    private function assertCanManage(Booking $booking, User $actor): void
    {
        if (! $actor->isAdmin() && ($actor->role !== 'user' || $booking->user_id !== $actor->id)) {
            throw new AccessDeniedHttpException('Anda tidak memiliki akses ke hasil rapat ini.');
        }

        $booking->loadMissing('status');

        abort_unless(
            $booking->status->code === 'FINISHED',
            403,
            'Hasil rapat hanya dapat ditambahkan setelah booking berstatus selesai.',
        );
    }

    private function remove(BookingAttachment $attachment): void
    {
        $attachment->delete();

        $path = $attachment->path;

        if ($path !== null) {
            DB::afterCommit(fn () => $this->attachments->deleteFile($path, $attachment->type));
        }
    }

    private function storeLink(
        Booking $booking,
        User $actor,
        string $url,
        BookingAttachmentType $type,
    ): BookingAttachment {
        $this->assertLinkSlotAvailable($booking, $url, $type);

        return $booking->attachments()->create([
            'original_filename' => parse_url($url, PHP_URL_HOST) ?: 'Tautan eksternal',
            'url' => $url,
            'type' => $type,
            'uploaded_by' => $actor->id,
        ]);
    }

    private function assertLinkSlotAvailable(
        Booking $booking,
        string $url,
        BookingAttachmentType $type,
    ): void {
        $links = $booking->attachments()->where('type', $type->value)->whereNotNull('url');

        if ((clone $links)->where('url', $url)->exists()) {
            $field = match ($type) {
                BookingAttachmentType::Documentation => 'documentation_url',
                BookingAttachmentType::MeetingMinutes => 'meeting_minutes_url',
                BookingAttachmentType::Banner => 'url',
            };

            throw ValidationException::withMessages([
                $field => 'Tautan ini sudah tersimpan untuk jenis lampiran tersebut pada booking ini.',
            ]);
        }

        if ($links->count() >= 1) {
            $field = $type === BookingAttachmentType::Documentation
                ? 'documentation_url'
                : 'meeting_minutes_url';

            throw ValidationException::withMessages([
                $field => 'Slot tautan sudah terisi. Hapus tautan yang tersimpan sebelum menambahkan lagi.',
            ]);
        }
    }
}
