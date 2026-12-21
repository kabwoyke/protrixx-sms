/**
 * Keeps the mark grid's local copy (learner names, admission numbers and marks) to the person who
 * made it. Loaded on every page, so it does without the database library.
 */
export const DATABASE = 'protrixx-marks';
const OWNER = 'protrixx.marks.owner';
const PENDING = 'protrixx.marks.pending';

type Storage = Pick<globalThis.Storage, 'getItem' | 'setItem' | 'removeItem'>;
type Factory = Pick<IDBFactory, 'deleteDatabase'>;

export function remember(storage: Storage, userId: string, pending: number): void {
    storage.setItem(OWNER, userId);
    storage.setItem(PENDING, String(pending));
}

export function pendingCount(storage: Storage): number {
    return Number(storage.getItem(PENDING) ?? 0) || 0;
}

export function wipe(storage: Storage, factory: Factory): void {
    factory.deleteDatabase(DATABASE);
    storage.removeItem(OWNER);
    storage.removeItem(PENDING);
}

/**
 * On each page load. Another person signed in: wipe. Signed out: wipe, unless marks are still
 * waiting to be sent, which the same person can send after signing in again.
 */
export function guard(storage: Storage, factory: Factory, userId: string): void {
    const owner = storage.getItem(OWNER);
    if (owner === null) {
        return;
    }

    if (userId === '' ? pendingCount(storage) === 0 : owner !== userId) {
        wipe(storage, factory);
    }
}

/** Signing out clears the copy. Returns false when the person chose to stay and send first. */
export function signOut(storage: Storage, factory: Factory, confirm: (count: number) => boolean): boolean {
    const pending = pendingCount(storage);
    if (pending > 0 && !confirm(pending)) {
        return false;
    }

    wipe(storage, factory);

    return true;
}
