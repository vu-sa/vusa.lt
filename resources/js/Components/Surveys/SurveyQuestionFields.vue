<template>
  <div class="space-y-5" data-slot="survey-question-fields">
    <div
      v-if="errors.survey_question_template_id"
      class="flex flex-wrap items-center justify-between gap-2 border-l-2 border-status-danger bg-status-danger-surface px-3 py-2.5 text-xs text-foreground"
      data-testid="template-unavailable"
    >
      <span>{{ errors.survey_question_template_id }}</span>
      <Button
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        @click="draft.survey_question_template_id = null"
      >
        {{ $t('surveys.actions.detach_template') }}
      </Button>
    </div>

    <FormFieldWrapper
      :id="`${idPrefix}-question`"
      :label="$t('surveys.fields.question')"
      :required="locale === 'lt'"
      :error="errors[`question.${locale}`] ?? errors.question"
    >
      <Textarea
        :id="`${idPrefix}-question`"
        v-model="draft.question[locale]"
        variant="surface"
        rows="2"
        :disabled
      />
      <OtherLocaleText :value="draft.question" :locale />
    </FormFieldWrapper>

    <FormFieldWrapper
      :id="`${idPrefix}-type`"
      :label="$t('surveys.fields.type')"
      required
      :error="errors.type"
    >
      <NativeSelect
        :id="`${idPrefix}-type`"
        :model-value="draft.type"
        :disabled
        :error="Boolean(errors.type)"
        @update:model-value="onTypeChange"
      >
        <optgroup
          v-for="group in typeGroups"
          :key="group.key"
          :label="group.label"
        >
          <option
            v-for="item in group.items"
            :key="item.value"
            :value="item.value"
            class="text-foreground"
          >
            {{ item.label }}
          </option>
        </optgroup>
      </NativeSelect>
    </FormFieldWrapper>

    <FormFieldWrapper
      :id="`${idPrefix}-help`"
      :label="$t('surveys.fields.help')"
      :error="errors[`help.${locale}`] ?? errors.help"
    >
      <Input
        :id="`${idPrefix}-help`"
        v-model="draft.help[locale]"
        variant="surface"
        :disabled
      />
      <OtherLocaleText :value="draft.help" :locale />
    </FormFieldWrapper>

    <div class="flex min-h-11 w-fit items-center gap-2.5 text-sm font-medium text-foreground">
      <Checkbox
        :id="`${idPrefix}-required`"
        :model-value="draft.is_required"
        :disabled
        data-testid="question-required-checkbox"
        @update:model-value="onToggleRequired($event === true)"
      />
      <label :for="`${idPrefix}-required`" class="cursor-pointer">
        {{ $t('surveys.fields.is_required') }}
      </label>
    </div>

    <SurveyChoiceOptionsFields
      v-if="typeInfo.hasOptions && !typeInfo.hasScale"
      :options="draft.options"
      :has-other="draft.has_other"
      :allows-other="typeInfo.allowsOther"
      :locale
      :errors
      :id-prefix
      :disabled
      @add-option="addOption"
      @remove-option="onRemoveOption"
      @toggle-other="onToggleOther"
    />

    <SurveyScaleFields
      v-else-if="typeInfo.hasScale"
      :options="draft.options"
      :rows="draft.rows"
      :has-rows="typeInfo.hasRows"
      :scales
      :locale
      :errors
      :id-prefix
      :disabled
      @apply-preset="applyScalePreset"
      @add-point="addScalePoint"
      @remove-point="onRemoveScalePoint"
      @toggle-no-opinion="onToggleNoOpinion"
      @add-row="addRow"
      @remove-row="onRemoveRow"
    />

    <div v-else-if="typeInfo.isNumber" class="space-y-4 border-t border-border pt-4" data-testid="question-number-section">
      <div class="grid gap-4 sm:grid-cols-2">
        <FormFieldWrapper
          :id="`${idPrefix}-number-min`"
          :label="$t('surveys.fields.number_min')"
          :error="errors.number_min"
        >
          <Input
            :id="`${idPrefix}-number-min`"
            :model-value="draft.number_min ?? ''"
            type="number"
            step="any"
            variant="surface"
            :disabled
            data-testid="question-number-min"
            @update:model-value="draft.number_min = parseNumberInput($event)"
          />
        </FormFieldWrapper>

        <FormFieldWrapper
          :id="`${idPrefix}-number-max`"
          :label="$t('surveys.fields.number_max')"
          :error="errors.number_max"
        >
          <Input
            :id="`${idPrefix}-number-max`"
            :model-value="draft.number_max ?? ''"
            type="number"
            step="any"
            variant="surface"
            :disabled
            data-testid="question-number-max"
            @update:model-value="draft.number_max = parseNumberInput($event)"
          />
        </FormFieldWrapper>
      </div>

      <div class="flex min-h-11 w-fit items-center gap-2.5 text-sm font-medium text-foreground">
        <Checkbox
          :id="`${idPrefix}-is-integer`"
          :model-value="draft.is_integer"
          :disabled
          data-testid="question-is-integer"
          @update:model-value="draft.is_integer = $event === true"
        />
        <label :for="`${idPrefix}-is-integer`" class="cursor-pointer">
          {{ $t('surveys.fields.is_integer') }}
        </label>
      </div>
    </div>

    <SurveyVisibilityFields
      v-if="showConditions"
      :visible-if="draft.visible_if ?? null"
      :earlier-groups
      :sections
      :type-map
      :locale
      :is-decider
      :errors
      :id-prefix
      :disabled
      @update:visible-if="draft.visible_if = $event"
    />

    <SurveyQuestionAdvancedFields
      v-model="draft"
      :locale
      :show-option-codes="typeInfo.hasOptions && !typeInfo.hasScale"
      :show-row-codes="typeInfo.hasRows"
      :has-scale="typeInfo.hasScale"
      :errors
      :id-prefix
      :disabled
    />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { SurveyQuestionType } from '@/Types/enums';

import OtherLocaleText from './OtherLocaleText.vue';
import { emptyLocalizedText, generateAnswerCode, generateRowCode, NO_OPINION_CODE } from './questionCodes';
import SurveyChoiceOptionsFields from './SurveyChoiceOptionsFields.vue';
import SurveyQuestionAdvancedFields from './SurveyQuestionAdvancedFields.vue';
import SurveyScaleFields from './SurveyScaleFields.vue';
import SurveyVisibilityFields from './SurveyVisibilityFields.vue';
import type { EarlierQuestionGroup } from './surveyFlow';
import { convertQuestionType } from './surveyTree';
import type {
  EditorSection,
  QuestionDraft,
  QuestionTypeOption,
  ScalePreset,
  SurveyLocale,
  SurveyScaleOptions,
} from './types';

const TYPE_GROUPS: { key: string; types: SurveyQuestionType[] }[] = [
  { key: 'text', types: [SurveyQuestionType.ShortText, SurveyQuestionType.LongText] },
  {
    key: 'choice',
    types: [
      SurveyQuestionType.SingleChoice,
      SurveyQuestionType.Dropdown,
      SurveyQuestionType.MultipleChoice,
      SurveyQuestionType.YesNo,
    ],
  },
  { key: 'scale', types: [SurveyQuestionType.FivePoint, SurveyQuestionType.Likert, SurveyQuestionType.LikertMatrix] },
  { key: 'other', types: [SurveyQuestionType.Number, SurveyQuestionType.Date] },
];

const draft = defineModel<QuestionDraft>({ required: true });

const props = withDefaults(defineProps<{
  locale: SurveyLocale;
  questionTypes: QuestionTypeOption[];
  scales: SurveyScaleOptions;
  errors?: Record<string, string>;
  idPrefix?: string;
  disabled?: boolean;
  showConditions?: boolean;
  earlierGroups?: EarlierQuestionGroup[];
  sections?: EditorSection[];
  isDecider?: boolean;
  guardChanges?: boolean;
}>(), {
  errors: () => ({}),
  idPrefix: 'question',
  earlierGroups: () => [],
  sections: () => [],
});

const emit = defineEmits<{
  'request-type-change': [nextType: SurveyQuestionType];
  'request-toggle-required': [required: boolean];
  'request-remove-option': [index: number, apply: () => void];
  'request-toggle-other': [enabled: boolean];
  'request-remove-row': [index: number];
  'request-replace-scale': [apply: () => void];
}>();

const typeMap = computed<Record<string, QuestionTypeOption>>(() =>
  Object.fromEntries(props.questionTypes.map(type => [type.value, type])),
);

const typeInfo = computed(() => typeMap.value[draft.value.type] ?? {
  value: draft.value.type,
  label: draft.value.type,
  hasOptions: false,
  hasRows: false,
  hasScale: false,
  allowsOther: false,
  canDecide: false,
  isNumber: draft.value.type === SurveyQuestionType.Number,
  operators: ['answered', 'not_answered'] as const,
});

const typeGroups = computed(() =>
  TYPE_GROUPS
    .map(group => ({
      key: group.key,
      label: $t(`surveys.question_type_group.${group.key}`),
      items: group.types.map(type => typeMap.value[type]).filter((item): item is QuestionTypeOption => Boolean(item)),
    }))
    .filter(group => group.items.length > 0),
);

function parseNumberInput(value: string | number): number | null {
  if (value === '' || value === null || value === undefined) {
    return null;
  }
  const parsed = Number(value);
  return Number.isFinite(parsed) ? parsed : null;
}

function onTypeChange(value: string | number | null | undefined): void {
  if (!value) {
    return;
  }
  const nextType = String(value) as SurveyQuestionType;
  if (props.guardChanges) {
    emit('request-type-change', nextType);
    return;
  }
  convertQuestionType(draft.value, nextType, props.scales);
}

function onToggleRequired(required: boolean): void {
  if (props.guardChanges) {
    emit('request-toggle-required', required);
    return;
  }
  draft.value.is_required = required;
}

function addOption(): void {
  const code = generateAnswerCode(draft.value.options.map(option => option.code), draft.value.type);
  draft.value.options.push({ code, label: emptyLocalizedText() });
}

function onRemoveOption(index: number): void {
  const apply = () => {
    draft.value.options.splice(index, 1);
  };
  if (props.guardChanges) {
    emit('request-remove-option', index, apply);
    return;
  }
  apply();
}

function onToggleOther(enabled: boolean): void {
  if (props.guardChanges) {
    emit('request-toggle-other', enabled);
    return;
  }
  draft.value.has_other = enabled;
}

function applyScalePreset(preset: ScalePreset): void {
  const apply = () => replaceScale(preset);
  if (props.guardChanges) {
    emit('request-replace-scale', apply);
    return;
  }
  apply();
}

function replaceScale(preset: ScalePreset): void {
  const naOption = draft.value.options.at(-1)?.code === NO_OPINION_CODE ? draft.value.options.at(-1)! : null;
  const next = preset.points.map(point => ({ code: point.code, label: emptyLocalizedText(point.label) }));
  if (naOption) {
    next.push(naOption);
  }
  draft.value.options = next;
}

function renumberScalePoints(): void {
  const hasNa = draft.value.options.at(-1)?.code === NO_OPINION_CODE;
  const limit = hasNa ? draft.value.options.length - 1 : draft.value.options.length;
  for (let i = 0; i < limit; i += 1) {
    draft.value.options[i]!.code = String(i + 1);
  }
}

function addScalePoint(): void {
  const hasNa = draft.value.options.at(-1)?.code === NO_OPINION_CODE;
  const insertAt = hasNa ? draft.value.options.length - 1 : draft.value.options.length;
  draft.value.options.splice(insertAt, 0, { code: String(insertAt + 1), label: emptyLocalizedText() });
  renumberScalePoints();
}

function onRemoveScalePoint(index: number): void {
  const apply = () => {
    draft.value.options.splice(index, 1);
    renumberScalePoints();
  };
  if (props.guardChanges) {
    emit('request-remove-option', index, apply);
    return;
  }
  apply();
}

function onToggleNoOpinion(enabled: boolean): void {
  const hasNa = draft.value.options.at(-1)?.code === NO_OPINION_CODE;
  if (enabled && !hasNa) {
    draft.value.options.push({
      code: NO_OPINION_CODE,
      label: emptyLocalizedText(props.scales.no_opinion.label),
    });
    return;
  }
  if (!enabled && hasNa) {
    const naIndex = draft.value.options.length - 1;
    const apply = () => {
      draft.value.options.splice(naIndex, 1);
    };
    if (props.guardChanges) {
      emit('request-remove-option', naIndex, apply);
      return;
    }
    apply();
  }
}

function addRow(): void {
  const code = generateRowCode(draft.value.rows.map(row => row.code));
  draft.value.rows.push({ code, label: emptyLocalizedText() });
}

function onRemoveRow(index: number): void {
  if (props.guardChanges) {
    emit('request-remove-row', index);
    return;
  }
  draft.value.rows.splice(index, 1);
}
</script>
