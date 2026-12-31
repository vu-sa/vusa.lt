import {
  emptyLocalizedText,
  generateAnswerCode,
  generateRowCode,
  NO_OPINION_CODE,
} from './questionCodes';
import type { QuestionDraft, ScalePreset } from './types';

export function appendAnswerOption(draft: QuestionDraft): void {
  const code = generateAnswerCode(
    draft.options.map((option) => option.code),
    draft.type,
  );
  draft.options.push({ code, label: emptyLocalizedText() });
}

export function replaceDraftScale(draft: QuestionDraft, preset: ScalePreset): void {
  const naOption = draft.options.at(-1)?.code === NO_OPINION_CODE ? draft.options.at(-1)! : null;
  const next = preset.points.map((point) => ({
    code: point.code,
    label: emptyLocalizedText(point.label),
  }));
  if (naOption) {
    next.push(naOption);
  }
  draft.options = next;
}

export function renumberDraftScalePoints(draft: QuestionDraft): void {
  const hasNa = draft.options.at(-1)?.code === NO_OPINION_CODE;
  const limit = hasNa ? draft.options.length - 1 : draft.options.length;
  for (let i = 0; i < limit; i += 1) {
    draft.options[i]!.code = String(i + 1);
  }
}

export function appendDraftScalePoint(draft: QuestionDraft): void {
  const hasNa = draft.options.at(-1)?.code === NO_OPINION_CODE;
  const insertAt = hasNa ? draft.options.length - 1 : draft.options.length;
  draft.options.splice(insertAt, 0, { code: String(insertAt + 1), label: emptyLocalizedText() });
  renumberDraftScalePoints(draft);
}

export function appendDraftRow(draft: QuestionDraft): void {
  const code = generateRowCode(draft.rows.map((row) => row.code));
  draft.rows.push({ code, label: emptyLocalizedText() });
}
