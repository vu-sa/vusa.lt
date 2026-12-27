export type ArchivableEntity = 'institutions' | 'duties';

export interface ArchiveSummary {
  endingCount: number;
  effectiveEndDate: string;
  blockers: (
    | { kind: 'term'; duty: string; startDate: string }
    | { kind: 'meeting'; id: string; title: string; startDate: string }
  )[];
}
