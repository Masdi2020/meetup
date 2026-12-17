import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    clearBookingDraft,
    getBookingDraftBanner,
    loadBookingDraft,
    saveBookingDraft,
    setBookingDraftBanner,
} from '../../resources/js/lib/bookingDraft.ts';

const storedDrafts = new Map();

Object.defineProperty(globalThis, 'sessionStorage', {
    configurable: true,
    value: {
        getItem(key) {
            return storedDrafts.get(key) ?? null;
        },
        setItem(key, value) {
            storedDrafts.set(key, value);
        },
        removeItem(key) {
            storedDrafts.delete(key);
        },
    },
});

const draft = {
    room_id: 3,
    date: '2026-12-17',
    start_time: '09:00',
    end_time: '10:00',
    title: 'Rapat',
    participants: 8,
    request: 'Siapkan proyektor',
};

test('restores a saved booking draft for the same user', () => {
    storedDrafts.clear();

    saveBookingDraft(12, draft);

    assert.deepEqual(loadBookingDraft(12), draft);
    assert.equal(loadBookingDraft(13), null);
});

test('clears saved form data and its in-memory banner after submission', () => {
    storedDrafts.clear();
    const banner = { name: 'banner.png' };

    saveBookingDraft(12, draft);
    setBookingDraftBanner(12, banner);

    clearBookingDraft(12);

    assert.equal(loadBookingDraft(12), null);
    assert.equal(getBookingDraftBanner(12), null);
});
