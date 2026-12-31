import type { SurveyQuestionType } from '@/Types/enums';

import type { LocalizedText } from '../types';

export type ComparisonStatus = 'same' | 'changed' | 'added' | 'removed' | 'own';

export interface ComparisonChange {
  part: string;
  status: 'changed' | 'added' | 'removed';
  old: LocalizedText | null;
  new: LocalizedText | null;
}

export interface ComparisonSource {
  name: LocalizedText;
  number: number;
}

export interface ComparisonQuestion {
  id: string | null;
  code: string;
  type: SurveyQuestionType;
  text: LocalizedText;
  status: ComparisonStatus;
  is_moved: boolean;
  source: ComparisonSource | null;
  changes: ComparisonChange[];
}

export interface ComparisonSection {
  id: string | null;
  title: LocalizedText;
  status: ComparisonStatus;
  is_moved: boolean;
  source: ComparisonSource | null;
  changes: ComparisonChange[];
  questions: ComparisonQuestion[];
}

export interface ComparisonCounts {
  changed: number;
  added: number;
  removed: number;
  moved: number;
}

export interface SurveyComparisonData {
  source: ComparisonSource | null;
  counts: { questions: ComparisonCounts; sections: ComparisonCounts; settings: number };
  is_anonymity_removed: boolean;
  settings: ComparisonChange[];
  sections: ComparisonSection[];
}
