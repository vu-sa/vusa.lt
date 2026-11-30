import type { EditorQuestion, SurveyLocale } from './types';

type QuestionTexts = Pick<EditorQuestion, 'question' | 'help' | 'group_name' | 'options'>;

const isEmpty = (value: string | undefined): boolean => !value?.trim();

/** The question's own empty texts. Help counts only once the other language has it. */
export function missingTexts(question: QuestionTexts, locale: SurveyLocale, hasOptions: boolean): number {
  const other: SurveyLocale = locale === 'lt' ? 'en' : 'lt';

  return Number(isEmpty(question.question[locale]))
    + Number(isEmpty(question.help[locale]) && !isEmpty(question.help[other]))
    + (hasOptions ? question.options.filter(option => isEmpty(option.label[locale])).length : 0);
}

/**
 * Missing texts per question. Neighbours with the same Lithuanian group name share one heading,
 * which any of them can translate, so it counts once, on the first.
 */
export function missingByQuestion(
  questions: EditorQuestion[],
  locale: SurveyLocale,
  hasOptions: (type: string) => boolean,
): number[] {
  const counts = questions.map(question => missingTexts(question, locale, hasOptions(question.type)));

  for (let start = 0; start < questions.length;) {
    const name = questions[start]!.group_name.lt;
    let end = start + 1;
    while (end < questions.length && questions[end]!.group_name.lt === name) {
      end += 1;
    }
    if (questions.slice(start, end).every(question => isEmpty(question.group_name[locale]))) {
      counts[start]! += 1;
    }
    start = end;
  }

  return counts;
}
