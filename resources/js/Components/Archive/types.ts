/** Never moved to the trash once they have history. */
export const HISTORY_KEEPING_ENTITIES = [
  'institutions',
  'duties',
  'studyPrograms',
  'resources',
] as const;
export type HistoryKeepingEntity = (typeof HISTORY_KEEPING_ENTITIES)[number];

export const ARCHIVABLE_ENTITIES = [
  ...HISTORY_KEEPING_ENTITIES,
  'dutyTypes',
  'institutionTypes',
] as const;
export type ArchivableEntity = (typeof ARCHIVABLE_ENTITIES)[number];

export interface ArchiveSummary {
  endingCount: number;
  effectiveEndDate: string;
  hasSuccessor?: boolean;
  blockers: (
    | { kind: 'term'; duty: string; startDate: string }
    | { kind: 'meeting'; id: string; title: string; startDate: string }
  )[];
}
