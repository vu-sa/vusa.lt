import { router, useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, toValue, watch, type InjectionKey, type MaybeRefOrGetter } from 'vue';

import { SurveyQuestionType } from '@/Types/enums';

import { missingByTree } from './missingTranslations';
import { errorsForQuestion, errorsForSection, errorsForSettings } from './questionCodes';
import { codesByQuestion, followRenamedCodes } from './surveyCleanup';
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
import { clearStoredDraft, writeStoredDraft } from './surveyDraftStorage';
import {
  collectTemplateMeta,
  editorSnapshot,
  normalizeInitialSectionsForKind,
  normalizeInitialSettingsForKind,
  restoreEditorState,
  serverStateSignature,
} from './surveyEditorDraft';
import { focusEditorError } from './surveyEditorFocus';
import { canMoveQuestion, canMoveSection, sectionDisplayTitle, treeProblems } from './surveyFlow';
import { buildQuestionFromTemplate, buildSectionsFromTemplate } from './surveyTemplateInsertion';
import {
  adoptServerIds,
  buildSavedKeyLayout,
  createDefaultSection,
  createEmptyQuestion,
  moveQuestionStep,
  moveSectionStep,
  serializeSections,
} from './surveyTree';
import type {
  EditorSection,
  PendingConfirmAction,
  QuestionDraft,
  QuestionTypeOption,
  SerializedSurveySection,
  SurveyEditorKind,
  SurveyLocale,
  SurveyScaleOptions,
  SurveySection,
  SurveyTemplateChoice,
  SurveyTemplateVersionPayload,
  SurveyTreeSettings,
} from './types';
import { useUnsavedGuard } from './useUnsavedGuard';

export interface UseSurveyEditorOptions {
  saveUrl: MaybeRefOrGetter<string>;
  draftKey: MaybeRefOrGetter<string>;
  initialSections: MaybeRefOrGetter<SurveySection[]>;
  initialSettings?: MaybeRefOrGetter<SurveyTreeSettings | null | undefined>;
  questionTypes: MaybeRefOrGetter<QuestionTypeOption[]>;
  scales: MaybeRefOrGetter<SurveyScaleOptions>;
  editable: MaybeRefOrGetter<boolean>;
  kind?: MaybeRefOrGetter<SurveyEditorKind>;
  /** The server's revision of the content, sent back by extraPayload. */
  revision?: MaybeRefOrGetter<number>;
  extraPayload?: (
    settings: SurveyTreeSettings | null,
    baseRevision: number,
  ) => Record<string, unknown>;
  onValidationError?: () => void;
}

export function useSurveyEditor(options: UseSurveyEditorOptions) {
  const editorKind = computed<SurveyEditorKind>(() => toValue(options.kind) ?? 'survey');
  const typeMap = computed<Record<string, QuestionTypeOption>>(() =>
    Object.fromEntries(toValue(options.questionTypes).map((type) => [type.value, type])),
  );
  const defaultQuestionType = (): SurveyQuestionType =>
    toValue(options.questionTypes)[0]?.value ?? SurveyQuestionType.ShortText;

  const typeInfoFor = (type: string) => ({
    hasOptions: typeMap.value[type]?.hasOptions ?? false,
    hasRows: typeMap.value[type]?.hasRows ?? false,
  });
  const typeLabel = (type: string): string => typeMap.value[type]?.label ?? type;

  const initialServerSections = toValue(options.initialSections);
  const initialServerSettings = toValue(options.initialSettings) ?? null;
  const initialSections = normalizeInitialSectionsForKind(
    initialServerSections,
    editorKind.value,
    defaultQuestionType(),
  );
  const initialSettings = normalizeInitialSettingsForKind(initialServerSettings, editorKind.value);
  const initialSavedSnapshot = editorSnapshot(initialSections, initialSettings, typeMap.value);
  const initialServerSig = serverStateSignature(initialServerSections, initialServerSettings);

  const starting = restoreEditorState({
    editable: toValue(options.editable),
    draftKey: toValue(options.draftKey),
    initialSections,
    initialSettings,
    initialSavedSnapshot,
    initialServerSig,
    kind: editorKind.value,
    typeMap: typeMap.value,
  });

  const activeLocale = ref<SurveyLocale>('lt');
  const sections = ref<EditorSection[]>(starting.sections);
  const settings = ref<SurveyTreeSettings | null>(starting.settings);
  const restoredFromDraft = ref(starting.restored);
  const expandedKey = ref<string | null>(
    editorKind.value === 'template-question'
      ? (starting.sections[0]?.questions[0]?.localKey ?? null)
      : null,
  );
  const openRoutingSectionKey = ref<string | null>(null);
  const reordering = ref(false);
  const reorderAnnouncement = ref('');
  const pendingConfirm = ref<PendingConfirmAction | null>(null);

  const savedSnapshot = ref(initialSavedSnapshot);
  const baseServerSignature = ref(initialServerSig);
  /** Follows the content this editor took in, not the latest props: those may hold someone else's unseen save. */
  let baseRevision = toValue(options.revision) ?? 0;
  let saving = false;
  let forceAcceptNextServerSync = false;

  const currentSnapshot = computed(() =>
    editorSnapshot(sections.value, settings.value, typeMap.value),
  );
  const isDirty = computed(
    () => toValue(options.editable) && currentSnapshot.value !== savedSnapshot.value,
  );
  const totalQuestionCount = computed(() =>
    sections.value.reduce((sum, sec) => sum + sec.questions.length, 0),
  );
  const allQuestionCodes = computed(() =>
    sections.value.flatMap((sec) => sec.questions.map((q) => q.title)),
  );

  watch(
    () => codesByQuestion(sections.value),
    (after, before) => followRenamedCodes(sections.value, before, after),
  );

  function storeDraft(): void {
    writeStoredDraft(toValue(options.draftKey), {
      version: 3,
      baseServerSignature: baseServerSignature.value,
      sections: serializeSections(sections.value, typeMap.value),
      settings: settings.value,
      templateMeta: collectTemplateMeta(sections.value),
    });
  }

  watch([currentSnapshot, isDirty], ([, dirty]) => {
    if (dirty) {
      storeDraft();
    } else {
      restoredFromDraft.value = false;
      clearStoredDraft(toValue(options.draftKey));
    }
  });

  watch(
    () => [toValue(options.initialSections), toValue(options.initialSettings)] as const,
    ([incoming, incomingRawSettings]) => {
      if (saving) {
        return;
      }
      const nextSections = normalizeInitialSectionsForKind(
        incoming,
        editorKind.value,
        defaultQuestionType(),
      );
      const nextSettings = normalizeInitialSettingsForKind(incomingRawSettings, editorKind.value);
      const nextSnapshot = editorSnapshot(nextSections, nextSettings, typeMap.value);
      const nextSig = serverStateSignature(incoming, incomingRawSettings);

      if (forceAcceptNextServerSync || !isDirty.value || nextSnapshot === currentSnapshot.value) {
        forceAcceptNextServerSync = false;
        sections.value = nextSections;
        settings.value = nextSettings;
        savedSnapshot.value = nextSnapshot;
        baseServerSignature.value = nextSig;
        baseRevision = toValue(options.revision) ?? 0;
        restoredFromDraft.value = false;
        if (editorKind.value === 'template-question') {
          expandedKey.value = nextSections[0]?.questions[0]?.localKey ?? null;
        }
        clearStoredDraft(toValue(options.draftKey));
      }
    },
  );

  const form = useForm<{ sections: SerializedSurveySection[] }>({ sections: [] });
  const formErrors = computed(() => form.errors as Record<string, string>);
  const focusTargets = {
    sections,
    activeLocale,
    expandedKey,
    openRoutingSectionKey,
    reordering,
    onValidationError: options.onValidationError,
  };

  watch(
    formErrors,
    (errors) => {
      if (Object.keys(errors).length > 0) {
        focusEditorError(errors, focusTargets);
      }
    },
    { deep: true },
  );

  const { leaveDialogOpen, confirmLeave } = useUnsavedGuard({
    isDirty,
    onConfirmedLeave: () => clearStoredDraft(toValue(options.draftKey)),
  });

  const missing = computed(() => {
    const opts = {
      includeSectionTexts: editorKind.value !== 'template-question',
      settings: settings.value,
    };
    return {
      lt: missingByTree(sections.value, 'lt', typeInfoFor, opts),
      en: missingByTree(sections.value, 'en', typeInfoFor, opts),
    };
  });

  const missingLocaleCounts = computed(() => ({
    lt: missing.value.lt.total,
    en: missing.value.en.total,
  }));

  const problems = computed(() =>
    editorKind.value === 'template-question'
      ? { unreachableSectionKeys: [], emptySectionKeys: [] }
      : treeProblems(sections.value, typeMap.value),
  );

  const confirmCtx = () => ({
    sections: sections.value,
    locale: activeLocale.value,
    typeMap: typeMap.value,
    scales: toValue(options.scales),
    t: $t,
  });

  function ensureSection(sectionKey?: string): EditorSection {
    if (sectionKey) {
      const found = sections.value.find((sec) => sec.localKey === sectionKey);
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
    if (editorKind.value === 'template-section' || editorKind.value === 'template-question') {
      return;
    }
    reordering.value = false;
    sections.value.push(createDefaultSection({ lt: '', en: '' }));
    expandedKey.value = null;
  }

  function addQuestion(sectionKey?: string): void {
    if (editorKind.value === 'template-question') {
      return;
    }
    reordering.value = false;
    const created = createEmptyQuestion(allQuestionCodes.value, defaultQuestionType());
    ensureSection(sectionKey).questions.push(created);
    expandedKey.value = created.localKey;
  }

  function insertTemplate(
    choice: SurveyTemplateChoice,
    version: SurveyTemplateVersionPayload,
    targetSectionKey?: string,
  ): void {
    if (editorKind.value === 'template-question') {
      return;
    }
    reordering.value = false;
    if (choice.kind === 'section') {
      if (editorKind.value === 'template-section') {
        return;
      }
      const inserted = buildSectionsFromTemplate(
        choice,
        version,
        allQuestionCodes.value,
        typeMap.value,
      );
      if (inserted.length > 0) {
        sections.value.push(...inserted);
        expandedKey.value = null;
      }
      return;
    }

    const created = buildQuestionFromTemplate(
      choice,
      version,
      allQuestionCodes.value,
      typeMap.value,
    );
    if (!created) {
      return;
    }
    ensureSection(targetSectionKey).questions.push(created);
    expandedKey.value = created.localKey;
  }

  function clearTemplateErrorKeys(baseKey: string): void {
    const keys = [baseKey, `${baseKey}.version_id`, `${baseKey}.key`];
    (form.clearErrors as (...fields: string[]) => void)(...keys);
    const errorsObj = form.errors as Record<string, string>;
    for (const key of keys) {
      if (key in errorsObj) {
        delete errorsObj[key];
      }
    }
  }

  function unlinkSectionTemplate(si: number): void {
    const sec = sections.value[si];
    if (!sec || sec.id !== null) {
      return;
    }
    sec.template = null;
    clearTemplateErrorKeys(`sections.${si}.template`);
  }

  function unlinkQuestionTemplate(si: number, qi: number): void {
    const q = sections.value[si]?.questions[qi];
    if (!q || q.id !== null) {
      return;
    }
    q.template = null;
    clearTemplateErrorKeys(`sections.${si}.questions.${qi}.template`);
  }

  function updateQuestion(si: number, qi: number, next: QuestionDraft): void {
    const current = sections.value[si]?.questions[qi];
    if (!current) {
      return;
    }
    sections.value[si]!.questions[qi] = {
      ...current,
      ...next,
      template: next.template === undefined ? current.template : next.template,
      visible_if: next.visible_if === undefined ? current.visible_if : next.visible_if,
    };
  }

  function requestRemoveQuestion(si: number, qi: number): void {
    if (editorKind.value === 'template-question') {
      return;
    }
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
    if (editorKind.value === 'template-section' || editorKind.value === 'template-question') {
      return;
    }
    pendingConfirm.value = planRemoveSection(confirmCtx(), si, (removed) => {
      if (openRoutingSectionKey.value === removed.localKey) {
        openRoutingSectionKey.value = null;
      }
      if (removed.questions.some((q) => q.localKey === expandedKey.value)) {
        expandedKey.value = null;
      }
    });
  }

  function moveQuestion(si: number, qi: number, delta: -1 | 1): void {
    if (
      editorKind.value === 'template-question' ||
      !canMoveQuestion(sections.value, si, qi, delta, $t).allowed
    ) {
      return;
    }
    const question = sections.value[si]?.questions[qi];
    const nextPos = moveQuestionStep(sections.value, si, qi, delta);
    if (question && nextPos) {
      const targetSec = sections.value[nextPos.sectionIndex]!;
      reorderAnnouncement.value = $t('surveys.editor.question_moved_announcement', {
        question:
          question.question[activeLocale.value].trim() ||
          question.question.lt.trim() ||
          question.title,
        section: sectionDisplayTitle(targetSec, activeLocale.value, $t),
        position: String(nextPos.questionIndex + 1),
      });
    }
  }

  function moveSection(si: number, delta: -1 | 1): void {
    if (
      editorKind.value === 'template-section' ||
      editorKind.value === 'template-question' ||
      !canMoveSection(sections.value, si, delta, $t).allowed
    ) {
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
    const serverSections = toValue(options.initialSections);
    const serverSettings = toValue(options.initialSettings) ?? null;
    const freshSections = normalizeInitialSectionsForKind(
      serverSections,
      editorKind.value,
      defaultQuestionType(),
    );
    const freshSettings = normalizeInitialSettingsForKind(serverSettings, editorKind.value);
    sections.value = freshSections;
    settings.value = freshSettings;
    savedSnapshot.value = editorSnapshot(freshSections, freshSettings, typeMap.value);
    baseServerSignature.value = serverStateSignature(serverSections, serverSettings);
    baseRevision = toValue(options.revision) ?? 0;
    restoredFromDraft.value = false;
    clearStoredDraft(toValue(options.draftKey));
    expandedKey.value =
      editorKind.value === 'template-question'
        ? (freshSections[0]?.questions[0]?.localKey ?? null)
        : null;
    openRoutingSectionKey.value = null;
    reordering.value = false;
    form.clearErrors();
  }

  function reloadFromServer(): void {
    const reload = () => {
      forceAcceptNextServerSync = true;
      router.reload({
        onSuccess: () => form.clearErrors(),
        onFinish: () => {
          forceAcceptNextServerSync = false;
        },
      });
    };

    if (!isDirty.value) {
      reload();
      return;
    }

    pendingConfirm.value = {
      title: $t('surveys.actions.discard_changes'),
      description: $t('surveys.editor.reload_discards_draft'),
      confirmLabel: $t('surveys.actions.discard_changes'),
      items: [],
      run: reload,
    };
  }

  function saveQuestions(onSaved?: () => void): void {
    if (saving || form.processing) {
      return;
    }
    const payload = serializeSections(sections.value, typeMap.value);
    const extra = options.extraPayload?.(settings.value, baseRevision) ?? {};
    const payloadSnapshot = editorSnapshot(sections.value, settings.value, typeMap.value);
    const savedLayout = buildSavedKeyLayout(sections.value);
    saving = true;
    form.sections = payload;
    Object.assign(form as unknown as Record<string, unknown>, extra);
    form.transform(() => ({ sections: payload, ...extra }));

    form.put(toValue(options.saveUrl), {
      preserveScroll: true,
      onSuccess: (page) => {
        // A forbidden save comes back as a redirect with an error message, which Inertia calls a success.
        if (
          (page as { props?: { flash?: { error?: string | null } } } | undefined)?.props?.flash
            ?.error
        ) {
          return;
        }
        // Someone saved between our write and this reload: the rows shown are theirs, so ids cannot be matched by position.
        if (options.revision !== undefined && toValue(options.revision) !== baseRevision + 1) {
          form.setError(
            'revision' as never,
            $t(
              editorKind.value === 'survey'
                ? 'surveys.validation.survey_revision'
                : 'surveys.validation.template_revision',
            ),
          );
          return;
        }
        const incoming = toValue(options.initialSections);
        const incomingSettings = toValue(options.initialSettings) ?? null;
        adoptServerIds(sections.value, savedLayout, incoming);
        baseServerSignature.value = serverStateSignature(incoming, incomingSettings);
        baseRevision = toValue(options.revision) ?? 0;
        savedSnapshot.value = payloadSnapshot;
        if (!isDirty.value) {
          restoredFromDraft.value = false;
          clearStoredDraft(toValue(options.draftKey));
        } else {
          storeDraft();
        }
        onSaved?.();
      },
      onError: (errors) => {
        focusEditorError(errors as Record<string, string>, focusTargets);
      },
      onFinish: () => {
        saving = false;
      },
    });
  }

  return {
    currentRevision: () => baseRevision,
    editorKind,
    activeLocale,
    sections,
    settings,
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
    errorsForSettings: () => errorsForSettings(formErrors.value),
    toggleExpand: (key: string) => {
      expandedKey.value = expandedKey.value === key ? null : key;
    },
    enterReorderMode: () => {
      if (editorKind.value === 'template-question') {
        return;
      }
      expandedKey.value = null;
      openRoutingSectionKey.value = null;
      reordering.value = true;
    },
    addSection,
    addQuestion,
    insertTemplate,
    unlinkSectionTemplate,
    unlinkQuestionTemplate,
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
    reloadFromServer,
    saveQuestions,
    confirmLeave,
  };
}

export type SurveyEditorState = ReturnType<typeof useSurveyEditor>;

type SurveyQuestionEditor = Pick<
  SurveyEditorState,
  | 'sections'
  | 'expandedKey'
  | 'toggleExpand'
  | 'requestRemoveQuestion'
  | 'unlinkQuestionTemplate'
  | 'updateQuestion'
  | 'requestChangeQuestionType'
  | 'requestToggleRequired'
  | 'requestRemoveOption'
  | 'requestToggleOther'
  | 'requestRemoveRow'
  | 'requestReplaceScale'
>;

export const surveyQuestionEditorKey: InjectionKey<SurveyQuestionEditor> =
  Symbol('surveyQuestionEditor');
