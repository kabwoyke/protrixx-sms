import { t } from '../i18n';
import { remember } from '../marks-privacy';
import { display, parseInput, pasteColumn, preview, type Rules, type Value } from './entry';
import { MarkSession, type Http, type SyncState } from './session';
import { MarkStore } from './store';

interface Row {
    id: string;
    admissionNo: string;
    name: string;
    text: string;
    level: string;
    waiting: boolean;
    problem: string;
    conflict: string | null;
}

interface Config {
    url: string;
    userId: string;
    assessmentId: string;
}

const http: Http = async (method, url, body, csrf) => {
    const headers: Record<string, string> = { Accept: 'application/json' };
    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        headers['X-CSRF-TOKEN'] = csrf ?? '';
    }

    const response = await fetch(url, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) });

    return { status: response.status, body: await response.json().catch(() => null) };
};

/** Works on plain http too, where randomUUID is not offered. */
function newKey(): string {
    return Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join('');
}

/** Alpine data for the mark grid. Data changes go through the sync API, never through Livewire. */
export function markGrid(config: Config) {
    const store = new MarkStore();
    // Kept outside Alpine's reactive data: IndexedDB cannot store its proxies.
    const session = new MarkSession(store, http, config.url, config.userId, config.assessmentId, newKey);
    let timer: ReturnType<typeof setTimeout> | undefined;
    let interval: ReturnType<typeof setInterval> | undefined;
    const online = (): void => {
        window.dispatchEvent(new CustomEvent('marks:send'));
    };

    return {
        rows: [] as Row[],
        loading: true,
        unavailable: false,
        state: 'saved' as SyncState,
        status: 'draft',
        outOf: null as number | null,
        withoutChoice: 0,
        waitingCount: 0,

        async init(): Promise<void> {
            try {
                this.state = await session.open();
            } catch {
                this.loading = false;
                this.unavailable = true;

                return;
            }

            this.outOf = session.grid.assessment.out_of;
            await this.redraw();
            this.loading = false;

            window.addEventListener('online', online);
            window.addEventListener('marks:send', () => void this.send());
            interval = setInterval(() => {
                if (this.waitingCount > 0) {
                    void this.send();
                }
            }, 15000);
            await this.send();
        },

        destroy(): void {
            window.removeEventListener('online', online);
            clearInterval(interval);
            clearTimeout(timer);
        },

        rules(): Rules {
            return { out_of: session.grid.assessment.out_of, scheme: session.grid.scheme };
        },

        /** Save what is in one cell. An entry that cannot be read is flagged and not saved. */
        async commit(row: Row): Promise<void> {
            const parsed = parseInput(row.text, this.rules());
            if (!parsed.ok) {
                row.problem = t(`js.marks.problems.${parsed.code}`, { number: this.outOf ?? 0 });

                return;
            }

            row.problem = '';
            await session.set(row.id, parsed.value);
            row.level = preview(parsed.value, this.rules());
            await this.count();
            clearTimeout(timer);
            timer = setTimeout(() => void this.send(), 800);
        },

        async send(): Promise<void> {
            try {
                this.state = await session.flush();
                await this.redraw();
            } catch {
                this.unavailable = true;
            }
        },

        async settle(row: Row, takeOther: boolean): Promise<void> {
            const entry = session.entry(row.id);
            const value: Value | null | undefined = takeOther ? entry?.conflict : entry;
            if (value) {
                await session.set(row.id, { score: value.score, level: value.level, absent: value.absent, exempt: value.exempt === true }, true);
                await this.send();
            }
        },

        move(event: KeyboardEvent, index: number, step: number): void {
            event.preventDefault();
            document.getElementById(`mark-${index + step}`)?.focus();
        },

        /** A column pasted into a cell fills that cell and the ones below it. */
        async paste(event: ClipboardEvent, index: number): Promise<void> {
            const values = pasteColumn(event.clipboardData?.getData('text/plain') ?? '');
            if (values.length < 2) {
                return;
            }

            event.preventDefault();
            for (const [offset, text] of values.entries()) {
                const row = this.rows[index + offset];
                if (row) {
                    row.text = text;
                    await this.commit(row);
                }
            }
        },

        async count(): Promise<void> {
            this.waitingCount = (await session.pending()).length;
            remember(localStorage, config.userId, await store.queue.count());
        },

        /** Bring the rows up to date without disturbing the cell being typed in. */
        async redraw(): Promise<void> {
            const pending = new Map((await session.pending()).map((change) => [change.learnerId, change]));
            const focused = document.activeElement?.getAttribute('data-learner');
            const known = new Map(this.rows.map((row) => [row.id, row]));
            this.status = session.grid.assessment.status;
            this.withoutChoice = session.grid.without_choice;

            this.rows = session.grid.learners.map((learner) => {
                const entry = session.entry(learner.id);
                const waiting = pending.get(learner.id);
                const refused = session.refused[learner.id];
                const value = waiting ?? entry;
                const old = known.get(learner.id);
                const keep = old !== undefined && (focused === learner.id || (old.problem !== '' && waiting === undefined && !refused));

                return {
                    id: learner.id,
                    admissionNo: learner.admission_no,
                    name: learner.name,
                    text: keep ? old.text : value ? display(value) : '',
                    level: waiting ? preview(waiting, this.rules()) : (entry?.level ?? ''),
                    waiting: waiting !== undefined,
                    problem: refused
                        ? t('js.marks.refused', { value: display(refused), why: t(`js.marks.problems.${refused.code}`, { number: this.outOf ?? 0 }) })
                        : keep
                          ? old.problem
                          : '',
                    conflict: !waiting && entry?.conflict ? display(entry.conflict) || '–' : null,
                };
            });

            await this.count();
        },

        stateText(): string {
            if (this.state === 'saved' && this.waitingCount === 0) {
                return t('js.sync.synced');
            }
            if (this.state === 'signed_out') {
                return t('js.marks.signed_out', { number: this.waitingCount });
            }
            if (this.state === 'refused') {
                return t('js.marks.no_access');
            }

            return t('js.marks.waiting', { number: this.waitingCount });
        },
    };
}
