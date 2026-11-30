import { router, useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, onUnmounted, ref, toValue, watch, type MaybeRefOrGetter } from 'vue';

import { SurveyQuestionType } from '@/Types/enums';

import { missingByQuestion } from './missingTranslations';
import {
  emptyLocalizedText,
  errorsForQuestion,
  extractQuestionErrorIndices,
  generateQuestionCode,
  localeFromQuestionErrors,
  normalizeAnswerCodesForType,
} from './questionCodes';
import type {
  EditorQuestion,
  QuestionDraft,
  QuestionTypeOption,
  SurveyLocale,
  SurveyQuestion,
  TemplateEdit,
} from './types';

export interface SerializedSurveyQuestion {
  survey_question_template_id: string | null;
  title: string;
  type: SurveyQuestionType;
  group_name: { lt: string; en: string };
  question: { lt: string; en: string };
  help: { lt: string; en: string };
  is_required: boolean;
  options: { code: string; label: { lt: string; en: string } }[] | null;
}

interface StoredQuestionDraft {
  baseSnapshot: string;
  questions: SerializedSurveyQuestion[];
}

export interface UseSurveyQuestionsOptions {
  surveyId: MaybeRefOrGetter<string>;
  initialQuestions: MaybeRefOrGetter<SurveyQuestion[]>;
  questionTypes: MaybeRefOrGetter<QuestionTypeOption[]>;
  editable: MaybeRefOrGetter<boolean>;
  onValidationError?: () => void;
}

export function surveyQuestionDraftKey(surveyId: string): string {
  return `survey-questions-draft:${surveyId}`;
}

function readStoredDraft(surveyId: string): StoredQuestionDraft | null {
  try {
    const raw = window.sessionStorage.getItem(surveyQuestionDraftKey(surveyId));
    if (!raw) {
      return null;
    }

    const parsed = JSON.parse(raw) as Partial<StoredQuestionDraft> | null;
    if (!parsed || typeof parsed.baseSnapshot !== 'string' || !Array.isArray(parsed.questions)) {
      return null;
    }

    return {
      baseSnapshot: parsed.baseSnapshot,
      questions: parsed.questions as SerializedSurveyQuestion[],
    };
  }
  catch {
    return null;
  }
}

function writeStoredDraft(surveyId: string, draft: StoredQuestionDraft): void {
  try {
    window.sessionStorage.setItem(surveyQuestionDraftKey(surveyId), JSON.stringify(draft));
  }
  catch {
    // Storage may be unavailable or full; editing continues in memory.
  }
}

function clearStoredDraft(surveyId: string): void {
  try {
    window.sessionStorage.removeItem(surveyQuestionDraftKey(surveyId));
  }
  catch {
    // Storage may be unavailable in restricted contexts.
  }
}

let localKeyCounter = 0;
const nextLocalKey = () => `sq-${localKeyCounter += 1}`;

export function useSurveyQuestions(options: UseSurveyQuestionsOptions) {
  const typeMap = computed(() =>
    Object.fromEntries(toValue(options.questionTypes).map(type => [type.value, type])),
  );

  const typeHasOptions = (type: string): boolean => typeMap.value[type]?.hasOptions ?? false;
  const typeLabel = (type: string): string => typeMap.value[type]?.label ?? type;

  function toEditorQuestion(source: Omit<SurveyQuestion, 'id' | 'order'>): EditorQuestion {
    const types = toValue(options.questionTypes);

    return {
      localKey: nextLocalKey(),
      survey_question_template_id: source.survey_question_template_id ?? null,
      title: source.title ?? '',
      type: source.type ?? types[0]?.value ?? SurveyQuestionType.ShortText,
      group_name: emptyLocalizedText(source.group_name),
      question: emptyLocalizedText(source.question),
      help: emptyLocalizedText(source.help),
      is_required: Boolean(source.is_required),
      options: (source.options ?? []).map(option => ({
        code: option.code ?? '',
        label: emptyLocalizedText(option.label),
      })),
    };
  }

  function serializePayload(list: readonly EditorQuestion[]): SerializedSurveyQuestion[] {
    return list.map(question => ({
      survey_question_template_id: question.survey_question_template_id,
      title: question.title,
      type: question.type,
      group_name: { lt: question.group_name.lt, en: question.group_name.en },
      question: { lt: question.question.lt, en: question.question.en },
      help: { lt: question.help.lt, en: question.help.en },
      is_required: question.is_required,
      options: typeHasOptions(question.type)
        ? question.options.map(option => ({
            code: option.code,
            label: { lt: option.label.lt, en: option.label.en },
          }))
        : null,
    }));
  }

  const initialEditorQuestions = toValue(options.initialQuestions).map(toEditorQuestion);
  const initialSavedSnapshot = JSON.stringify(serializePayload(initialEditorQuestions));

  const restoredFromDraft = ref(false);
  let startingQuestions = initialEditorQuestions;

  if (toValue(options.editable)) {
    const surveyId = toValue(options.surveyId);
    const stored = readStoredDraft(surveyId);

    if (stored) {
      if (stored.baseSnapshot === initialSavedSnapshot) {
        const restored = stored.questions.map(toEditorQuestion);
        if (JSON.stringify(serializePayload(restored)) !== initialSavedSnapshot) {
          startingQuestions = restored;
          restoredFromDraft.value = true;
        }
        else {
          clearStoredDraft(surveyId);
        }
      }
      else {
        clearStoredDraft(surveyId);
      }
    }
  }

  const activeLocale = ref<SurveyLocale>('lt');
  const questions = ref<EditorQuestion[]>(startingQuestions);
  const expandedKey = ref<string | null>(null);
  const reordering = ref(false);

  const savedSnapshot = ref(initialSavedSnapshot);
  const currentSnapshot = computed(() => JSON.stringify(serializePayload(questions.value)));
  const isDirty = computed(() => toValue(options.editable) && currentSnapshot.value !== savedSnapshot.value);

  watch(
    [currentSnapshot, isDirty],
    ([, dirty]) => {
      const surveyId = toValue(options.surveyId);
      if (dirty) {
        writeStoredDraft(surveyId, {
          baseSnapshot: savedSnapshot.value,
          questions: serializePayload(questions.value),
        });
      }
      else {
        restoredFromDraft.value = false;
        clearStoredDraft(surveyId);
      }
    },
  );

  watch(
    () => toValue(options.initialQuestions),
    (incoming) => {
      const next = incoming.map(toEditorQuestion);
      const incomingSnapshot = JSON.stringify(serializePayload(next));
      if (!isDirty.value || incomingSnapshot === currentSnapshot.value) {
        questions.value = next;
        savedSnapshot.value = incomingSnapshot;
        restoredFromDraft.value = false;
        clearStoredDraft(toValue(options.surveyId));
      }
    },
  );

  const form = useForm<{ questions: SerializedSurveyQuestion[] }>({
    questions: [],
  });

  const formErrors = computed(() => form.errors as Record<string, string>);

  watch(
    formErrors,
    (errors) => {
      if (Object.keys(errors).length > 0) {
        focusFirstError(errors);
      }
    },
    { deep: true },
  );

  function questionHasErrors(index: number): boolean {
    return Object.keys(errorsForQuestion(formErrors.value, index)).length > 0;
  }

  function hasQuestionText(question: EditorQuestion): boolean {
    return Boolean(question.question[activeLocale.value].trim() || question.question.lt.trim());
  }

  function displayQuestionText(question: EditorQuestion): string {
    return question.question[activeLocale.value].trim()
      || question.question.lt.trim()
      || $t('surveys.editor.untitled_question');
  }

  function displayHelpText(question: EditorQuestion): string {
    return question.help[activeLocale.value].trim() || question.help.lt.trim();
  }

  function toggleExpand(key: string): void {
    expandedKey.value = expandedKey.value === key ? null : key;
  }

  function enterReorderMode(): void {
    expandedKey.value = null;
    reordering.value = true;
  }

  function addQuestion(): void {
    reordering.value = false;
    const types = toValue(options.questionTypes);
    const code = generateQuestionCode(questions.value.map(q => q.title));
    const created: EditorQuestion = {
      localKey: nextLocalKey(),
      survey_question_template_id: null,
      title: code,
      type: types[0]?.value ?? SurveyQuestionType.ShortText,
      group_name: { lt: 'Klausimai', en: 'Questions' },
      question: emptyLocalizedText(),
      help: emptyLocalizedText(),
      is_required: false,
      options: [],
    };
    questions.value.push(created);
    expandedKey.value = created.localKey;
  }

  function addFromTemplate(template: TemplateEdit): void {
    reordering.value = false;
    const code = generateQuestionCode(questions.value.map(q => q.title), template.title);
    const copiedOptions = template.options
      ? normalizeAnswerCodesForType(template.options, template.type)
      : [];
    const created: EditorQuestion = {
      localKey: nextLocalKey(),
      survey_question_template_id: template.id,
      title: code,
      type: template.type,
      group_name: emptyLocalizedText(template.group_name),
      question: emptyLocalizedText(template.question),
      help: emptyLocalizedText(template.help),
      is_required: Boolean(template.is_required),
      options: copiedOptions,
    };
    questions.value.push(created);
    expandedKey.value = created.localKey;
  }

  function updateQuestion(index: number, next: QuestionDraft): void {
    const current = questions.value[index];
    if (!current) {
      return;
    }
    questions.value[index] = { ...current, ...next };
  }

  function removeQuestion(index: number): void {
    const removed = questions.value[index];
    questions.value.splice(index, 1);
    if (removed && expandedKey.value === removed.localKey) {
      expandedKey.value = null;
    }
    if (questions.value.length <= 1) {
      reordering.value = false;
    }
  }

  function moveQuestion(index: number, delta: -1 | 1): void {
    const target = index + delta;
    if (target < 0 || target >= questions.value.length) {
      return;
    }
    const [moved] = questions.value.splice(index, 1);
    if (moved) {
      questions.value.splice(target, 0, moved);
    }
  }

  function discardChanges(): void {
    questions.value = toValue(options.initialQuestions).map(toEditorQuestion);
    savedSnapshot.value = JSON.stringify(serializePayload(questions.value));
    restoredFromDraft.value = false;
    clearStoredDraft(toValue(options.surveyId));
    expandedKey.value = null;
    reordering.value = false;
    form.clearErrors();
  }

  function focusFirstError(errors: Record<string, string>): void {
    const indices = extractQuestionErrorIndices(errors);
    if (indices.length === 0) {
      return;
    }

    const firstIndex = indices[0]!;
    const target = questions.value[firstIndex];
    if (!target) {
      return;
    }

    reordering.value = false;
    expandedKey.value = target.localKey;

    const errorLocale = localeFromQuestionErrors(errorsForQuestion(errors, firstIndex));
    if (errorLocale && errorLocale !== activeLocale.value) {
      activeLocale.value = errorLocale;
    }

    options.onValidationError?.();
  }

  function saveQuestions(onSaved?: () => void): void {
    const payload = serializePayload(questions.value);
    form.questions = payload;

    form.put(route('surveys.syncQuestions', toValue(options.surveyId)), {
      preserveScroll: true,
      onSuccess: () => {
        savedSnapshot.value = JSON.stringify(payload);
        restoredFromDraft.value = false;
        clearStoredDraft(toValue(options.surveyId));
        onSaved?.();
      },
      onError: (errors) => {
        focusFirstError(errors as Record<string, string>);
      },
    });
  }

  const leaveDialogOpen = ref(false);
  const pendingVisitUrl = ref<string | null>(null);
  let allowNextVisit = false;

  function handleBeforeUnload(event: BeforeUnloadEvent): void {
    if (!isDirty.value) {
      return;
    }
    event.preventDefault();
    event.returnValue = '';
  }

  function isSamePageNavigation(url: unknown): boolean {
    if (!url) {
      return false;
    }
    try {
      const target = url instanceof URL ? url : new URL(String(url), window.location.origin);
      return target.pathname === window.location.pathname;
    }
    catch {
      return false;
    }
  }

  const stopRouterGuard = router.on('before', (event) => {
    const { visit } = event.detail;
    const method = (visit.method ?? 'get').toLowerCase();
    if (allowNextVisit || !isDirty.value || method !== 'get' || visit.prefetch || isSamePageNavigation(visit.url)) {
      return;
    }

    event.preventDefault();
    pendingVisitUrl.value = visit.url?.href ?? null;
    leaveDialogOpen.value = true;
  });

  function confirmLeave(): void {
    const destination = pendingVisitUrl.value;
    pendingVisitUrl.value = null;
    leaveDialogOpen.value = false;
    if (!destination) {
      return;
    }

    const resetBypass = () => {
      allowNextVisit = false;
    };

    allowNextVisit = true;
    try {
      router.visit(destination, {
        onSuccess: () => {
          clearStoredDraft(toValue(options.surveyId));
        },
        onFinish: resetBypass,
        onCancel: resetBypass,
        onError: resetBypass,
      });
    }
    catch (error) {
      allowNextVisit = false;
      throw error;
    }
  }

  onMounted(() => {
    window.addEventListener('beforeunload', handleBeforeUnload);
  });

  onUnmounted(() => {
    stopRouterGuard();
    window.removeEventListener('beforeunload', handleBeforeUnload);
  });

  const missingPerQuestion = computed(() => ({
    lt: missingByQuestion(questions.value, 'lt', typeHasOptions),
    en: missingByQuestion(questions.value, 'en', typeHasOptions),
  }));

  const missingLocaleCounts = computed(() => ({
    lt: missingPerQuestion.value.lt.reduce((sum, count) => sum + count, 0),
    en: missingPerQuestion.value.en.reduce((sum, count) => sum + count, 0),
  }));

  return {
    activeLocale,
    missingPerQuestion,
    missingLocaleCounts,
    questions,
    expandedKey,
    reordering,
    isDirty,
    restoredFromDraft,
    form,
    formErrors,
    leaveDialogOpen,
    typeHasOptions,
    typeLabel,
    questionHasErrors,
    hasQuestionText,
    displayQuestionText,
    displayHelpText,
    toggleExpand,
    enterReorderMode,
    addQuestion,
    addFromTemplate,
    updateQuestion,
    removeQuestion,
    moveQuestion,
    discardChanges,
    saveQuestions,
    confirmLeave,
  };
}

export type SurveyQuestionsState = ReturnType<typeof useSurveyQuestions>;
