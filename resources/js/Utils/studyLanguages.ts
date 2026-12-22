import { trans as $t } from 'laravel-vue-i18n';

/** `other` stands for every language besides Lithuanian and English, e.g. Polish. */
export type StudyLanguage = 'lt' | 'en' | 'other';

const LANGUAGES: readonly StudyLanguage[] = ['lt', 'en', 'other'];
const CHOICES = ['lt', 'en', 'other', 'lt,en', 'lt,other', 'en,other', 'lt,en,other'] as const;

/** One select value per combination, so a mixed programme is a choice of its own: '', 'lt', 'lt,en'… */
export const languagesToChoice = (languages?: readonly string[] | null): string => LANGUAGES
  .filter(language => languages?.includes(language))
  .join(',');

export const choiceToLanguages = (choice: string): StudyLanguage[] | null =>
  (choice === '' ? null : choice.split(',') as StudyLanguage[]);

export const studyLanguagesLabel = (languages?: readonly string[] | null): string => {
  switch (languagesToChoice(languages)) {
    case 'lt': return $t('Lietuvių');
    case 'en': return $t('Anglų');
    case 'other': return $t('Kita kalba');
    case 'lt,en': return $t('Lietuvių ir anglų');
    case 'lt,other': return $t('Lietuvių ir kita');
    case 'en,other': return $t('Anglų ir kita');
    case 'lt,en,other': return $t('Lietuvių, anglų ir kita');
    default: return $t('Nenurodyta');
  }
};

export const studyLanguageOptions = (unsetLabel: string) => [
  { value: '', label: unsetLabel },
  ...CHOICES.map(choice => ({ value: choice, label: studyLanguagesLabel(choiceToLanguages(choice)) })),
];

/** What programmes give a term that sets no language of its own; mirrors Dutiable::effectiveLanguages(). */
export const inheritedLanguages = (programs: readonly { languages?: readonly string[] | null }[]): StudyLanguage[] => {
  const spoken = LANGUAGES.filter(language => programs.some(program => program.languages?.includes(language)));

  return spoken.length > 0 ? spoken : ['lt'];
};
