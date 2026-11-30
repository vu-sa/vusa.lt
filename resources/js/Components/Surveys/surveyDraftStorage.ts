import type { SerializedSurveySection } from './types';

export interface StoredSurveyDraft {
  version: 2;
  baseServerSignature: string;
  sections: SerializedSurveySection[];
}

export function surveyDraftKey(surveyId: string): string {
  return `survey-editor-draft:v2:${surveyId}`;
}

export function readStoredDraft(surveyId: string): StoredSurveyDraft | null {
  try {
    const raw = window.sessionStorage.getItem(surveyDraftKey(surveyId));
    if (!raw) {
      return null;
    }

    const parsed = JSON.parse(raw) as Partial<StoredSurveyDraft> | null;
    if (
      !parsed
      || parsed.version !== 2
      || typeof parsed.baseServerSignature !== 'string'
      || !Array.isArray(parsed.sections)
    ) {
      return null;
    }

    return {
      version: 2,
      baseServerSignature: parsed.baseServerSignature,
      sections: parsed.sections as SerializedSurveySection[],
    };
  }
  catch {
    return null;
  }
}

export function writeStoredDraft(surveyId: string, draft: StoredSurveyDraft): void {
  try {
    window.sessionStorage.setItem(surveyDraftKey(surveyId), JSON.stringify(draft));
  }
  catch {
    // Storage may be unavailable or full; editing continues in memory.
  }
}

export function clearStoredDraft(surveyId: string): void {
  try {
    window.sessionStorage.removeItem(surveyDraftKey(surveyId));
  }
  catch {
    // Storage may be unavailable in restricted contexts.
  }
}
