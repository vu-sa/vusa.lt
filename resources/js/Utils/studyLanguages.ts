import { trans as $t } from 'laravel-vue-i18n';

export type StudyLanguage = 'lt' | 'en';

/** One select value per combination, so a mixed programme is a choice of its own: '' | 'lt' | 'en' | 'lt,en'. */
export const languagesToChoice = (languages?: readonly string[] | null): string => (['lt', 'en'] as const)
  .filter(language => languages?.includes(language))
  .join(',');

export const choiceToLanguages = (choice: string): StudyLanguage[] | null =>
  (choice === '' ? null : choice.split(',') as StudyLanguage[]);

export const studyLanguagesLabel = (languages?: readonly string[] | null): string => {
  switch (languagesToChoice(languages)) {
    case 'lt': return $t('Lietuvių');
    case 'en': return $t('Anglų');
    case 'lt,en': return $t('Lietuvių ir anglų');
    default: return $t('Nenurodyta');
  }
};

export const studyLanguageOptions = (unsetLabel: string) => [
  { value: '', label: unsetLabel },
  ...(['lt', 'en', 'lt,en'] as const).map(choice => ({ value: choice, label: studyLanguagesLabel(choiceToLanguages(choice)) })),
];
