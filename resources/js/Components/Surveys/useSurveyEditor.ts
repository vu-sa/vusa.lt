import { useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, toValue, watch, type MaybeRefOrGetter } from 'vue';

import { SurveyQuestionType } from '@/Types/enums';

import { missingByTree } from './missingTranslations';
import { errorsForQuestion, errorsForSection, firstErrorLocation } from './questionCodes';
import {
  planChangeType,
  planRemoveOption,
  planRemoveQuestion,
  planRemoveRow,
  planRemoveSection,
  planReplaceScale,
  planToggleOther,
  planToggleRequired,
} from './surveyConfirmActions';
import { codesByQuestion, followRenamedCodes } from './surveyCleanup';
import { clearStoredDraft, readStoredDraft, writeStoredDraft } from './surveyDraftStorage';
import { canMoveQuestion, canMoveSection, sectionDisplayTitle, treeProblems } from './surveyFlow';
import {
  adoptServerIds,
  buildSavedKeyLayout,
  createDefaultSection,
  createEmptyQuestion,
  createQuestionFromTemplate,
  fromSerializedSections,
  moveQuestionStep,
  moveSectionStep,
  positionalSnapshot,
  serializeSections,
  serverTreeSignature,
  toEditorSections,
} from './surveyTree';
import type {
  EditorSection,
  PendingConfirmAction,
  QuestionDraft,
  QuestionTypeOption,
  SerializedSurveySection,
  SurveyLocale,
  SurveyScaleOptions,
  SurveySection,
  TemplateEdit,
} from './types';
import { useUnsavedGuard } from './useUnsavedGuard';

export interface UseSurveyEditorOptions {
  surveyId: MaybeRefOrGetter<string>;
  initialSections: MaybeRefOrGetter<SurveySection[]>;
  questionTypes: MaybeRefOrGetter<QuestionTypeOption[]>;
  scales: MaybeRefOrGetter<SurveyScaleOptions>;
  editable: MaybeRefOrGetter<boolean>;
  onValidationError?: () => void;
}

export function useSurveyEditor(options: UseSurveyEditorOptions) {
  const typeMap = computed<Record<string, QuestionTypeOption>>(() =>
    Object.fromEntries(toValue(options.questionTypes).map(type => [type.value, type])),
  );

  const typeInfoFor = (type: string) => ({
    hasOptions: typeMap.value[type]?.hasOptions ?? false,
    hasRows: typeMap.value[type]?.hasRows ?? false,
  });
  const typeLabel = (type: string): string => typeMap.value[type]?.label ?? type;

  const initialServerSections = toValue(options.initialSections);
  const initialEditorSections = toEditorSections(initialServerSections);
  const initialSavedSnapshot = positionalSnapshot(initialEditorSections, typeMap.value);
  const initialServerSig = serverTreeSignature(initialServerSections);

  const restoredFromDraft = ref(false);
  let startingSections = initialEditorSections;

  if (toValue(options.editable)) {
    const surveyId = toValue(options.surveyId);
    const stored = readStoredDraft(surveyId);
    if (stored) {
      if (stored.baseServerSignature === initialServerSig) {
        const restored = fromSerializedSections(stored.sections);
        if (positionalSnapshot(restored, typeMap.value) !== initialSavedSnapshot) {
          startingSections = restored;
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
  const sections = ref<EditorSection[]>(startingSections);
  const expandedKey = ref<string | null>(null);
  const openRoutingSectionKey = ref<string | null>(null);
  const reordering = ref(false);
  const reorderAnnouncement = ref('');
  const pendingConfirm = ref<PendingConfirmAction | null>(null);

  const savedSnapshot = ref(initialSavedSnapshot);
  const baseServerSignature = ref(initialServerSig);
  let saving = false;

  const currentSnapshot = computed(() => positionalSnapshot(sections.value, typeMap.value));
  const isDirty = computed(() => toValue(options.editable) && currentSnapshot.value !== savedSnapshot.value);
  const totalQuestionCount = computed(() => sections.value.reduce((sum, sec) => sum + sec.questions.length, 0));
  const allQuestionCodes = computed(() => sections.value.flatMap(sec => sec.questions.map(q => q.title)));

  watch(() => codesByQuestion(sections.value), (after, before) => followRenamedCodes(sections.value, before, after));

  function storeDraft(): void {
    writeStoredDraft(toValue(options.surveyId), {
      version: 2,
      baseServerSignature: baseServerSignature.value,
      sections: serializeSections(sections.value, typeMap.value),
    });
  }

  watch([currentSnapshot, isDirty], ([, dirty]) => {
    if (dirty) {
      storeDraft();
    }
    else {
      restoredFromDraft.value = false;
      clearStoredDraft(toValue(options.surveyId));
    }
  });

  watch(
    () => toValue(options.initialSections),
    (incoming) => {
      const incomingEditor = toEditorSections(incoming);
      const incomingSnapshot = positionalSnapshot(incomingEditor, typeMap.value);
      const incomingSig = serverTreeSignature(incoming);

      // A refused save also refreshes the props; only saveQuestions() knows whether it succeeded.
      if (saving) {
        return;
      }

      if (!isDirty.value || incomingSnapshot === currentSnapshot.value) {
        sections.value = incomingEditor;
        savedSnapshot.value = incomingSnapshot;
        baseServerSignature.value = incomingSig;
        restoredFromDraft.value = false;
        clearStoredDraft(toValue(options.surveyId));
      }
    },
  );

  const form = useForm<{ sections: SerializedSurveySection[] }>({ sections: [] });
  const formErrors = computed(() => form.errors as Record<string, string>);

  watch(formErrors, (errors) => {
    if (Object.keys(errors).length > 0) {
      focusFirstError(errors);
    }
  }, { deep: true });

  const { leaveDialogOpen, confirmLeave } = useUnsavedGuard({
    isDirty,
    onConfirmedLeave: () => clearStoredDraft(toValue(options.surveyId)),
  });

  const missing = computed(() => ({
    lt: missingByTree(sections.value, 'lt', typeInfoFor),
    en: missingByTree(sections.value, 'en', typeInfoFor),
  }));

  const missingLocaleCounts = computed(() => ({
    lt: missing.value.lt.total,
    en: missing.value.en.total,
  }));

  const problems = computed(() => treeProblems(sections.value, typeMap.value));

  const confirmCtx = () => ({
    sections: sections.value,
    locale: activeLocale.value,
    typeMap: typeMap.value,
    scales: toValue(options.scales),
    t: $t,
  });

  function ensureSection(sectionKey?: string): EditorSection {
    if (sectionKey) {
      const found = sections.value.find(sec => sec.localKey === sectionKey);
      if (found) {
        return found;
      }
    }
    if (sections.value.length === 0) {
      const created = createDefaultSection();
      sections.value.push(created);
      return created;
    }
    return sections.value[sections.value.length - 1]!;
  }

  function addSection(): void {
    reordering.value = false;
    sections.value.push(createDefaultSection({ lt: '', en: '' }));
    expandedKey.value = null;
  }

  function addQuestion(sectionKey?: string): void {
    reordering.value = false;
    const defaultType = toValue(options.questionTypes)[0]?.value ?? SurveyQuestionType.ShortText;
    const created = createEmptyQuestion(allQuestionCodes.value, defaultType);
    ensureSection(sectionKey).questions.push(created);
    expandedKey.value = created.localKey;
  }

  function addFromTemplate(template: TemplateEdit, sectionKey?: string): void {
    reordering.value = false;
    const created = createQuestionFromTemplate(template, allQuestionCodes.value, typeMap.value);
    ensureSection(sectionKey).questions.push(created);
    expandedKey.value = created.localKey;
  }

  function updateQuestion(si: number, qi: number, next: QuestionDraft): void {
    const current = sections.value[si]?.questions[qi];
    if (!current) {
      return;
    }
    sections.value[si]!.questions[qi] = {
      ...current,
      ...next,
      visible_if: next.visible_if === undefined ? current.visible_if : next.visible_if,
    };
  }

  function requestRemoveQuestion(si: number, qi: number): void {
    pendingConfirm.value = planRemoveQuestion(confirmCtx(), si, qi, (removedKey) => {
      if (expandedKey.value === removedKey) {
        expandedKey.value = null;
      }
      if (totalQuestionCount.value <= 1 && sections.value.length <= 1) {
        reordering.value = false;
      }
    });
  }

  function requestRemoveSection(si: number): void {
    pendingConfirm.value = planRemoveSection(confirmCtx(), si, (removed) => {
      if (openRoutingSectionKey.value === removed.localKey) {
        openRoutingSectionKey.value = null;
      }
      if (removed.questions.some(q => q.localKey === expandedKey.value)) {
        expandedKey.value = null;
      }
    });
  }

  function moveQuestion(si: number, qi: number, delta: -1 | 1): void {
    if (!canMoveQuestion(sections.value, si, qi, delta, $t).allowed) {
      return;
    }
    const question = sections.value[si]?.questions[qi];
    const nextPos = moveQuestionStep(sections.value, si, qi, delta);
    if (question && nextPos) {
      const targetSec = sections.value[nextPos.sectionIndex]!;
      reorderAnnouncement.value = $t('surveys.editor.question_moved_announcement', {
        question: question.question[activeLocale.value].trim() || question.question.lt.trim() || question.title,
        section: sectionDisplayTitle(targetSec, activeLocale.value, $t),
        position: String(nextPos.questionIndex + 1),
      });
    }
  }

  function moveSection(si: number, delta: -1 | 1): void {
    if (!canMoveSection(sections.value, si, delta, $t).allowed) {
      return;
    }
    const section = sections.value[si];
    const nextPos = moveSectionStep(sections.value, si, delta);
    if (section && nextPos !== null) {
      reorderAnnouncement.value = $t('surveys.editor.section_moved_announcement', {
        section: sectionDisplayTitle(section, activeLocale.value, $t),
        position: String(nextPos + 1),
      });
    }
  }

  function confirmPendingAction(): void {
    const action = pendingConfirm.value;
    pendingConfirm.value = null;
    action?.run();
  }

  function discardChanges(): void {
    if (form.processing) {
      return;
    }
    const fresh = toEditorSections(toValue(options.initialSections));
    sections.value = fresh;
    savedSnapshot.value = positionalSnapshot(fresh, typeMap.value);
    baseServerSignature.value = serverTreeSignature(toValue(options.initialSections));
    restoredFromDraft.value = false;
    clearStoredDraft(toValue(options.surveyId));
    expandedKey.value = null;
    openRoutingSectionKey.value = null;
    reordering.value = false;
    form.clearErrors();
  }

  function scrollToElement(selector: string): void {
    void nextTick(() => {
      const el = document.querySelector<HTMLElement>(selector);
      el?.scrollIntoView?.({ block: 'center', behavior: 'smooth' });
      const control = el?.querySelector<HTMLElement>('[aria-invalid="true"]') ?? el?.querySelector<HTMLElement>('input, textarea, select, button');
      (control ?? el)?.focus?.();
    });
  }

  function focusFirstError(errors: Record<string, string>): void {
    const location = firstErrorLocation(errors);
    if (!location) {
      return;
    }
    reordering.value = false;

    if (location.kind === 'section') {
      const sec = sections.value[location.sectionIndex];
      if (sec) {
        if (location.locale && location.locale !== activeLocale.value) {
          activeLocale.value = location.locale;
        }
        if (location.isRouting) {
          openRoutingSectionKey.value = sec.localKey;
          scrollToElement(`[data-section-routing="${location.sectionIndex}"]`);
        }
        else if (location.field.startsWith('intro')) {
          scrollToElement(`#survey-s-${location.sectionIndex}-intro`);
        }
        else {
          scrollToElement(`#survey-s-${location.sectionIndex}-title`);
        }
      }
    }
    else if (location.kind === 'question') {
      const question = sections.value[location.sectionIndex]?.questions[location.questionIndex];
      if (question) {
        expandedKey.value = question.localKey;
        if (location.locale && location.locale !== activeLocale.value) {
          activeLocale.value = location.locale;
        }
        scrollToElement(`[data-question-key="${question.localKey}"]`);
      }
    }

    options.onValidationError?.();
  }

  function saveQuestions(onSaved?: () => void): void {
    const payload = serializeSections(sections.value, typeMap.value);
    const payloadSnapshot = positionalSnapshot(sections.value, typeMap.value);
    const savedLayout = buildSavedKeyLayout(sections.value);
    saving = true;
    form.sections = payload;

    form.put(route('surveys.syncQuestions', toValue(options.surveyId)), {
      preserveScroll: true,
      onSuccess: (page) => {
        // A forbidden save comes back as a redirect with an error message, which Inertia calls a success.
        if ((page as { props?: { flash?: { error?: string | null } } } | undefined)?.props?.flash?.error) {
          return;
        }
        const incoming = toValue(options.initialSections);
        adoptServerIds(sections.value, savedLayout, incoming);
        baseServerSignature.value = serverTreeSignature(incoming);
        savedSnapshot.value = payloadSnapshot;
        if (!isDirty.value) {
          restoredFromDraft.value = false;
          clearStoredDraft(toValue(options.surveyId));
        }
        else {
          storeDraft();
        }
        onSaved?.();
      },
      onError: (errors) => {
        focusFirstError(errors as Record<string, string>);
      },
      onFinish: () => {
        saving = false;
      },
    });
  }

  return {
    activeLocale,
    sections,
    typeMap,
    expandedKey,
    openRoutingSectionKey,
    reordering,
    reorderAnnouncement,
    pendingConfirm,
    isDirty,
    restoredFromDraft,
    totalQuestionCount,
    missing,
    missingLocaleCounts,
    problems,
    form,
    formErrors,
    leaveDialogOpen,
    typeLabel,
    errorsForSection: (si: number) => errorsForSection(formErrors.value, si),
    errorsForQuestion: (si: number, qi: number) => errorsForQuestion(formErrors.value, si, qi),
    toggleExpand: (key: string) => { expandedKey.value = expandedKey.value === key ? null : key; },
    enterReorderMode: () => {
      expandedKey.value = null;
      openRoutingSectionKey.value = null;
      reordering.value = true;
    },
    addSection,
    addQuestion,
    addFromTemplate,
    updateQuestion,
    requestRemoveQuestion,
    requestRemoveSection,
    requestChangeQuestionType: (si: number, qi: number, nextType: SurveyQuestionType) => {
      pendingConfirm.value = planChangeType(confirmCtx(), si, qi, nextType);
    },
    requestToggleRequired: (si: number, qi: number, required: boolean) => {
      pendingConfirm.value = planToggleRequired(confirmCtx(), si, qi, required);
    },
    requestRemoveOption: (si: number, qi: number, optionIndex: number, apply: () => void) => {
      pendingConfirm.value = planRemoveOption(confirmCtx(), si, qi, optionIndex, apply);
    },
    requestReplaceScale: (si: number, qi: number, apply: () => void) => {
      pendingConfirm.value = planReplaceScale(confirmCtx(), si, qi, apply);
    },
    requestToggleOther: (si: number, qi: number, enabled: boolean) => {
      pendingConfirm.value = planToggleOther(confirmCtx(), si, qi, enabled);
    },
    requestRemoveRow: (si: number, qi: number, rowIndex: number) => {
      pendingConfirm.value = planRemoveRow(confirmCtx(), si, qi, rowIndex);
    },
    moveQuestion,
    moveSection,
    confirmPendingAction,
    discardChanges,
    saveQuestions,
    confirmLeave,
  };
}

export type SurveyEditorState = ReturnType<typeof useSurveyEditor>;
