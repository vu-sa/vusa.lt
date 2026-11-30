import type { EditorQuestion, EditorSection, LocalizedText, SurveyLocale } from './types';

export interface QuestionTypeCapabilities {
  hasOptions: boolean;
  hasRows: boolean;
}

type QuestionTexts = Pick<EditorQuestion, 'question' | 'help' | 'options' | 'rows'>;

const isEmpty = (value: string | undefined): boolean => !value?.trim();

/** The question's own empty texts. Help counts only once the other language has it. */
export function missingQuestionTexts(
  question: QuestionTexts,
  locale: SurveyLocale,
  typeInfo: QuestionTypeCapabilities,
): number {
  const other: SurveyLocale = locale === 'lt' ? 'en' : 'lt';

  return Number(isEmpty(question.question[locale]))
    + Number(isEmpty(question.help[locale]) && !isEmpty(question.help[other]))
    + (typeInfo.hasOptions ? question.options.filter(option => isEmpty(option.label[locale])).length : 0)
    + (typeInfo.hasRows ? question.rows.filter(row => isEmpty(row.label[locale])).length : 0);
}

/** Section title always counts; intro counts only once the other language has it. */
export function missingSectionOwnTexts(
  section: Pick<EditorSection, 'title' | 'intro'>,
  locale: SurveyLocale,
): number {
  const other: SurveyLocale = locale === 'lt' ? 'en' : 'lt';

  return Number(isEmpty(section.title[locale]))
    + Number(isEmpty(section.intro[locale]) && !isEmpty(section.intro[other]));
}

export interface TreeMissingCounts {
  total: number;
  bySection: number[];
  byQuestion: number[][];
}

export function missingByTree(
  sections: readonly EditorSection[],
  locale: SurveyLocale,
  typeInfoFor: (type: string) => QuestionTypeCapabilities,
): TreeMissingCounts {
  const bySection: number[] = [];
  const byQuestion: number[][] = [];
  let total = 0;

  for (const section of sections) {
    const sectionMissing = missingSectionOwnTexts(section, locale);
    bySection.push(sectionMissing);
    total += sectionMissing;

    const questionCounts = section.questions.map((question) => {
      const count = missingQuestionTexts(question, locale, typeInfoFor(question.type));
      total += count;
      return count;
    });
    byQuestion.push(questionCounts);
  }

  return { total, bySection, byQuestion };
}

export function missingTemplateTexts(
  template: QuestionTexts & { category: LocalizedText },
  locale: SurveyLocale,
  typeInfo: QuestionTypeCapabilities,
): number {
  return missingQuestionTexts(template, locale, typeInfo)
    + Number(isEmpty(template.category[locale]));
}
