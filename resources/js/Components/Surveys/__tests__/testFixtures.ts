import { SurveyQuestionType } from '@/Types/enums';

import type {
  QuestionTypeOption,
  SurveyQuestion,
  SurveyScaleOptions,
  SurveySection,
  TemplateEdit,
} from '../types';

export const ALL_QUESTION_TYPES: QuestionTypeOption[] = [
  {
    value: SurveyQuestionType.ShortText,
    label: 'Trumpas tekstas',
    hasOptions: false,
    hasRows: false,
    hasScale: false,
    allowsOther: false,
    canDecide: false,
    isNumber: false,
    operators: ['answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.LongText,
    label: 'Ilgas tekstas',
    hasOptions: false,
    hasRows: false,
    hasScale: false,
    allowsOther: false,
    canDecide: false,
    isNumber: false,
    operators: ['answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.SingleChoice,
    label: 'Vienas pasirinkimas',
    hasOptions: true,
    hasRows: false,
    hasScale: false,
    allowsOther: true,
    canDecide: true,
    isNumber: false,
    operators: ['is', 'is_not', 'any_of', 'answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.Dropdown,
    label: 'Išskleidžiamas sąrašas',
    hasOptions: true,
    hasRows: false,
    hasScale: false,
    allowsOther: true,
    canDecide: true,
    isNumber: false,
    operators: ['is', 'is_not', 'any_of', 'answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.MultipleChoice,
    label: 'Keli pasirinkimai',
    hasOptions: true,
    hasRows: false,
    hasScale: false,
    allowsOther: true,
    canDecide: false,
    isNumber: false,
    operators: ['includes', 'excludes', 'answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.YesNo,
    label: 'Taip / Ne',
    hasOptions: false,
    hasRows: false,
    hasScale: false,
    allowsOther: false,
    canDecide: true,
    isNumber: false,
    operators: ['is', 'is_not', 'answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.FivePoint,
    label: 'Vertinimas 1–5',
    hasOptions: false,
    hasRows: false,
    hasScale: false,
    allowsOther: false,
    canDecide: false,
    isNumber: false,
    operators: ['is', 'is_not', 'gte', 'lte', 'answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.Likert,
    label: 'Likerto skalė',
    hasOptions: true,
    hasRows: false,
    hasScale: true,
    allowsOther: false,
    canDecide: true,
    isNumber: false,
    operators: ['is', 'is_not', 'any_of', 'gte', 'lte', 'answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.LikertMatrix,
    label: 'Likerto skalė keliems teiginiams',
    hasOptions: true,
    hasRows: true,
    hasScale: true,
    allowsOther: false,
    canDecide: false,
    isNumber: false,
    operators: ['is', 'is_not', 'any_of', 'gte', 'lte', 'answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.Number,
    label: 'Skaičius',
    hasOptions: false,
    hasRows: false,
    hasScale: false,
    allowsOther: false,
    canDecide: false,
    isNumber: true,
    operators: ['is', 'is_not', 'gte', 'lte', 'answered', 'not_answered'],
  },
  {
    value: SurveyQuestionType.Date,
    label: 'Data',
    hasOptions: false,
    hasRows: false,
    hasScale: false,
    allowsOther: false,
    canDecide: false,
    isNumber: false,
    operators: ['answered', 'not_answered'],
  },
];

export const QUESTION_TYPE_MAP: Record<string, QuestionTypeOption> = Object.fromEntries(
  ALL_QUESTION_TYPES.map(type => [type.value, type]),
);

export const TEST_SCALES: SurveyScaleOptions = {
  scales: [
    {
      value: 'agreement',
      label: 'Sutikimas',
      points: [
        { code: '1', label: { lt: 'Visiškai nesutinku', en: 'Strongly disagree' } },
        { code: '2', label: { lt: 'Nesutinku', en: 'Disagree' } },
        { code: '3', label: { lt: 'Nei sutinku, nei nesutinku', en: 'Neutral' } },
        { code: '4', label: { lt: 'Sutinku', en: 'Agree' } },
        { code: '5', label: { lt: 'Visiškai sutinku', en: 'Strongly agree' } },
      ],
    },
    {
      value: 'quality',
      label: 'Kokybė',
      points: [
        { code: '1', label: { lt: 'Labai prastai', en: 'Very poor' } },
        { code: '2', label: { lt: 'Prastai', en: 'Poor' } },
        { code: '3', label: { lt: 'Vidutiniškai', en: 'Average' } },
        { code: '4', label: { lt: 'Gerai', en: 'Good' } },
        { code: '5', label: { lt: 'Puikiai', en: 'Excellent' } },
      ],
    },
  ],
  no_opinion: {
    code: 'NA',
    label: { lt: 'Neturiu nuomonės', en: 'No opinion' },
  },
};

export function makeServerQuestion(overrides: Partial<SurveyQuestion> = {}): SurveyQuestion {
  return {
    id: 'q-1',
    survey_question_template_id: null,
    title: 'K1',
    type: SurveyQuestionType.ShortText,
    question: { lt: 'Pirmas klausimas', en: 'First question' },
    help: { lt: '', en: '' },
    options: null,
    rows: null,
    has_other: false,
    number_min: null,
    number_max: null,
    is_integer: false,
    is_required: false,
    order: 0,
    visible_if: null,
    ...overrides,
  };
}

export function makeServerSection(overrides: Partial<SurveySection> = {}): SurveySection {
  return {
    id: 'sec-1',
    title: { lt: 'Klausimai', en: 'Questions' },
    intro: { lt: '', en: '' },
    order: 0,
    next: { type: 'next', section_id: null },
    decides_by_question_id: null,
    branches: [],
    questions: [makeServerQuestion()],
    ...overrides,
  };
}

export function makeTemplate(overrides: Partial<TemplateEdit> = {}): TemplateEdit {
  return {
    id: 'tpl-1',
    tenant_id: null,
    is_active: true,
    title: 'K1',
    type: SurveyQuestionType.SingleChoice,
    category: { lt: 'Kokybė', en: 'Quality' },
    question: { lt: 'Kaip vertini kursą?', en: 'How do you rate the course?' },
    help: { lt: 'Pasirink vieną', en: 'Choose one' },
    options: [
      { code: 'LONG_OPT_A', label: { lt: 'Puikiai', en: 'Great' } },
      { code: 'LONG_OPT_B', label: { lt: 'Gerai', en: 'Good' } },
    ],
    rows: null,
    has_other: false,
    number_min: null,
    number_max: null,
    is_integer: false,
    is_required: true,
    order: 0,
    ...overrides,
  };
}
