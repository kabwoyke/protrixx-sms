import 'fake-indexeddb/auto';
import { beforeEach, describe, expect, it } from 'vitest';
import { guard, pendingCount, remember, signOut } from '../../resources/js/marks-privacy';
import { display, parseInput, pasteColumn, preview } from '../../resources/js/marks/entry';
import { MarkSession, NotAvailable, type Http, type Response } from '../../resources/js/marks/session';
import { MarkStore, type Entry, type Grid } from '../../resources/js/marks/store';

// Synthetic bands: test data only.
const scheme = {
    scale: { type: 'marks', min: '0', max: '100' },
    rounding: { mode: 'half_up', decimals: 0 },
    bands: [
        { code: 'LOW', label: 'Low', min: '0', max: '49', points: '1' },
        { code: 'HIGH', label: 'High', min: '50', max: '100', points: '2' },
    ],
};
const rules = { out_of: 30, scheme };
const learners = Array.from({ length: 50 }, (_, i) => ({ id: `l${i}`, admission_no: `T${i}`, name: `Test Learner ${i}` }));

/** A server that applies changes the way the real one does, and can be switched off. */
function server() {
    const state = {
        online: true,
        status: 'draft',
        entries: new Map<string, Entry>(),
        keys: new Set<string>(),
        posts: 0,
        failNext: null as number | null,
        dropReply: false,
    };

    const http: Http = async (method, _url, body): Promise<Response> => {
        if (!state.online) {
            throw new TypeError('offline');
        }
        if (state.failNext !== null) {
            const status = state.failNext;
            state.failNext = null;

            return { status, body: null };
        }
        if (method === 'GET') {
            const data: Grid = {
                assessment: { id: 'a1', title: 'Test', type: 'end_term', out_of: 30, status: state.status },
                scheme,
                learners,
                without_choice: 0,
                entries: [...state.entries.values()],
            };

            return { status: 200, body: { data: structuredClone(data), csrf: 'token' } };
        }

        state.posts++;
        const changes = (body as { changes: (Entry & { key: string; base_revision: number })[] }).changes;
        const results = changes.map((change) => {
            const row = state.entries.get(change.learner_id);
            const done = { key: change.key, learner_id: change.learner_id, code: null as string | null };
            if (state.keys.has(change.key)) {
                return { ...done, status: 'applied', entry: row ?? null };
            }
            if (state.status !== 'draft') {
                return { ...done, status: 'rejected', code: 'closed', entry: row ?? null };
            }
            const unseen = row !== undefined && change.base_revision < row.revision;
            const entry: Entry = {
                learner_id: change.learner_id,
                score: change.score,
                level: null,
                absent: change.absent,
                percent: null,
                points: null,
                revision: (row?.revision ?? 0) + 1,
                conflict: unseen ? { score: row.score, level: null, absent: row.absent } : null,
            };
            state.entries.set(change.learner_id, entry);
            state.keys.add(change.key);

            return { ...done, status: unseen ? 'conflict' : 'applied', entry: structuredClone(entry) };
        });

        if (state.dropReply) {
            state.dropReply = false;
            throw new TypeError('connection lost after the server applied it');
        }

        return { status: 200, body: { data: { results, status: state.status } } };
    };

    return { state, http };
}

let count = 0;
let database = 0;
const mark = (score: string) => ({ score, level: null, absent: false, exempt: false });

function device(http: Http, name = `marks-${++database}`, userId = 'u1') {
    const store = new MarkStore(name);

    return { store, name, session: new MarkSession(store, http, '/sync', userId, 'a1', () => `key-${++count}`) };
}

describe('reading what was typed', () => {
    it('takes marks, absences and blanks, and refuses the rest', () => {
        expect(parseInput(' 22.5 ', rules)).toEqual({ ok: true, value: mark('22.5') });
        expect(parseInput('ab', rules)).toEqual({ ok: true, value: { score: null, level: null, absent: true, exempt: false } });
        expect(parseInput('ex', rules)).toEqual({ ok: true, value: { score: null, level: null, absent: false, exempt: true } });
        expect(display({ score: null, level: null, absent: false, exempt: true })).toBe('EX');
        expect(parseInput('', rules)).toEqual({ ok: true, value: { score: null, level: null, absent: false, exempt: false } });
        expect(parseInput('31', rules)).toEqual({ ok: false, code: 'out_of_range' });
        expect(parseInput('2O', rules)).toEqual({ ok: false, code: 'invalid_score' });
        expect(parseInput('-1', rules)).toEqual({ ok: false, code: 'invalid_score' });
    });

    it('takes level codes when there is no total', () => {
        const levels = { out_of: null, scheme };
        expect(parseInput('high', levels)).toEqual({ ok: true, value: { score: null, level: 'HIGH', absent: false, exempt: false } });
        expect(parseInput('7', levels)).toEqual({ ok: false, code: 'unknown_level' });
        expect(preview({ score: null, level: 'HIGH', absent: false }, levels)).toBe('HIGH');
    });

    it('previews the level and shows a value back', () => {
        expect(preview(mark('20'), rules)).toBe('HIGH');
        expect(preview({ score: null, level: null, absent: true }, rules)).toBe('');
        expect(display({ score: null, level: null, absent: true })).toBe('AB');
    });

    it('reads a column pasted from a spreadsheet, keeping blank lines in the middle', () => {
        expect(pasteColumn('10\tx\r\n\r\n12\r\n')).toEqual(['10', '', '12']);
    });
});

describe('a mark list on a device', () => {
    let fake: ReturnType<typeof server>;

    beforeEach(() => {
        fake = server();
    });

    it('keeps a full class of 50 while offline and sends it once when the connection returns', async () => {
        const { session } = device(fake.http);
        await session.open();
        fake.state.online = false;

        for (const [i, learner] of learners.entries()) {
            await session.set(learner.id, mark(String(i % 31)));
        }
        expect(await session.flush()).toBe('waiting');
        expect(await session.pending()).toHaveLength(50);

        fake.state.online = true;
        expect(await session.flush()).toBe('saved');
        expect(fake.state.entries.size).toBe(50);
        expect(await session.pending()).toHaveLength(0);
        expect(session.entry('l49')?.score).toBe('18');
    });

    it('survives the page being closed while offline', async () => {
        const first = device(fake.http);
        await first.session.open();
        fake.state.online = false;
        await first.session.set('l0', mark('9'));
        first.store.close();

        const again = device(fake.http, first.name);
        expect(await again.session.open()).toBe('waiting');
        expect(await again.session.pending()).toHaveLength(1);
        expect(again.session.grid.learners).toHaveLength(50);
    });

    it('cannot open a list it never fetched while offline', async () => {
        fake.state.online = false;
        await expect(device(fake.http).session.open()).rejects.toBeInstanceOf(NotAvailable);
    });

    it('does not apply a change twice when the reply was lost', async () => {
        const { session } = device(fake.http);
        await session.open();
        await session.set('l0', mark('5'));

        fake.state.dropReply = true;
        expect(await session.flush()).toBe('waiting');
        expect(await session.flush()).toBe('saved');
        expect(fake.state.entries.get('l0')?.revision).toBe(1);
    });

    it('keeps one waiting change per learner and sends nothing for no change', async () => {
        const { session } = device(fake.http);
        await session.open();
        await session.set('l0', mark('5'));
        await session.set('l0', mark('6'));
        expect(await session.pending()).toHaveLength(1);
        await session.flush();
        await session.set('l0', mark('6'));
        expect(await session.pending()).toHaveLength(0);
    });

    it('flags two devices changing one mark, and lets it be settled', async () => {
        const one = device(fake.http).session;
        const two = device(fake.http).session;
        await one.open();
        await two.open();

        await one.set('l0', mark('10'));
        await one.flush();
        await two.set('l0', mark('25'));
        await two.flush();
        expect(two.entry('l0')?.conflict?.score).toBe('10');

        await two.set('l0', mark('25'), true);
        await two.flush();
        expect(two.entry('l0')?.conflict).toBeNull();
    });

    it('keeps what a submitted assessment refused, until the cell is changed again', async () => {
        const { session } = device(fake.http);
        await session.open();
        await session.set('l0', mark('12'));
        fake.state.status = 'submitted';

        expect(await session.flush()).toBe('saved');
        expect(session.refused.l0).toMatchObject({ score: '12', code: 'closed' });
        expect(session.grid.assessment.status).toBe('submitted');
        await session.set('l0', mark('13'));
        expect(session.refused.l0).toBeUndefined();
    });

    it('holds changes while signed out and renews a stale token once', async () => {
        const { session } = device(fake.http);
        await session.open();
        await session.set('l0', mark('12'));

        fake.state.failNext = 401;
        expect(await session.flush()).toBe('signed_out');
        expect(await session.pending()).toHaveLength(1);

        fake.state.failNext = 419;
        expect(await session.flush()).toBe('saved');
    });

    it('drops its copy when access is taken away', async () => {
        const first = device(fake.http);
        await first.session.open();
        fake.state.failNext = 404;

        await expect(device(fake.http, first.name).session.open()).rejects.toBeInstanceOf(NotAvailable);
        expect(await first.store.grids.count()).toBe(0);
    });
});

describe('the local copy belongs to one person', () => {
    const deleted: string[] = [];
    const factory = { deleteDatabase: (name: string) => (deleted.push(name), {} as IDBOpenDBRequest) };
    let values: Map<string, string>;
    const storage = {
        getItem: (key: string) => values.get(key) ?? null,
        setItem: (key: string, value: string) => void values.set(key, value),
        removeItem: (key: string) => void values.delete(key),
    };

    beforeEach(() => {
        values = new Map();
        deleted.length = 0;
    });

    it('is wiped when someone else signs in', () => {
        remember(storage, 'u1', 3);
        guard(storage, factory, 'u1');
        expect(deleted).toHaveLength(0);
        guard(storage, factory, 'u2');
        expect(deleted).toEqual(['protrixx-marks']);
    });

    it('is wiped on the sign-in page unless marks are still waiting', () => {
        remember(storage, 'u1', 2);
        guard(storage, factory, '');
        expect(deleted).toHaveLength(0);
        remember(storage, 'u1', 0);
        guard(storage, factory, '');
        expect(deleted).toHaveLength(1);
    });

    it('asks before signing out would lose marks', () => {
        remember(storage, 'u1', 2);
        expect(signOut(storage, factory, () => false)).toBe(false);
        expect(pendingCount(storage)).toBe(2);
        expect(signOut(storage, factory, () => true)).toBe(true);
        expect(deleted).toHaveLength(1);
    });
});
