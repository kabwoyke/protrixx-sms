import Dexie, { type Table } from 'dexie';
import { DATABASE } from '../marks-privacy';
import type { Value } from './entry';

export interface Entry extends Value {
    learner_id: string;
    percent: string | null;
    points: string | null;
    revision: number;
    conflict: Value | null;
}

export interface Grid {
    assessment: { id: string; title: string; type: string; out_of: number | null; status: string };
    scheme: unknown;
    learners: { id: string; admission_no: string; name: string }[];
    without_choice: number;
    entries: Entry[];
}

/** A change the server refused, kept so the teacher can see what did not go through. */
export interface Refused extends Value {
    code: string;
}

export interface SavedGrid {
    userId: string;
    assessmentId: string;
    grid: Grid;
    csrf: string;
    refused: Record<string, Refused>;
}

export interface Change extends Value {
    userId: string;
    assessmentId: string;
    learnerId: string;
    key: string;
    base_revision: number;
}

export class MarkStore extends Dexie {
    grids!: Table<SavedGrid, [string, string]>;
    queue!: Table<Change, [string, string, string]>;

    constructor(name: string = DATABASE) {
        super(name);
        this.version(1).stores({ grids: '[userId+assessmentId]', queue: '[userId+assessmentId+learnerId], [userId+assessmentId]' });
    }

    changes(userId: string, assessmentId: string): Promise<Change[]> {
        return this.queue.where('[userId+assessmentId]').equals([userId, assessmentId]).toArray();
    }
}
