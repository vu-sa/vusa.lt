import { trans as $t } from 'laravel-vue-i18n';
import { defineComponent, h, type PropType } from 'vue';

import { ConfirmDialog } from '@/Components/Patterns';

import SurveyQuestionsEditor from '../SurveyQuestionsEditor.vue';
import type {
  QuestionTypeOption,
  SurveyEditorKind,
  SurveyScaleOptions,
  SurveySection,
  SurveyTemplatePickerContext,
  SurveyTreeSettings,
} from '../types';
import { useSurveyEditor } from '../useSurveyEditor';

export const SurveyEditorHarness = defineComponent({
  props: {
    saveUrl: { type: String, required: true },
    draftKey: { type: String, required: true },
    pickerContext: Object as PropType<SurveyTemplatePickerContext>,
    initialSections: { type: Array as PropType<SurveySection[]>, required: true },
    initialSettings: Object as PropType<SurveyTreeSettings | null>,
    questionTypes: { type: Array as PropType<QuestionTypeOption[]>, required: true },
    scales: { type: Object as PropType<SurveyScaleOptions>, required: true },
    editable: Boolean,
    kind: { type: String as PropType<SurveyEditorKind>, default: 'survey' },
  },
  setup(props, { expose }) {
    const editor = useSurveyEditor({
      saveUrl: () => props.saveUrl,
      draftKey: () => props.draftKey,
      initialSections: () => props.initialSections,
      initialSettings: () => props.initialSettings,
      questionTypes: () => props.questionTypes,
      scales: () => props.scales,
      editable: () => props.editable,
      kind: () => props.kind,
    });
    expose({ editor });

    return () => [
      h(SurveyQuestionsEditor, {
        state: editor,
        pickerContext: props.pickerContext,
        questionTypes: props.questionTypes,
        scales: props.scales,
        editable: props.editable,
      }),
      h(ConfirmDialog, {
        open: editor.leaveDialogOpen.value,
        title: $t('surveys.editor.unsaved_leave_title'),
        confirmLabel: $t('meetings.item.leave_unsaved.leave'),
        'onUpdate:open': (open: boolean) => (editor.leaveDialogOpen.value = open),
        onConfirm: editor.confirmLeave,
      }),
    ];
  },
});
