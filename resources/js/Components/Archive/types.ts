export type ArchivableEntity = 'institutions' | 'duties' | 'studyPrograms' | 'resources' | 'dutyTypes' | 'institutionTypes';

export interface ArchiveSummary {
  endingCount: number;
  effectiveEndDate: string;
  blockers: (
    | { kind: 'term'; duty: string; startDate: string }
    | { kind: 'meeting'; id: string; title: string; startDate: string }
  )[];
}
