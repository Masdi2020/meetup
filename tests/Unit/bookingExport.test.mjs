import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    createBookingAttachmentIndex,
    createBookingExportBlob,
    createBookingExportFiles,
    createBookingInformationIndex,
} from '../../resources/js/lib/bookingExport.ts';

const payload = {
    columns: [
        { key: 'number', label: 'No' },
        { key: 'activity', label: 'Kegiatan' },
    ],
    rows: [
        {
            number: 1,
            booking_id: 42,
            activity: 'Rapat',
        },
    ],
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

test('builds separate one-row-per-booking information and attachment indexes', async () => {
    const informationIndex = createBookingInformationIndex(payload);
    const attachmentIndex = createBookingAttachmentIndex(payload, true, true);

    assert.equal(informationIndex.rows.length, 1);
    assert.equal(informationIndex.rows[0].id, 42);
    assert.ok(
        informationIndex.columns.every(
            (column) => !column.key.includes('documentation'),
        ),
    );
    assert.equal(attachmentIndex.rows.length, 1);
    assert.equal(attachmentIndex.rows[0].id, 42);
    assert.equal(
        attachmentIndex.rows[0].documentation_files,
        '2026/ID-42/dokumentasi/11-photo.png',
    );
    assert.equal(
        attachmentIndex.rows[0].documentation_links,
        'https://docs.example.test/meeting',
    );
    assert.equal(
        attachmentIndex.rows[0].meeting_minutes_files,
        '2026/ID-42/notulensi/13-minutes.pdf',
    );

    const csv = await createBookingExportBlob('csv', attachmentIndex).then(
        (blob) => blob.text(),
    );

    assert.ok(csv.includes('https://docs.example.test/meeting'));
    assert.ok(csv.includes('2026/ID-42/notulensi/13-minutes.pdf'));
});

test('omits unchecked attachment categories and does not duplicate booking IDs', () => {
    const source = {
        ...payload,
        columns: [...payload.columns, { key: 'id', label: 'ID' }],
        rows: [{ ...payload.rows[0], id: 42 }],
    };
    const attachmentIndex = createBookingAttachmentIndex(source, true, false);

    assert.equal(
        attachmentIndex.columns.filter((column) => column.key === 'id').length,
        1,
    );
    assert.equal(attachmentIndex.rows.length, 1);
    assert.equal(
        attachmentIndex.rows[0].documentation_files,
        payload.attachments[0].archive_path,
    );
    assert.ok(
        attachmentIndex.columns.every(
            (column) => !column.key.startsWith('meeting_minutes_'),
        ),
    );
    assert.equal(attachmentIndex.rows[0].meeting_minutes_links, undefined);
});

test('creates only the information file when no attachment category is selected', async () => {
    const files = await createBookingExportFiles('csv', payload, false, false);

    assert.equal(files.attachmentIndex, undefined);

    const csv = await files.information.text();

    assert.ok(csv.includes('Kegiatan'));
    assert.ok(csv.includes('Rapat'));
    assert.ok(!csv.includes('Dokumentasi'));
    assert.ok(!csv.includes('Notulensi'));
});
