import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    createBookingExportBlob,
    createBookingExportIndex,
} from '../../resources/js/lib/bookingExport.ts';

test('builds an index that maps uploaded files and external links to bookings', async () => {
    const payload = {
        columns: [
            { key: 'number', label: 'No' },
            { key: 'borrower', label: 'Peminjam' },
        ],
        rows: [{ number: 1, booking_id: 42, borrower: 'Pemohon' }],
        meta: { total: 1, exported_at: '03/09/2026 10:00' },
        attachments: [
            {
                booking_id: 42,
                id: 11,
                type: 'documentation',
                original_filename: 'photo.png',
                archive_path: '2026/ID-42/dokumentasi/11-photo.png',
                url: null,
            },
            {
                booking_id: 42,
                id: 12,
                type: 'documentation',
                original_filename: 'docs.example.test',
                archive_path: null,
                url: 'https://docs.example.test/meeting',
            },
            {
                booking_id: 42,
                id: 13,
                type: 'meeting_minutes',
                original_filename: 'minutes.pdf',
                archive_path: '2026/ID-42/notulensi/13-minutes.pdf',
                url: null,
            },
        ],
    };

    const index = createBookingExportIndex(payload);

    assert.equal(index.columns.at(-1).key, 'meeting_minutes_links');
    assert.equal(index.rows[0].id, 42);
    assert.equal(
        index.rows[0].documentation_files,
        '2026/ID-42/dokumentasi/11-photo.png',
    );
    assert.equal(
        index.rows[0].documentation_links,
        'https://docs.example.test/meeting',
    );
    assert.equal(
        index.rows[0].meeting_minutes_files,
        '2026/ID-42/notulensi/13-minutes.pdf',
    );

    const csv = await createBookingExportBlob('csv', index).then((blob) =>
        blob.text(),
    );

    assert.ok(csv.includes('https://docs.example.test/meeting'));
    assert.ok(csv.includes('2026/ID-42/notulensi/13-minutes.pdf'));
});

test('does not duplicate the ID column when it is already selected', () => {
    const index = createBookingExportIndex({
        columns: [
            { key: 'number', label: 'No' },
            { key: 'id', label: 'ID' },
        ],
        rows: [{ number: 1, id: 42, booking_id: 42 }],
        meta: { total: 1, exported_at: '03/09/2026 10:00' },
    });

    assert.equal(
        index.columns.filter((column) => column.key === 'id').length,
        1,
    );
    assert.equal(index.rows[0].documentation_files, '');
    assert.equal(index.rows[0].meeting_minutes_links, '');
});
