import { trans as $t } from 'laravel-vue-i18n';

/** Curators mentor in Lithuanian or English; only a programme can be taught in another language. */
export type MentoringLanguage = 'lt' | 'en';
/** `other` stands for every language besides Lithuanian and English, e.g. Polish. */
export type StudyLanguage = MentoringLanguage | 'other';

export const MENTORING_LANGUAGES: readonly MentoringLanguage[] = ['lt', 'en'];
export const STUDY_LANGUAGES: readonly StudyLanguage[] = [...MENTORING_LANGUAGES, 'other'];

/** One value per combination, for filters and the import: '', 'lt', 'lt,en'… */
export const languagesToChoice = (languages?: readonly string[] | null): string =>
  STUDY_LANGUAGES.filter((language) => languages?.includes(language)).join(',');

export const choiceToLanguages = (choice: string): StudyLanguage[] | null =>
  choice === '' ? null : (choice.split(',') as StudyLanguage[]);

export const studyLanguagesLabel = (languages?: readonly string[] | null): string => {
  switch (languagesToChoice(languages)) {
    case 'lt':
      return $t('Lietuvių');
    case 'en':
      return $t('Anglų');
    case 'other':
      return $t('Kita kalba');
    case 'lt,en':
      return $t('Lietuvių ir anglų');
    case 'lt,other':
      return $t('Lietuvių ir kita');
    case 'en,other':
      return $t('Anglų ir kita');
    case 'lt,en,other':
      return $t('Lietuvių, anglų ir kita');
    default:
      return $t('Nenurodyta');
  }
};

/** A mentoring language is worth asking about only when the programmes leave more than one open; a whole level always does. */
export const offersMentoringLanguage = (
  programs: readonly { languages?: readonly string[] | null }[],
  degrees?: readonly string[] | null,
): boolean =>
  Boolean(degrees?.length) ||
  MENTORING_LANGUAGES.every((language) =>
    programs.some((program) => program.languages?.includes(language)),
  );

/** What programmes give a term that sets no language of its own; mirrors Dutiable::effectiveLanguages(). */
export const inheritedLanguages = (
  programs: readonly { languages?: readonly string[] | null }[],
): MentoringLanguage[] => {
  const spoken = MENTORING_LANGUAGES.filter((language) =>
    programs.some((program) => program.languages?.includes(language)),
  );

  return spoken.length > 0 ? spoken : ['lt'];
};
