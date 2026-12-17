<?php

use App\Enums\BookingAttachmentType;
use App\Models\Booking;
use App\Models\BookingStatus;
use App\Models\Facility;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function filterUser(string $name, string $username, string $role): User
{
    return User::create([
        'name' => $name,
        'username' => $username,
        'password' => 'password',
        'role_id' => Role::where('code', $role)->firstOrFail()->id,
    ]);
}

function filterRoom(string $name, string $location = 'Lantai 1'): Room
{
    return Room::create([
        'name' => $name,
        'capacity' => 10,
        'location' => $location,
        'is_available' => true,
        'has_display' => false,
    ]);
}

it('filters availability by multiple rooms and supports clearing the selection', function (bool $commaSeparated) {
    $user = filterUser('Pengguna', 'availability-user', 'user');
    $rooms = collect(['Anggrek', 'Melati', 'Mawar'])->map(fn ($name) => filterRoom($name));
    $status = BookingStatus::create(['code' => 'APPROVED', 'label' => 'Approved']);

    foreach ($rooms as $room) {
        Booking::create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'date' => '2026-09-08',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'title' => $room->name,
            'participants_count' => 5,
            'status_id' => $status->id,
        ]);
    }

    foreach (['month', 'week', 'day'] as $view) {
        $query = http_build_query([
            'date' => '2026-09-08',
            'view' => $view,
            'room' => $commaSeparated ? "{$rooms[0]->id},{$rooms[2]->id}" : [$rooms[0]->id, $rooms[2]->id],
        ]);
        $this->actingAs($user)->get('/availability?'.$query)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Availability')
                ->where('selectedRoomIds', [$rooms[0]->id, $rooms[2]->id])
                ->has('events', 2)
                ->where('events', fn ($events) => collect($events)->pluck('room')->sort()->values()->all() === ['Anggrek', 'Mawar']));
    }

    foreach ([
        [null, $rooms->pluck('id')->all()],
        ['', []],
        ['all', $rooms->pluck('id')->all()],
        [0, $rooms->pluck('id')->all()],
        [$rooms[1]->id, [$rooms[1]->id]],
        [[0], []],
        ['none', []],
        ['unknown,999999', []],
        ["{$rooms[1]->id},{$rooms[1]->id},999999", [$rooms[1]->id]],
    ] as [$filter, $expected]) {
        $query = http_build_query(['date' => '2026-09-08', 'room' => $filter]);
        $this->actingAs($user)->get('/availability?'.$query)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedRoomIds', $expected)
                ->has('events', count($expected)));
    }
})->with(['array' => false, 'comma-separated' => true]);

it('filters rooms on the server', function () {
    $admin = filterUser('Admin', 'filter-admin', 'admin');
    filterRoom('Ruang Anggrek', 'Lantai 2');
    filterRoom('Ruang Melati', 'Lantai 3');

    $this->actingAs($admin)
        ->get('/admin/rooms?search=Anggrek')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Room')
            ->has('rooms', 1)
            ->where('rooms.0.name', 'Ruang Anggrek')
            ->where('filters.search', 'Anggrek'));
});

it('filters facilities on the server', function () {
    $admin = filterUser('Admin', 'filter-admin', 'admin');
    Facility::create(['name' => 'Proyektor']);
    Facility::create(['name' => 'Papan Tulis']);

    $this->actingAs($admin)
        ->get('/admin/facilities?search=Proyektor')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Facility')
            ->has('facilities', 1)
            ->where('facilities.0.name', 'Proyektor')
            ->where('filters.search', 'Proyektor'));
});

it('filters users by search and role on the server', function () {
    $admin = filterUser('Admin', 'filter-admin', 'admin');
    filterUser('Alya User', 'alya', 'user');
    filterUser('Alya Display', 'alya-display', 'display');
    filterUser('Bima User', 'bima', 'user');

    $this->actingAs($admin)
        ->get('/admin/users?search=Alya&role=user')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/User')
            ->has('users', 1)
            ->where('users.0.username', 'alya')
            ->where('filters.search', 'Alya')
            ->where('filters.role', 'user'));
});

it('filters bookings by search status and room on the server', function () {
    $admin = filterUser('Admin', 'filter-admin', 'admin');
    $owner = filterUser('Pemilik Booking', 'booking-owner', 'user');
    $firstRoom = filterRoom('Ruang Utama');
    $secondRoom = filterRoom('Ruang Cadangan');
    $secondRoom->update(['has_display' => true]);
    $approved = BookingStatus::create([
        'code' => 'APPROVED',
        'label' => 'Approved',
    ]);
    $pending = BookingStatus::create([
        'code' => 'PENDING',
        'label' => 'Pending',
    ]);

    foreach ([
        [$firstRoom, $approved, 'Rapat Mingguan'],
        [$secondRoom, $approved, 'Rapat Mingguan'],
        [$secondRoom, $pending, 'Rapat Mingguan'],
    ] as [$room, $status, $title]) {
        Booking::create([
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'date' => '2026-09-03',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'title' => $title,
            'participants_count' => 5,
            'status_id' => $status->id,
        ]);
    }

    $this->actingAs($admin)
        ->get("/admin/bookings?search=Mingguan&status=approved&room={$secondRoom->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Booking')
            ->has('bookings.data', 1)
            ->where('bookings.data.0.room', 'Ruang Cadangan')
            ->where('bookings.data.0.participants', 5)
            ->where('bookings.data.0.status', 'approved')
            ->where('rooms', fn ($rooms) => collect($rooms)->pluck('has_display', 'id')->sortKeys()->all() === [
                $firstRoom->id => false,
                $secondRoom->id => true,
            ])
            ->where('statuses.0.code', 'approved')
            ->where('statuses.0.label', 'Approved')
            ->where('stats', ['total' => 3, 'pending' => 1, 'approved' => 2, 'finished' => 0])
            ->where('filters.search', 'Mingguan')
            ->where('filters.status', 'approved')
            ->where('filters.room', (string) $secondRoom->id));
});

it('includes banners in admin booking details only for rooms with a display', function () {
    $admin = filterUser('Admin', 'booking-banner-admin', 'admin');
    $owner = filterUser('Pemilik', 'booking-banner-owner', 'user');
    $displayRoom = filterRoom('Ruang Display');
    $displayRoom->update(['has_display' => true]);
    $emptyDisplayRoom = filterRoom('Ruang Display Kosong');
    $emptyDisplayRoom->update(['has_display' => true]);
    $roomWithoutDisplay = filterRoom('Ruang Tanpa Display');
    $status = BookingStatus::create(['code' => 'APPROVED', 'label' => 'Approved']);

    $bookingWithBanner = Booking::create([
        'room_id' => $displayRoom->id,
        'user_id' => $owner->id,
        'date' => '2026-09-03',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'title' => 'Rapat dengan banner',
        'participants_count' => 5,
        'status_id' => $status->id,
    ]);
    $bookingWithBanner->attachments()->create([
        'original_filename' => 'banner.png',
        'path' => 'banners/banner.png',
        'type' => BookingAttachmentType::Banner,
        'uploaded_by' => $owner->id,
    ]);

    Booking::create([
        'room_id' => $emptyDisplayRoom->id,
        'user_id' => $owner->id,
        'date' => '2026-09-03',
        'start_time' => '10:00',
        'end_time' => '11:00',
        'title' => 'Rapat tanpa banner',
        'participants_count' => 5,
        'status_id' => $status->id,
    ]);
    $bookingWithoutDisplay = Booking::create([
        'room_id' => $roomWithoutDisplay->id,
        'user_id' => $owner->id,
        'date' => '2026-09-03',
        'start_time' => '11:00',
        'end_time' => '12:00',
        'title' => 'Rapat tanpa display',
        'participants_count' => 5,
        'status_id' => $status->id,
    ]);
    $bookingWithoutDisplay->attachments()->create([
        'original_filename' => 'hidden-banner.png',
        'path' => 'banners/hidden-banner.png',
        'type' => BookingAttachmentType::Banner,
        'uploaded_by' => $owner->id,
    ]);

    $this->actingAs($admin)->get('/admin/bookings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('bookings.data', function ($bookings) use (
                $displayRoom,
                $emptyDisplayRoom,
                $roomWithoutDisplay,
            ) {
                $bookingsByRoom = collect($bookings)->keyBy('room_id');

                return $bookingsByRoom[$displayRoom->id]['room_has_display'] === true
                    && $bookingsByRoom[$displayRoom->id]['banner'] === [
                        'original_filename' => 'banner.png',
                        'path' => 'banners/banner.png',
                    ]
                    && $bookingsByRoom[$emptyDisplayRoom->id]['room_has_display'] === true
                    && $bookingsByRoom[$emptyDisplayRoom->id]['banner'] === null
                    && $bookingsByRoom[$roomWithoutDisplay->id]['room_has_display'] === false
                    && $bookingsByRoom[$roomWithoutDisplay->id]['banner'] === null;
            }));
});

it('includes external result links in the admin booking props', function () {
    $admin = filterUser('Admin', 'linked-results-admin', 'admin');
    $room = filterRoom('Ruang Tautan');
    $owner = filterUser('Pemilik', 'linked-results-owner', 'user');
    $status = BookingStatus::create(['code' => 'FINISHED', 'label' => 'Finished']);
    $booking = Booking::create([
        'room_id' => $room->id,
        'user_id' => $owner->id,
        'date' => '2026-09-03',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'title' => 'Meeting with links',
        'participants_count' => 5,
        'status_id' => $status->id,
    ]);
    $documentationUrl = 'https://docs.example.test/meeting';
    $minutesUrl = 'https://minutes.example.test/meeting';
    $booking->attachments()->create([
        'original_filename' => 'minutes.pdf',
        'path' => 'booking-results/minutes.pdf',
        'type' => 'meeting_minutes',
        'uploaded_by' => $owner->id,
    ]);
    $booking->attachments()->create([
        'original_filename' => 'docs.example.test',
        'url' => $documentationUrl,
        'type' => 'documentation',
        'uploaded_by' => $owner->id,
    ]);
    $booking->attachments()->create([
        'original_filename' => 'minutes.example.test',
        'url' => $minutesUrl,
        'type' => 'meeting_minutes',
        'uploaded_by' => $owner->id,
    ]);

    $this->actingAs($admin)->get('/admin/bookings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('bookings.data.0.documentations.0.url', $documentationUrl)
            ->where('bookings.data.0.meeting_minutes.original_filename', 'minutes.pdf')
            ->where('bookings.data.0.meeting_minutes_link.url', $minutesUrl));
});

it('loads booking statuses and their counts in a fixed number of queries', function (int $bookingCount) {
    $admin = filterUser('Admin', 'status-admin', 'admin');
    $room = filterRoom('Ruang Status');
    $approved = BookingStatus::create(['code' => 'APPROVED', 'label' => 'Approved']);
    $cancelled = BookingStatus::create(['code' => 'CANCELLED', 'label' => 'Cancelled']);
    BookingStatus::create(['code' => 'PENDING', 'label' => 'Pending']);
    $attributes = [
        'room_id' => $room->id,
        'user_id' => $admin->id,
        'date' => '2026-09-03',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'title' => 'Rapat Status',
        'participants_count' => 5,
        'status_id' => $approved->id,
    ];

    for ($index = 0; $index < $bookingCount; $index++) {
        Booking::create($attributes);
    }

    Booking::create($attributes)->delete();
    Booking::create([...$attributes, 'status_id' => $cancelled->id]);
    $statusQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$statusQueries) {
        if (str_contains($query->sql, 'booking_statuses')) {
            $statusQueries++;
        }
    });

    $this->actingAs($admin)->get('/admin/bookings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats', [
                'total' => $bookingCount + 1,
                'pending' => 0,
                'approved' => $bookingCount,
                'finished' => 0,
            ])
            ->has('statuses', 3));

    expect($statusQueries)->toBe(2);
})->with([1, 10]);

it('exports an automatic number column followed by the selected ID column', function () {
    $admin = filterUser('Admin', 'export-admin', 'admin');
    $owner = filterUser('Pemilik Booking', 'export-owner', 'user');
    $room = filterRoom('Ruang Ekspor');
    $approved = BookingStatus::create([
        'code' => 'APPROVED',
        'label' => 'Approved',
    ]);

    $bookings = collect(['Rapat Pertama', 'Rapat Kedua'])->map(fn (string $title, int $index) => Booking::create([
        'room_id' => $room->id,
        'user_id' => $owner->id,
        'date' => '2026-09-03',
        'start_time' => sprintf('%02d:00', 9 + $index),
        'end_time' => sprintf('%02d:00', 10 + $index),
        'title' => $title,
        'participants_count' => 5,
        'status_id' => $approved->id,
    ]));

    $query = [
        'columns' => ['id', 'activity'],
        'period' => 'all',
    ];

    $attachmentQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$attachmentQueries): void {
        if (str_contains($query->sql, 'booking_attachments')) {
            $attachmentQueries++;
        }
    });

    $response = $this->actingAs($admin)
        ->json('POST', '/admin/bookings/export-data', $query)
        ->assertOk()
        ->assertJsonPath('columns.0.key', 'number')
        ->assertJsonPath('columns.0.label', 'No')
        ->assertJsonPath('columns.1.key', 'id')
        ->assertJsonPath('columns.1.label', 'ID')
        ->assertJsonPath('rows.0.number', 1)
        ->assertJsonPath('rows.1.number', 2);

    expect($attachmentQueries)->toBe(0);
    expect($response->json('rows.*.id'))
        ->toEqualCanonicalizing($bookings->pluck('id')->all());
});

it('includes private file paths and external result links in archive export data', function () {
    $admin = filterUser('Admin', 'archive-data-admin', 'admin');
    $room = filterRoom('Archive data room');
    $status = BookingStatus::create(['code' => 'FINISHED', 'label' => 'Finished']);
    $booking = Booking::create([
        'room_id' => $room->id,
        'user_id' => $admin->id,
        'date' => '2026-09-03',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'title' => 'Archive data meeting',
        'participants_count' => 3,
        'status_id' => $status->id,
    ]);
    $documentationPath = "booking-results/{$booking->id}/documentation/photo.png";
    Storage::disk('local')->put($documentationPath, 'photo contents');
    $documentation = $booking->attachments()->create([
        'original_filename' => 'photo.png',
        'filename' => 'photo.png',
        'path' => $documentationPath,
        'type' => BookingAttachmentType::Documentation,
        'uploaded_by' => $admin->id,
    ]);
    $minutesUrl = 'https://docs.example.test/minutes';
    $minutesLink = $booking->attachments()->create([
        'original_filename' => 'docs.example.test',
        'url' => $minutesUrl,
        'type' => BookingAttachmentType::MeetingMinutes,
        'uploaded_by' => $admin->id,
    ]);

    $this->actingAs($admin)->json('POST', '/admin/bookings/export-data', [
        'columns' => ['activity'],
        'statuses' => ['FINISHED'],
        'period' => 'all',
        'include_documentation' => true,
        'include_meeting_minutes' => true,
    ])->assertOk()
        ->assertJsonPath('rows.0.booking_id', $booking->id)
        ->assertJsonPath('attachments.0.id', $documentation->id)
        ->assertJsonPath('attachments.0.archive_path', "2026/ID-{$booking->id}/dokumentasi/{$documentation->id}-photo.png")
        ->assertJsonPath('attachments.1.id', $minutesLink->id)
        ->assertJsonPath('attachments.1.archive_path', null)
        ->assertJsonPath('attachments.1.url', $minutesUrl);

    $this->actingAs($admin)->json('POST', '/admin/bookings/export-data', [
        'columns' => ['activity'],
        'statuses' => ['FINISHED'],
        'period' => 'all',
        'include_documentation' => true,
        'include_meeting_minutes' => false,
    ])->assertOk()
        ->assertJsonCount(1, 'attachments')
        ->assertJsonPath('attachments.0.id', $documentation->id);
});

it('downloads two indexes and only the selected category of matching uploaded files', function () {
    Storage::fake('local');
    $admin = filterUser('Admin', 'archive-download-admin', 'admin');
    $room = filterRoom('Archive download room');
    $finished = BookingStatus::create(['code' => 'FINISHED', 'label' => 'Finished']);
    $pending = BookingStatus::create(['code' => 'PENDING', 'label' => 'Pending']);
    $booking = Booking::create([
        'room_id' => $room->id,
        'user_id' => $admin->id,
        'date' => '2026-09-03',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'title' => 'Included meeting',
        'participants_count' => 3,
        'status_id' => $finished->id,
    ]);
    $includedPath = "booking-results/{$booking->id}/documentation/photo.png";
    Storage::disk('local')->put($includedPath, 'photo contents');
    $documentation = $booking->attachments()->create([
        'original_filename' => 'photo.png',
        'filename' => 'photo.png',
        'path' => $includedPath,
        'type' => BookingAttachmentType::Documentation,
        'uploaded_by' => $admin->id,
    ]);
    $minutesPath = "booking-results/{$booking->id}/meeting_minutes/minutes.pdf";
    Storage::disk('local')->put($minutesPath, 'minutes contents');
    $minutes = $booking->attachments()->create([
        'original_filename' => 'minutes.pdf',
        'filename' => 'minutes.pdf',
        'path' => $minutesPath,
        'type' => BookingAttachmentType::MeetingMinutes,
        'uploaded_by' => $admin->id,
    ]);
    $excludedBooking = Booking::create([
        'room_id' => $room->id,
        'user_id' => $admin->id,
        'date' => '2026-09-04',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'title' => 'Excluded meeting',
        'participants_count' => 2,
        'status_id' => $pending->id,
    ]);
    $excludedPath = "booking-results/{$excludedBooking->id}/documentation/excluded.png";
    Storage::disk('local')->put($excludedPath, 'excluded contents');
    $excludedBooking->attachments()->create([
        'original_filename' => 'excluded.png',
        'filename' => 'excluded.png',
        'path' => $excludedPath,
        'type' => BookingAttachmentType::Documentation,
        'uploaded_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->post('/admin/bookings/export-archive', [
        'columns' => ['id', 'activity'],
        'statuses' => ['FINISHED'],
        'period' => 'date',
        'date' => '2026-09-03',
        'format' => 'csv',
        'include_documentation' => true,
        'include_meeting_minutes' => false,
        'booking_index' => UploadedFile::fake()->createWithContent('informasi-peminjaman.csv', "ID,Kegiatan\n{$booking->id},Included meeting"),
        'attachment_index' => UploadedFile::fake()->createWithContent('indeks-lampiran.csv', "ID,Dokumentasi\n{$booking->id},photo.png"),
    ])->assertOk()->assertDownload();

    $archivePath = $response->baseResponse->getFile()->getPathname();
    $archive = new ZipArchive;
    expect($archive->open($archivePath))->toBeTrue();

    try {
        expect($archive->numFiles)->toBe(3);
        expect($archive->getFromName('informasi-peminjaman.csv'))->toBe("ID,Kegiatan\n{$booking->id},Included meeting");
        expect($archive->getFromName('indeks-lampiran.csv'))->toBe("ID,Dokumentasi\n{$booking->id},photo.png");
        expect($archive->getFromName("2026/ID-{$booking->id}/dokumentasi/{$documentation->id}-photo.png"))->toBe('photo contents');
        expect($archive->getFromName("2026/ID-{$booking->id}/notulensi/{$minutes->id}-minutes.pdf"))->toBeFalse();
        expect($archive->getFromName("2026/ID-{$excludedBooking->id}/dokumentasi/{$excludedBooking->id}-excluded.png"))->toBeFalse();
    } finally {
        $archive->close();

        if (is_file($archivePath)) {
            unlink($archivePath);
        }
    }
});

it('rejects unsupported booking export options through its form request', function () {
    $admin = filterUser('Admin', 'invalid-export-admin', 'admin');

    $query = [
        'columns' => ['password'],
        'statuses' => ['unknown'],
        'period' => 'invalid',
    ];

    $this->actingAs($admin)
        ->json('POST', '/admin/bookings/export-data', $query)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['columns.0', 'statuses.0', 'period']);
});

it('requires both indexes and attachment choices for archive exports', function () {
    $admin = filterUser('Admin', 'invalid-archive-admin', 'admin');

    $this->actingAs($admin)
        ->json('POST', '/admin/bookings/export-archive', [
            'columns' => ['id'],
            'statuses' => ['FINISHED'],
            'period' => 'all',
            'format' => 'docx',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'format',
            'include_documentation',
            'include_meeting_minutes',
            'booking_index',
            'attachment_index',
        ]);
});

it('restricts booking export queries to administrators', function () {
    $query = ['columns' => ['id'], 'period' => 'all'];

    $this->json('POST', '/admin/bookings/export-data', $query)->assertUnauthorized();
    $this->json('POST', '/admin/bookings/export-archive', [])->assertUnauthorized();

    $user = filterUser('Pengguna', 'export-forbidden-user', 'user');
    $this->actingAs($user)->json('POST', '/admin/bookings/export-data', $query)->assertForbidden();
    $this->json('POST', '/admin/bookings/export-archive', [])->assertForbidden();
});

it('requires a csrf token for booking export queries without a trusted origin', function () {
    $admin = filterUser('Admin', 'export-csrf-admin', 'admin');
    $query = ['columns' => ['id'], 'period' => 'all'];
    $token = 'export-csrf-token';
    $this->app->instance('env', 'local');

    $this->actingAs($admin)->withSession(['_token' => $token])
        ->json('POST', '/admin/bookings/export-data', $query)
        ->assertStatus(419);

    $this->withSession(['_token' => $token])
        ->json('POST', '/admin/bookings/export-data', $query, ['X-CSRF-TOKEN' => $token])
        ->assertOk()->assertJsonCount(0, 'rows');
});

it('accepts the refreshed xsrf cookie for export after login rotates the csrf token', function () {
    $admin = filterUser('Admin', 'export-login-admin', 'admin');
    $this->app->instance('env', 'local');
    $token = $this->get('/csrf-token')->json('token');
    $login = $this->withHeader('X-CSRF-TOKEN', $token)->post('/login', [
        'username' => $admin->username, 'password' => 'password',
    ])->assertRedirect();
    $cookie = $login->getCookie('XSRF-TOKEN', false);
    expect($cookie)->not->toBeNull();
    $query = ['columns' => ['id'], 'period' => 'all'];

    $this->json('POST', '/admin/bookings/export-data', $query)->assertStatus(419);
    $this->flushHeaders()->json('POST', '/admin/bookings/export-data', $query, [
        'X-XSRF-TOKEN' => $cookie->getValue(),
    ])->assertOk()->assertJsonCount(0, 'rows');

    $archiveResponse = $this->flushHeaders()->post('/admin/bookings/export-archive', [
        'columns' => ['id'],
        'statuses' => ['FINISHED'],
        'period' => 'all',
        'format' => 'csv',
        'include_documentation' => false,
        'include_meeting_minutes' => false,
        'booking_index' => UploadedFile::fake()->createWithContent('informasi-peminjaman.csv', "ID\n"),
        'attachment_index' => UploadedFile::fake()->createWithContent('indeks-lampiran.csv', "ID\n"),
    ], [
        'Accept' => 'application/json, application/zip',
        'X-XSRF-TOKEN' => $cookie->getValue(),
    ])->assertOk()->assertDownload();
    $archivePath = $archiveResponse->baseResponse->getFile()->getPathname();

    if (is_file($archivePath)) {
        unlink($archivePath);
    }
});

it('provides export choices that the export endpoint accepts', function () {
    $admin = filterUser('Admin', 'export-options-admin', 'admin');
    $response = $this->actingAs($admin)->get('/admin/bookings')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('exportOptions.columns', 13)
            ->has('exportOptions.statuses', 5)
            ->where('exportOptions.columns.0.key', 'id')
            ->where('exportOptions.columns.0.label', 'ID'));
    $options = $response->inertiaProps('exportOptions');

    $this->json('POST', '/admin/bookings/export-data', [
        'columns' => collect($options['columns'])->pluck('key')->all(),
        'statuses' => collect($options['statuses'])->pluck('value')->all(),
    ])->assertOk()->assertJsonCount(14, 'columns');
});

it('loads only twenty preview bookings but downloads all matching rows', function () {
    $admin = filterUser('Admin', 'preview-admin', 'admin');
    $room = filterRoom('Export room');
    $status = BookingStatus::create(['code' => 'APPROVED', 'label' => 'Approved']);
    for ($index = 0; $index < 25; $index++) {
        Booking::create([
            'room_id' => $room->id, 'user_id' => $admin->id, 'status_id' => $status->id,
            'date' => '2026-09-03', 'start_time' => '09:00', 'end_time' => '10:00',
            'title' => 'Export meeting', 'participants_count' => 2,
        ]);
    }
    $loaded = 0;
    Booking::retrieved(function () use (&$loaded) {
        $loaded++;
    });
    $query = ['columns' => ['id', 'activity'], 'room' => $room->id, 'statuses' => ['APPROVED'], 'period' => 'date', 'date' => '2026-09-03'];

    try {
        $this->actingAs($admin)->json('POST', '/admin/bookings/export-data', [...$query, 'preview' => 1])
            ->assertOk()->assertJsonCount(20, 'rows')->assertJsonPath('meta.total', 25);
        expect($loaded)->toBe(20);
        $loaded = 0;
        $this->json('POST', '/admin/bookings/export-data', [...$query, 'preview' => 0])
            ->assertOk()->assertJsonCount(25, 'rows')->assertJsonPath('meta.total', 25);
        expect($loaded)->toBe(25);
        $this->json('POST', '/admin/bookings/export-data', [...$query, 'preview' => 1, 'date' => '2026-09-04'])
            ->assertOk()->assertJsonCount(0, 'rows')->assertJsonPath('meta.total', 0);
    } finally {
        Event::forget('eloquent.retrieved: '.Booking::class);
    }
});
