<?php

use App\Enums\BookingAttachmentType;
use App\Models\Booking;
use App\Models\BookingAttachment;
use App\Models\BookingStatus;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingAttachmentService;
use App\Services\BookingResultService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    $this->owner = User::create([
        'name' => 'Owner', 'username' => 'result-owner', 'password' => 'password',
        'role_id' => Role::where('code', 'user')->firstOrFail()->id,
    ]);
    $room = Room::create(['name' => 'Meeting room', 'location' => 'Office', 'capacity' => 10, 'is_available' => true]);
    $status = BookingStatus::create(['code' => 'FINISHED', 'label' => 'Finished']);
    $this->booking = Booking::create([
        'room_id' => $room->id, 'user_id' => $this->owner->id, 'status_id' => $status->id,
        'title' => 'Private meeting', 'date' => '2026-09-01', 'start_time' => '09:00',
        'end_time' => '10:00', 'participants_count' => 2,
    ]);
});

it('serves meeting results only to the owner and administrators', function (string $role, int $status, string $type) {
    $actor = $role === 'owner' ? $this->owner : User::create([
        'name' => 'Visitor', 'username' => 'result-visitor', 'password' => 'password',
        'role_id' => Role::where('code', $role)->firstOrFail()->id,
    ]);
    $path = 'booking-results/private.pdf';
    Storage::disk('local')->put($path, 'private content');
    $attachment = $this->booking->attachments()->create([
        'original_filename' => 'meeting.pdf', 'filename' => 'private.pdf', 'path' => $path,
        'type' => $type, 'mime_type' => 'application/pdf', 'size' => 15, 'uploaded_by' => $this->owner->id,
    ]);
    $route = $actor->isAdmin() ? 'admin.bookings.results.show' : 'booking.results.show';
    $response = $this->actingAs($actor)->get(route($route, [$this->booking, $attachment]));
    $response->assertStatus($status);

    if ($status === 200) {
        $response->assertStreamedContent('private content')
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    }

    Storage::disk('public')->assertMissing($path);
})->with([
    'owner' => ['owner', 200],
    'other user' => ['user', 403],
    'admin' => ['admin', 200],
    'super admin' => ['super_admin', 200],
    'display' => ['display', 403],
])->with(['documentation', 'meeting_minutes']);

it('rejects unauthenticated access and attachments outside the requested booking', function (string $case) {
    $attachment = $this->booking->attachments()->create([
        'original_filename' => 'meeting.pdf', 'filename' => 'private.pdf', 'path' => 'booking-results/private.pdf',
        'type' => BookingAttachmentType::MeetingMinutes, 'mime_type' => 'application/pdf',
        'size' => 15, 'uploaded_by' => $this->owner->id,
    ]);

    if ($case === 'guest') {
        $this->get(route('booking.results.show', [$this->booking, $attachment]))->assertRedirect(route('login'));

        return;
    }

    if ($case === 'another booking') {
        $other = $this->booking->replicate();
        $other->save();
        $attachment->update(['booking_id' => $other->id]);
    } elseif ($case === 'banner') {
        $attachment->update(['type' => BookingAttachmentType::Banner]);
    } elseif ($case === 'deleted') {
        $attachment->delete();
    }

    $this->actingAs($this->owner)->get(route('booking.results.show', [$this->booking, $attachment]))->assertNotFound();
})->with(['guest', 'another booking', 'banner', 'deleted', 'missing file']);

it('moves old public results including orphan files while preserving banners and contents', function (bool $alreadyCopied) {
    Storage::disk('public')->put('booking-results/legacy.pdf', 'legacy contents');
    Storage::disk('public')->put('banners/banner.png', 'public banner');

    if ($alreadyCopied) {
        Storage::disk('local')->put('booking-results/legacy.pdf', 'legacy contents');
    }

    $this->artisan('booking-results:privatize')->assertSuccessful();
    Storage::disk('public')->assertMissing('booking-results/legacy.pdf');
    Storage::disk('public')->assertExists('banners/banner.png');
    expect(Storage::disk('local')->get('booking-results/legacy.pdf'))->toBe('legacy contents');
    $this->artisan('booking-results:privatize')->assertSuccessful();
})->with([false, true]);

it('does not remove or overwrite conflicting copies when moving old results', function () {
    Storage::disk('public')->put('booking-results/legacy.pdf', 'original contents');
    Storage::disk('local')->put('booking-results/legacy.pdf', 'different contents');

    expect(fn () => $this->artisan('booking-results:privatize')->run())->toThrow(RuntimeException::class);
    expect(Storage::disk('public')->get('booking-results/legacy.pdf'))->toBe('original contents');
    expect(Storage::disk('local')->get('booking-results/legacy.pdf'))->toBe('different contents');
});

it('reports failed file cleanup while keeping deleted metadata for tracing', function () {
    $attachment = $this->booking->attachments()->create([
        'original_filename' => 'meeting.pdf', 'filename' => 'private.pdf', 'path' => 'booking-results/private.pdf',
        'type' => BookingAttachmentType::MeetingMinutes, 'mime_type' => 'application/pdf',
        'size' => 15, 'uploaded_by' => $this->owner->id,
    ]);
    Exceptions::fake();
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('delete')->with($attachment->path)->once()->andReturn(false);
    Storage::shouldReceive('disk')->with('local')->once()->andReturn($disk);

    $this->actingAs($this->owner)->delete(route('booking.results.destroy', [$this->booking, $attachment]))->assertRedirect();
    $this->assertSoftDeleted($attachment);
    Exceptions::assertReported(RuntimeException::class);
});

it('rejects adding a second minutes file when both requests loaded an older relation', function () {
    $first = $this->booking->fresh()->load('meetingMinutes');
    $second = $this->booking->fresh()->load('meetingMinutes');
    $service = app(BookingResultService::class);
    $service->uploadMeetingMinutes($first, $this->owner, UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'));
    $previous = $this->booking->fresh()->meetingMinutes;
    expect(fn () => $service->uploadMeetingMinutes(
        $second,
        $this->owner,
        UploadedFile::fake()->create('second.pdf', 10, 'application/pdf'),
    ))->toThrow(ValidationException::class);

    expect($this->booking->attachments()->where('type', 'meeting_minutes')->count())->toBe(1);
    $current = $this->booking->fresh()->meetingMinutes;
    expect($current->id)->toBe($previous->id);
    $this->assertNotSoftDeleted($previous);
    Storage::disk('local')->assertExists($previous->path);
    Storage::disk('local')->assertExists($current->path);
});

it('stores documentation links as protected booking attachments', function () {
    $url = 'https://docs.example.test/meeting';

    $this->actingAs($this->owner)
        ->post(route('booking.results.documentation', $this->booking), [
            'documentation_url' => $url,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $attachment = $this->booking->attachments()->sole();

    expect($attachment->url)->toBe($url);
    expect($attachment->original_filename)->toBe('docs.example.test');
    expect($attachment->path)->toBeNull();
    $this->assertDatabaseHas('booking_attachments', [
        'id' => $attachment->id,
        'type' => BookingAttachmentType::Documentation->value,
        'url' => $url,
        'path' => null,
    ]);
});

it('enforces documentation file and link limits across uploads', function () {
    $this->actingAs($this->owner)
        ->post(route('booking.results.documentation', $this->booking), [
            'documentation' => [
                UploadedFile::fake()->create('first.png', 10, 'image/png'),
                UploadedFile::fake()->create('second.png', 10, 'image/png'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->post(route('booking.results.documentation', $this->booking), [
        'documentation' => [UploadedFile::fake()->create('third.png', 10, 'image/png')],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->post(route('booking.results.documentation', $this->booking), [
        'documentation_url' => 'https://docs.example.test/meeting',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->post(route('booking.results.documentation', $this->booking), [
        'documentation' => [UploadedFile::fake()->create('fourth.png', 10, 'image/png')],
    ])->assertSessionHasErrors([
        'documentation' => 'Maksimal 3 foto dokumentasi. Hapus foto yang tersimpan sebelum menambahkan lagi.',
    ]);

    $this->post(route('booking.results.documentation', $this->booking), [
        'documentation_url' => 'https://other.example.test/meeting',
    ])->assertSessionHasErrors([
        'documentation_url' => 'Slot tautan sudah terisi. Hapus tautan yang tersimpan sebelum menambahkan lagi.',
    ]);

    expect($this->booking->documentations()->count())->toBe(4)
        ->and($this->booking->documentations()->whereNull('url')->count())->toBe(3)
        ->and($this->booking->documentations()->whereNotNull('url')->count())->toBe(1);
});

it('rejects more than three documentation files in one upload request', function () {
    $this->actingAs($this->owner)
        ->post(route('booking.results.documentation', $this->booking), [
            'documentation' => [
                UploadedFile::fake()->create('first.png', 10, 'image/png'),
                UploadedFile::fake()->create('second.png', 10, 'image/png'),
                UploadedFile::fake()->create('third.png', 10, 'image/png'),
                UploadedFile::fake()->create('fourth.png', 10, 'image/png'),
            ],
        ])
        ->assertSessionHasErrors('documentation');

    expect($this->booking->documentations()->count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('keeps over-limit legacy documentation and blocks further uploads', function () {
    foreach (range(1, 4) as $index) {
        $this->booking->attachments()->create([
            'original_filename' => "legacy-{$index}.png",
            'path' => "booking-results/legacy-{$index}.png",
            'type' => BookingAttachmentType::Documentation,
            'uploaded_by' => $this->owner->id,
        ]);
    }

    foreach (range(1, 2) as $index) {
        $this->booking->attachments()->create([
            'original_filename' => "legacy-link-{$index}.example.test",
            'url' => "https://legacy-link-{$index}.example.test",
            'type' => BookingAttachmentType::Documentation,
            'uploaded_by' => $this->owner->id,
        ]);
    }

    $this->actingAs($this->owner)
        ->post(route('booking.results.documentation', $this->booking), [
            'documentation' => [UploadedFile::fake()->create('new.png', 10, 'image/png')],
        ])
        ->assertSessionHasErrors([
            'documentation' => 'Maksimal 3 foto dokumentasi. Hapus foto yang tersimpan sebelum menambahkan lagi.',
        ]);

    $this->post(route('booking.results.documentation', $this->booking), [
        'documentation_url' => 'https://new.example.test/meeting',
    ])->assertSessionHasErrors([
        'documentation_url' => 'Slot tautan sudah terisi. Hapus tautan yang tersimpan sebelum menambahkan lagi.',
    ]);

    expect($this->booking->documentations()->count())->toBe(6);
});

it('adds https when a documentation or minutes link is entered without a scheme', function (string $route, string $field) {
    $this->actingAs($this->owner)
        ->post(route($route, $this->booking), [
            $field => 'google.com',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $attachment = $this->booking->attachments()->sole();

    expect($attachment->url)->toBe('https://google.com');
})->with([
    'documentation' => ['booking.results.documentation', 'documentation_url'],
    'minutes' => ['booking.results.meeting-minutes', 'meeting_minutes_url'],
]);

it('rejects incomplete domains for documentation and minutes links', function (string $route, string $field, string $url) {
    $this->actingAs($this->owner)
        ->post(route($route, $this->booking), [
            $field => $url,
        ])
        ->assertSessionHasErrors($field);

    expect($this->booking->attachments()->count())->toBe(0);
})->with([
    'bare documentation name' => ['booking.results.documentation', 'documentation_url', 'google'],
    'bare minutes name' => ['booking.results.meeting-minutes', 'meeting_minutes_url', 'drive'],
    'documentation host with trailing dot' => ['booking.results.documentation', 'documentation_url', 'google.'],
    'minutes host with trailing dot' => ['booking.results.meeting-minutes', 'meeting_minutes_url', 'drive.'],
]);

it('rejects duplicate links within a booking result type', function (string $route, string $field, string $type) {
    $url = 'https://links.example.test/meeting';
    $payload = [$field => $url];

    $this->actingAs($this->owner)
        ->post(route($route, $this->booking), $payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->post(route($route, $this->booking), $payload)
        ->assertSessionHasErrors($field);

    expect($this->booking->attachments()->where('type', $type)->where('url', $url)->count())->toBe(1);
})->with([
    'documentation' => [
        'booking.results.documentation',
        'documentation_url',
        BookingAttachmentType::Documentation->value,
    ],
    'minutes' => [
        'booking.results.meeting-minutes',
        'meeting_minutes_url',
        BookingAttachmentType::MeetingMinutes->value,
    ],
]);

it('allows the same link for different booking result types', function () {
    $url = 'https://links.example.test/meeting';

    $this->actingAs($this->owner)
        ->post(route('booking.results.documentation', $this->booking), [
            'documentation_url' => $url,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->post(route('booking.results.meeting-minutes', $this->booking), [
        'meeting_minutes_url' => $url,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($this->booking->attachments()->where('url', $url)->count())->toBe(2);
});

it('stores a minutes file and link in independent slots', function () {
    $file = UploadedFile::fake()->create('minutes.pdf', 10, 'application/pdf');
    $url = 'https://minutes.example.test/meeting';

    $this->actingAs($this->owner)
        ->post(route('booking.results.meeting-minutes', $this->booking), [
            'meeting_minutes' => $file,
            'meeting_minutes_url' => $url,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->booking->refresh();
    $storedFile = $this->booking->meetingMinutes;
    $storedLink = $this->booking->meetingMinutesLink;

    expect($storedFile->url)->toBeNull();
    expect($storedLink->url)->toBe($url);
    expect($this->booking->attachments()->where('type', BookingAttachmentType::MeetingMinutes)->count())->toBe(2);
    Storage::disk('local')->assertExists($storedFile->path);

    $this->post(route('booking.results.meeting-minutes', $this->booking), [
        'meeting_minutes' => UploadedFile::fake()->create('second.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors([
        'meeting_minutes' => 'Slot file notulensi sudah terisi. Hapus file yang tersimpan sebelum menambahkan lagi.',
    ]);

    $this->post(route('booking.results.meeting-minutes', $this->booking), [
        'meeting_minutes_url' => 'https://other-minutes.example.test/meeting',
    ])->assertSessionHasErrors([
        'meeting_minutes_url' => 'Slot tautan sudah terisi. Hapus tautan yang tersimpan sebelum menambahkan lagi.',
    ]);

    expect($this->booking->attachments()->where('type', BookingAttachmentType::MeetingMinutes)->count())->toBe(2);

    $this->delete(route('booking.results.destroy', [$this->booking, $storedFile]))
        ->assertRedirect();

    $this->post(route('booking.results.meeting-minutes', $this->booking), [
        'meeting_minutes' => UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf'),
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($this->booking->meetingMinutes()->exists())->toBeTrue()
        ->and($this->booking->meetingMinutesLink()->exists())->toBeTrue();
});

it('rejects invalid external result links and empty result submissions', function (string $route, array $payload, string $field) {
    $this->actingAs($this->owner)
        ->post(route($route, $this->booking), $payload)
        ->assertSessionHasErrors($field);

    expect($this->booking->attachments()->count())->toBe(0);
})->with([
    'invalid documentation protocol' => [
        'booking.results.documentation',
        ['documentation_url' => 'javascript:alert(1)'],
        'documentation_url',
    ],
    'empty documentation' => ['booking.results.documentation', [], 'documentation'],
    'invalid minutes protocol' => [
        'booking.results.meeting-minutes',
        ['meeting_minutes_url' => 'ftp://files.example.test/minutes'],
        'meeting_minutes_url',
    ],
    'empty minutes' => ['booking.results.meeting-minutes', [], 'meeting_minutes'],
]);

it('does not serve external attachment URLs through the private file endpoint', function () {
    $attachment = $this->booking->attachments()->create([
        'original_filename' => 'docs.example.test',
        'url' => 'https://docs.example.test/meeting',
        'type' => BookingAttachmentType::Documentation,
        'uploaded_by' => $this->owner->id,
    ]);

    $this->actingAs($this->owner)
        ->get(route('booking.results.show', [$this->booking, $attachment]))
        ->assertNotFound();
});

it('removes the uploaded file when attachment metadata cannot be saved', function () {
    expect(fn () => app(BookingAttachmentService::class)->store(
        $this->booking,
        $this->owner->id + 1000,
        UploadedFile::fake()->create('minutes.pdf', 10, 'application/pdf'),
        BookingAttachmentType::MeetingMinutes,
    ))->toThrow(QueryException::class);

    expect(Storage::disk('local')->allFiles())->toBe([]);
    expect($this->booking->attachments()->count())->toBe(0);
});

it('preserves existing minutes slots when a combined upload contains a duplicate link', function () {
    $service = app(BookingResultService::class);
    $url = 'https://minutes.example.test/meeting';
    $service->uploadMeetingMinutes($this->booking, $this->owner, null, $url);
    $storedLink = $this->booking->fresh()->meetingMinutesLink;

    expect(fn () => $service->uploadMeetingMinutes(
        $this->booking,
        $this->owner,
        UploadedFile::fake()->create('new.pdf', 10, 'application/pdf'),
        $url,
    ))->toThrow(ValidationException::class);

    $this->assertNotSoftDeleted($storedLink);
    expect($this->booking->attachments()->count())->toBe(1);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('rolls back the entire documentation batch when a later upload fails', function () {
    $invalid = new UploadedFile('/missing-upload', 'missing.pdf', null, UPLOAD_ERR_NO_FILE, true);
    expect(fn () => app(BookingResultService::class)->uploadDocumentation($this->booking, $this->owner, [
        UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'), $invalid,
    ]))->toThrow(ValidationException::class);
    expect($this->booking->attachments()->count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('keeps the file if deleting its metadata fails', function () {
    $service = app(BookingResultService::class);
    $service->uploadDocumentation($this->booking, $this->owner, [UploadedFile::fake()->create('original.pdf', 10, 'application/pdf')]);
    $attachment = $this->booking->attachments()->firstOrFail();
    BookingAttachment::deleting(fn () => throw new RuntimeException('Delete failed'));

    try {
        expect(fn () => $service->delete($this->booking, $attachment, $this->owner))->toThrow(RuntimeException::class, 'Delete failed');
    } finally {
        Event::forget('eloquent.deleting: '.BookingAttachment::class);
    }
    $this->assertNotSoftDeleted($attachment);
    Storage::disk('local')->assertExists($attachment->path);
});

it('cleans partial writes when storage fails without saving metadata', function () {
    $file = UploadedFile::fake()->create('minutes.pdf', 10, 'application/pdf');
    $path = "booking-results/{$this->booking->id}/meeting_minutes/{$file->hashName()}";
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('writeStream')->once()->andReturn(false);
    $disk->shouldReceive('delete')->with($path)->once()->andReturn(true);
    Storage::shouldReceive('disk')->with('local')->andReturn($disk);

    expect(fn () => app(BookingAttachmentService::class)->store($this->booking, $this->owner->id, $file, BookingAttachmentType::MeetingMinutes))
        ->toThrow(RuntimeException::class, 'Gagal menyimpan file hasil rapat.');
    expect($this->booking->attachments()->count())->toBe(0);
});
