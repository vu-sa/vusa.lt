import type {
  ComparisonCounts,
  ComparisonQuestion,
  ComparisonSection,
  SurveyComparisonData,
} from './types';

type Translate = (key: string, params?: Record<string, string>) => string;
type TranslateChoice = (key: string, count: number, params?: Record<string, string>) => string;

const ORDER = ['changed', 'removed', 'added', 'moved'] as const;

const KIND_LABEL_KEYS: Record<'questions' | 'sections', string> = {
  questions: 'surveys.tabs.questions',
  sections: 'surveys.template.picker_sections',
};

function countLine(
  kind: 'questions' | 'sections',
  counts: ComparisonCounts,
  t: Translate,
  choice: TranslateChoice,
): string | null {
  const parts = ORDER.filter((key) => counts[key] > 0).map((key) =>
    choice(`surveys.comparison.${kind}_${key}`, counts[key], { count: String(counts[key]) }),
  );

  return parts.length > 0 ? `${t(KIND_LABEL_KEYS[kind])}: ${parts.join(' · ')}` : null;
}

/** One line per kind of change; empty when the survey matches its templates. */
export function comparisonLines(
  comparison: SurveyComparisonData,
  t: Translate,
  choice: TranslateChoice,
): string[] {
  const { counts } = comparison;

  return [
    countLine('questions', counts.questions, t, choice),
    countLine('sections', counts.sections, t, choice),
    counts.settings > 0
      ? choice('surveys.comparison.settings_changed', counts.settings, {
          count: String(counts.settings),
        })
      : null,
  ].filter((line): line is string => line !== null);
}

export function isRowChanged(row: ComparisonQuestion | ComparisonSection): boolean {
  return (
    row.is_moved || row.changes.length > 0 || row.status === 'added' || row.status === 'removed'
  );
}

export function isSectionChanged(section: ComparisonSection): boolean {
  return isRowChanged(section) || section.questions.some(isRowChanged);
}
