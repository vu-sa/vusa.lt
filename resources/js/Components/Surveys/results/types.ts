import type { SurveyQuestionType } from '@/Types/enums';

export interface ResultChoice {
  code: string;
  label: string;
  count: number;
}

export interface ResultRow {
  code: string;
  label: string;
  answered: number;
  choices: ResultChoice[];
  average: number | null;
  median: number | null;
}

export interface ResultQuestion {
  id: string;
  code: string;
  type: SurveyQuestionType;
  text: string;
  shown: number;
  answered: number;
  choices: ResultChoice[];
  average: number | null;
  median: number | null;
  min: number | null;
  max: number | null;
  rows: ResultRow[];
  texts: string[];
  text_total: number;
}

export interface ResultSection {
  id: string;
  title: string;
  questions: ResultQuestion[];
}

interface UnavailableResults {
  is_available: false;
  minimum: number;
}

export interface AvailableResults {
  is_available: true;
  completed: number;
  fetched_at: string;
  sections: ResultSection[];
}

export type SurveyResultsData = AvailableResults | UnavailableResults;

export interface ResponseQuestion {
  id: string;
  code: string;
  text: string;
  shown: boolean;
  answers: { label: string | null; value: string }[];
}

export interface SurveyResponseData {
  is_available: true;
  position: number;
  total: number;
  submitted_at: string | null;
  sections: { id: string; title: string; questions: ResponseQuestion[] }[];
}

export type SurveyResponseResult = SurveyResponseData | UnavailableResults;
