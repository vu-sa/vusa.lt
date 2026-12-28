import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';

import type { StudyDetails } from '@/Composables/useDutyUserWizard';
import { inheritedLanguages, languagesToChoice, studyLanguagesLabel } from '@/Utils/studyLanguages';
import { studyScopeLabel } from '@/Utils/studyLevels';

import type { WizardProgram } from './wizardContext';

/** What a term covers, as short parts for one line. Plain Lithuanian is the norm, so it goes unsaid. */
export const studyDetailsSummary = (
  details: StudyDetails,
  known: readonly WizardProgram[],
): string[] => {
  const chosen = details.studyProgramIds
    .map((id) => known.find((program) => program.id === id))
    .filter((program) => program !== undefined);
  const languages = details.languages ?? inheritedLanguages(chosen);
  const { lt, en } = details.note;

  return [
    studyScopeLabel({ study_degrees: details.studyDegrees, study_programs: chosen }),
    getActiveLanguage() === 'en' ? en || lt : lt || en,
    languagesToChoice(languages) === 'lt'
      ? ''
      : `${$t('Kuravimo kalba')}: ${studyLanguagesLabel(languages).toLowerCase()}`,
  ].filter(Boolean);
};
