export type BookingDraft = {
    room_id: number | null;
    date: string;
    start_time: string;
    end_time: string;
    title: string;
    participants: number | null;
    request: string;
};

const draftBanners = new Map<number, File>();

function storageKey(userId: number): string {
    return `booking-draft:${userId}`;
}

function isBookingDraft(value: unknown): value is BookingDraft {
    if (typeof value !== 'object' || value === null || Array.isArray(value)) {
        return false;
    }

    const draft = value as Record<string, unknown>;

    return (
        (draft.room_id === null ||
            (typeof draft.room_id === 'number' &&
                Number.isInteger(draft.room_id))) &&
        typeof draft.date === 'string' &&
        typeof draft.start_time === 'string' &&
        typeof draft.end_time === 'string' &&
        typeof draft.title === 'string' &&
        (draft.participants === null ||
            (typeof draft.participants === 'number' &&
                Number.isFinite(draft.participants))) &&
        typeof draft.request === 'string'
    );
}

export function loadBookingDraft(userId: number): BookingDraft | null {
    const key = storageKey(userId);
    const serializedDraft = sessionStorage.getItem(key);

    if (serializedDraft === null) {
        return null;
    }

    let draft: unknown;

    try {
        draft = JSON.parse(serializedDraft);
    } catch (error) {
        if (!(error instanceof SyntaxError)) {
            throw error;
        }

        console.warn('Discarding an invalid saved booking draft.', error);
        sessionStorage.removeItem(key);

        return null;
    }

    if (!isBookingDraft(draft)) {
        console.warn('Discarding an invalid saved booking draft.');
        sessionStorage.removeItem(key);

        return null;
    }

    return draft;
}

export function saveBookingDraft(userId: number, draft: BookingDraft): void {
    sessionStorage.setItem(storageKey(userId), JSON.stringify(draft));
}

export function getBookingDraftBanner(userId: number): File | null {
    return draftBanners.get(userId) ?? null;
}

export function setBookingDraftBanner(
    userId: number,
    banner: File | null,
): void {
    if (banner) {
        draftBanners.set(userId, banner);

        return;
    }

    draftBanners.delete(userId);
}

export function clearBookingDraft(userId: number): void {
    sessionStorage.removeItem(storageKey(userId));
    draftBanners.delete(userId);
}
