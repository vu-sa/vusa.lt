import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';

/** A curator can look after every programme of a level instead of naming them. */
export const STUDY_LEVELS = [
  'BA',
  'INTEGRATED_STUDIES',
  'MA',
  'PROFESSIONAL_PEDAGOGY',
  'PHD',
] as const;

const KNOWN_LEVELS = new Set<string>([...STUDY_LEVELS, 'MINOR_STUDIES']);

export type StudyProgramNote = string | { lt?: string | null; en?: string | null } | null;

export const wholeLevelLabel = (degree: string): string => $t(`study_levels.all.${degree}`);

export const studyLevelLabel = (degree?: string | null): string =>
  degree && KNOWN_LEVELS.has(degree) ? $t(`study_levels.level.${degree}`) : '';

/** Public pages drop the "Visos" prefix and show the level name directly. */
export const publicWholeLevelLabel = (degree: string): string => studyLevelLabel(degree);

export const resolveStudyProgramNote = (note?: StudyProgramNote): string => {
  if (!note) return '';
  if (typeof note === 'string') return note.trim();

  return (
    (getActiveLanguage() === 'en'
      ? note.en?.trim() || note.lt?.trim()
      : note.lt?.trim() || note.en?.trim()) ?? ''
  );
};

/** What a term covers, in one line: whole levels first, then the named programmes, then any group note. */
export const studyScopeLabel = (
  term?: {
    study_degrees?: string[] | null;
    study_programs?: { name?: string }[] | null;
    study_program_note?: StudyProgramNote;
  } | null,
): string => {
  const scope = [
    ...(term?.study_degrees ?? []).map(wholeLevelLabel),
    ...(term?.study_programs ?? []).map((program) => program.name),
  ]
    .filter(Boolean)
    .join(', ');
  const note = resolveStudyProgramNote(term?.study_program_note);

  return [scope, note].filter(Boolean).join(' · ');
};
