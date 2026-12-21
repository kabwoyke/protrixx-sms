import { EMPTY, sameValue, type Value } from './entry';
import type { Change, Entry, Grid, MarkStore, SavedGrid } from './store';

export interface Response {
    status: number;
    body: unknown;
}

/** Throws when there is no connection. */
export type Http = (method: 'GET' | 'POST', url: string, body?: unknown, csrf?: string) => Promise<Response>;

export type SyncState = 'saved' | 'waiting' | 'signed_out' | 'refused';

interface Outcome {
    key: string;
    learner_id: string;
    status: 'applied' | 'conflict' | 'rejected';
    code: string | null;
    entry: Entry | null;
}

const BATCH = 100;

export class NotAvailable extends Error {}

/**
 * One assessment's marks on this device. Every change is written here first, then sent. At most
 * one change per learner waits at a time, and each has its own key, so sending twice is harmless.
 */
export class MarkSession {
    private saved: SavedGrid | null = null;

    private sending: Promise<SyncState> | null = null;

    constructor(
        private readonly store: MarkStore,
        private readonly http: Http,
        private readonly url: string,
        private readonly userId: string,
        private readonly assessmentId: string,
        private readonly newKey: () => string,
    ) {}

    get grid(): Grid {
        if (this.saved === null) {
            throw new NotAvailable();
        }

        return this.saved.grid;
    }

    get refused(): SavedGrid['refused'] {
        return this.saved?.refused ?? {};
    }

    /** The server's copy when it can be had, otherwise the one kept here. */
    async open(): Promise<SyncState> {
        const kept = await this.store.grids.get([this.userId, this.assessmentId]);
        this.saved = kept ?? null;

        return this.refresh();
    }

    async pending(): Promise<Change[]> {
        return this.store.changes(this.userId, this.assessmentId);
    }

    entry(learnerId: string): Entry | undefined {
        return this.grid.entries.find((each) => each.learner_id === learnerId);
    }

    /**
     * Record what the teacher wants in a cell. `settle` sends it even when it matches what the
     * server has, which is how a flagged value is confirmed.
     */
    async set(learnerId: string, value: Value, settle = false): Promise<void> {
        const id: [string, string, string] = [this.userId, this.assessmentId, learnerId];
        const waiting = await this.store.queue.get(id);
        const entry = this.entry(learnerId);

        if (this.saved !== null && this.saved.refused[learnerId] !== undefined) {
            delete this.saved.refused[learnerId];
            await this.persist();
        }

        if (!settle && waiting === undefined && sameValue(value, entry ?? EMPTY)) {
            return;
        }
        if (!settle && waiting !== undefined && sameValue(value, waiting)) {
            return;
        }

        await this.store.queue.put({
            userId: this.userId,
            assessmentId: this.assessmentId,
            learnerId,
            key: this.newKey(),
            score: value.score,
            level: value.level,
            absent: value.absent,
            exempt: value.exempt === true,
            // What the teacher had seen when they first changed this cell.
            base_revision: settle ? (entry?.revision ?? 0) : (waiting?.base_revision ?? entry?.revision ?? 0),
        });
    }

    /** Send what is waiting. Calls made while one is running share it. */
    flush(): Promise<SyncState> {
        this.sending ??= this.send().finally(() => {
            this.sending = null;
        });

        return this.sending;
    }

    private async send(): Promise<SyncState> {
        let retriedToken = false;

        for (;;) {
            const batch = (await this.pending()).slice(0, BATCH);
            if (batch.length === 0) {
                return 'saved';
            }

            let response: Response;
            try {
                response = await this.http(
                    'POST',
                    `${this.url}/results`,
                    {
                        changes: batch.map((c) => ({
                            key: c.key,
                            learner_id: c.learnerId,
                            score: c.score,
                            level: c.level,
                            absent: c.absent,
                            exempt: c.exempt === true,
                            base_revision: c.base_revision,
                        })),
                    },
                    this.saved?.csrf,
                );
            } catch {
                return 'waiting';
            }

            // The page's token goes stale when the session is renewed: fetch a new one, once.
            if (response.status === 419 && !retriedToken) {
                retriedToken = true;
                const state = await this.refresh();
                if (state === 'signed_out' || state === 'refused') {
                    return state;
                }
                continue;
            }

            if (response.status !== 200) {
                return stateFor(response.status);
            }

            const data = (response.body as { data?: { results: Outcome[]; status: string } } | null)?.data;
            if (data === undefined) {
                return 'signed_out';
            }

            for (const outcome of data.results) {
                await this.settle(outcome, batch);
            }
            this.grid.assessment.status = data.status;
            await this.persist();
        }
    }

    private async settle(outcome: Outcome, batch: Change[]): Promise<void> {
        const sent = batch.find((each) => each.key === outcome.key);
        if (sent === undefined) {
            return;
        }

        if (outcome.entry !== null) {
            this.grid.entries = [...this.grid.entries.filter((e) => e.learner_id !== outcome.learner_id), outcome.entry];
        }

        const id: [string, string, string] = [this.userId, this.assessmentId, sent.learnerId];
        const now = await this.store.queue.get(id);

        if (now !== undefined && now.key !== sent.key) {
            // Changed again while in flight: that change was made having seen the one just applied.
            if (outcome.status === 'applied' && outcome.entry !== null) {
                await this.store.queue.put({ ...now, base_revision: outcome.entry.revision });
            }

            return;
        }

        await this.store.queue.delete(id);
        if (outcome.status === 'rejected' && this.saved !== null) {
            this.saved.refused[sent.learnerId] = { score: sent.score, level: sent.level, absent: sent.absent, exempt: sent.exempt === true, code: outcome.code ?? 'closed' };
        }
    }

    private async refresh(): Promise<SyncState> {
        let response: Response;
        try {
            response = await this.http('GET', this.url);
        } catch {
            if (this.saved === null) {
                throw new NotAvailable();
            }

            return 'waiting';
        }

        const body = response.body as { data?: Grid; csrf?: string } | null;
        if (response.status !== 200 || body?.data === undefined) {
            const state = response.status === 200 ? 'signed_out' : stateFor(response.status);
            // Access taken away: the copy kept here goes too.
            if (state === 'refused') {
                await this.store.grids.delete([this.userId, this.assessmentId]);
                this.saved = null;
                throw new NotAvailable();
            }
            if (this.saved === null) {
                throw new NotAvailable();
            }

            return state;
        }

        this.saved = {
            userId: this.userId,
            assessmentId: this.assessmentId,
            grid: body.data,
            csrf: body.csrf ?? '',
            refused: this.saved?.refused ?? {},
        };
        await this.persist();

        return (await this.pending()).length === 0 ? 'saved' : 'waiting';
    }

    private async persist(): Promise<void> {
        if (this.saved !== null) {
            await this.store.grids.put(this.saved);
        }
    }
}

function stateFor(status: number): SyncState {
    if (status === 401 || status === 419) {
        return 'signed_out';
    }

    return status === 403 || status === 404 ? 'refused' : 'waiting';
}
