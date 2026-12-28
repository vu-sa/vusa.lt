import { trans as $t } from 'laravel-vue-i18n';

/** A curator can look after every programme of a level instead of naming them. */
export const STUDY_LEVELS = [
  'BA',
  'INTEGRATED_STUDIES',
  'MA',
  'PROFESSIONAL_PEDAGOGY',
  'PHD',
] as const;

export const wholeLevelLabel = (degree: string): string => $t(`study_levels.all.${degree}`);

export const studyLevelLabel = (degree?: string | null): string => {
  switch (degree) {
    case 'BA':
      return $t('Bakalauro studijos');
    case 'MA':
      return $t('Magistrantūros studijos');
    case 'INTEGRATED_STUDIES':
      return $t('Vientisosios studijos');
    case 'PROFESSIONAL_PEDAGOGY':
      return $t('Profesinės pedagogikos studijos');
    case 'PHD':
      return $t('Doktorantūros studijos');
    default:
      return '';
  }
};

/** What a term covers, in one line: whole levels first, then the named programmes. */
export const studyScopeLabel = (
  term?: { study_degrees?: string[] | null; study_programs?: { name?: string }[] | null } | null,
): string =>
  [
    ...(term?.study_degrees ?? []).map(wholeLevelLabel),
    ...(term?.study_programs ?? []).map((program) => program.name),
  ]
    .filter(Boolean)
    .join(', ');
