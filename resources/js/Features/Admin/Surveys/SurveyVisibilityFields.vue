<template>
  <div
    v-if="earlierGroups.length > 0"
    class="space-y-3 border-t border-border pt-4"
    data-testid="question-visibility-section"
  >
    <p
      v-if="isDecider"
      class="text-xs text-muted-foreground"
      data-testid="decider-condition-notice"
    >
      {{ $t('surveys.flow.decider_cannot_have_condition') }}
    </p>

    <div v-else-if="!hasRules">
      <Button
        v-if="!disabled"
        type="button"
        variant="ghost"
        size="sm"
        voice="sentence"
        class="-ml-2 text-muted-foreground hover:text-foreground"
        data-testid="add-visibility-condition"
        @click="addFirstRule"
      >
        <Plus aria-hidden="true" />
        {{ $t('surveys.actions.add_condition') }}
      </Button>
    </div>

    <div v-else class="@container/visibility-rules space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs u-caps text-muted-foreground">
          {{ $t('surveys.flow.show_only_when') }}
        </p>

        <NativeSelect
          v-if="rules.length >= 2"
          :id="`${idPrefix}-visible-match`"
          :aria-label="$t('surveys.flow.show_only_when')"
          :model-value="visibleIf?.match ?? 'all'"
          :options="matchOptions"
          size="sm"
          class="w-auto min-w-44"
          :disabled
          data-testid="visibility-match-select"
          @update:model-value="updateMatch"
        />
      </div>

      <p
        v-if="errors.visible_if || errors['visible_if.match'] || errors['visible_if.rules']"
        class="text-xs text-destructive"
      >
        {{ errors.visible_if ?? errors['visible_if.match'] ?? errors['visible_if.rules'] }}
      </p>

      <div class="divide-y divide-border border-y border-border">
        <div
          v-for="(rule, ruleIndex) in rules"
          :key="`${idPrefix}-rule-${ruleIndex}`"
          class="flex items-start gap-2 py-3"
          data-testid="visibility-rule-row"
        >
          <div class="min-w-0 flex-1 space-y-2.5">
            <div class="grid gap-2 @md/visibility-rules:grid-cols-12">
              <div
                :class="
                  sourceHasRows(rule)
                    ? '@md/visibility-rules:col-span-5'
                    : '@md/visibility-rules:col-span-8'
                "
              >
                <NativeSelect
                  :id="`${idPrefix}-rule-${ruleIndex}-question`"
                  :model-value="rule.questionKey"
                  :placeholder="$t('surveys.flow.select_question')"
                  :disabled
                  :error="Boolean(errors[`visible_if.rules.${ruleIndex}.question`])"
                  :aria-label="$t('rich-content.form_question')"
                  data-testid="rule-question-select"
                  @update:model-value="onSourceChange(ruleIndex, String($event ?? ''))"
                >
                  <optgroup
                    v-for="group in earlierGroups"
                    :key="group.sectionKey"
                    :label="group.sectionLabel"
                  >
                    <option
                      v-for="sourceQ in group.questions"
                      :key="sourceQ.localKey"
                      :value="sourceQ.localKey"
                      class="text-foreground"
                    >
                      {{ questionOptionLabel(sourceQ) }}
                    </option>
                  </optgroup>
                </NativeSelect>
              </div>

              <div v-if="sourceHasRows(rule)" class="@md/visibility-rules:col-span-4">
                <NativeSelect
                  :id="`${idPrefix}-rule-${ruleIndex}-row`"
                  :model-value="rule.row ?? ''"
                  :options="rowOptionsFor(rule)"
                  :placeholder="$t('surveys.flow.select_row')"
                  :disabled
                  :error="Boolean(errors[`visible_if.rules.${ruleIndex}.row`])"
                  :aria-label="$t('surveys.flow.rule_row')"
                  data-testid="rule-row-select"
                  @update:model-value="
                    updateRule(ruleIndex, { row: $event ? String($event) : null })
                  "
                />
              </div>

              <div
                :class="
                  sourceHasRows(rule)
                    ? '@md/visibility-rules:col-span-3'
                    : '@md/visibility-rules:col-span-4'
                "
              >
                <NativeSelect
                  :id="`${idPrefix}-rule-${ruleIndex}-operator`"
                  :model-value="rule.operator"
                  :options="operatorOptionsFor(rule)"
                  :disabled
                  :error="Boolean(errors[`visible_if.rules.${ruleIndex}.operator`])"
                  :aria-label="$t('surveys.flow.rule_operator')"
                  data-testid="rule-operator-select"
                  @update:model-value="
                    onOperatorChange(ruleIndex, String($event) as VisibilityOperator)
                  "
                />
              </div>
            </div>

            <div v-if="needsValue(rule.operator)" class="space-y-1">
              <Input
                v-if="isNumericSource(rule)"
                :id="`${idPrefix}-rule-${ruleIndex}-value`"
                :model-value="typeof rule.value === 'string' ? rule.value : ''"
                type="number"
                step="any"
                :disabled
                :aria-label="$t('surveys.flow.rule_value')"
                :aria-invalid="Boolean(errors[`visible_if.rules.${ruleIndex}.value`])"
                data-testid="rule-value-input"
                @update:model-value="updateRule(ruleIndex, { value: String($event) })"
              />

              <div
                v-else-if="rule.operator === 'any_of'"
                class="flex flex-wrap gap-x-4 gap-y-2 py-1"
                data-testid="rule-value-checkboxes"
              >
                <label
                  v-for="choice in valueChoicesFor(rule)"
                  :key="choice.code"
                  class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-foreground"
                >
                  <Checkbox
                    :model-value="Array.isArray(rule.value) && rule.value.includes(choice.code)"
                    :disabled
                    @update:model-value="toggleAnyOfValue(ruleIndex, choice.code, $event === true)"
                  />
                  <span>{{ choice.label }}</span>
                </label>
              </div>

              <NativeSelect
                v-else
                :id="`${idPrefix}-rule-${ruleIndex}-value`"
                :model-value="typeof rule.value === 'string' ? rule.value : ''"
                :options="
                  valueChoicesFor(rule).map((choice) => ({
                    value: choice.code,
                    label: choice.label,
                  }))
                "
                :placeholder="$t('surveys.flow.select_value')"
                :disabled
                :error="Boolean(errors[`visible_if.rules.${ruleIndex}.value`])"
                :aria-label="$t('surveys.flow.rule_value')"
                data-testid="rule-value-select"
                @update:model-value="updateRule(ruleIndex, { value: String($event ?? '') })"
              />
            </div>

            <div v-if="ruleErrors(ruleIndex).length > 0" class="space-y-0.5">
              <p
                v-for="(message, errIdx) in ruleErrors(ruleIndex)"
                :key="errIdx"
                class="text-xs text-destructive"
              >
                {{ message }}
              </p>
            </div>
          </div>
          <Button
            v-if="!disabled"
            type="button"
            variant="ghost"
            size="icon-lg"
            :aria-label="$t('surveys.actions.remove_rule')"
            data-testid="remove-visibility-rule"
            @click="removeRule(ruleIndex)"
          >
            <Trash2
              class="size-4 text-muted-foreground hover:text-destructive"
              aria-hidden="true"
            />
          </Button>
        </div>
      </div>

      <Button
        v-if="!disabled && rules.length < 10"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        data-testid="add-visibility-rule"
        @click="addRule"
      >
        <Plus aria-hidden="true" />
        {{ $t('surveys.actions.add_rule') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Plus, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { SurveyQuestionType } from '@/Types/enums';

import {
  answerChoicesForQuestion,
  findQuestionByKey,
  operatorLabel,
  operatorsForQuestion,
  type EarlierQuestionGroup,
} from './surveyFlow';
import type {
  AnswerChoice,
  EditorQuestion,
  EditorSection,
  EditorVisibilityRule,
  EditorVisibleIf,
  QuestionTypeOption,
  RuleMatch,
  RuleValue,
  SurveyLocale,
  VisibilityOperator,
} from './types';

const props = defineProps<{
  visibleIf: EditorVisibleIf | null;
  earlierGroups: EarlierQuestionGroup[];
  sections: EditorSection[];
  typeMap: Record<string, QuestionTypeOption>;
  locale: SurveyLocale;
  isDecider: boolean;
  errors: Record<string, string>;
  idPrefix: string;
  disabled?: boolean;
}>();

const emit = defineEmits<{
  'update:visibleIf': [next: EditorVisibleIf | null];
}>();

const rules = computed(() => props.visibleIf?.rules ?? []);
const hasRules = computed(() => rules.value.length > 0);

const matchOptions = computed(() => [
  { value: 'all', label: $t('surveys.flow.match_all') },
  { value: 'any', label: $t('surveys.flow.match_any') },
]);

const needsValue = (operator: VisibilityOperator) =>
  operator !== 'answered' && operator !== 'not_answered';

function sourceOf(rule: EditorVisibilityRule): EditorQuestion | null {
  return findQuestionByKey(props.sections, rule.questionKey);
}

const sourceHasRows = (rule: EditorVisibilityRule) => {
  const source = sourceOf(rule);
  return source ? Boolean(props.typeMap[source.type]?.hasRows) : false;
};

const isNumericSource = (rule: EditorVisibilityRule) =>
  sourceOf(rule)?.type === SurveyQuestionType.Number;

function questionOptionLabel(question: EditorQuestion): string {
  const text = question.question[props.locale].trim() || question.question.lt.trim();
  const clipped = text.length > 48 ? `${text.slice(0, 47)}…` : text;
  return clipped ? `${question.title} – ${clipped}` : question.title;
}

function rowOptionsFor(rule: EditorVisibilityRule) {
  const source = sourceOf(rule);
  return (source?.rows ?? []).map((row) => ({
    value: row.code,
    label: row.label[props.locale].trim() || row.label.lt.trim() || row.code,
  }));
}

function operatorOptionsFor(rule: EditorVisibilityRule) {
  const source = sourceOf(rule);
  if (!source) {
    return [];
  }
  return operatorsForQuestion(source, props.typeMap).map((operator) => ({
    value: operator,
    label: operatorLabel(operator, source.type, $t),
  }));
}

function valueChoicesFor(rule: EditorVisibilityRule): AnswerChoice[] {
  const source = sourceOf(rule);
  if (!source) {
    return [];
  }
  const choices = answerChoicesForQuestion(source, props.locale, props.typeMap, $t);
  if (rule.operator === 'gte' || rule.operator === 'lte') {
    return choices.filter((choice) => choice.isNumericPoint);
  }
  return choices;
}

function defaultValueFor(source: EditorQuestion, operator: VisibilityOperator): RuleValue {
  if (!needsValue(operator)) {
    return null;
  }
  if (source.type === SurveyQuestionType.Number) {
    return '';
  }
  const choices = answerChoicesForQuestion(source, props.locale, props.typeMap, $t);
  const filtered =
    operator === 'gte' || operator === 'lte'
      ? choices.filter((choice) => choice.isNumericPoint)
      : choices;
  if (operator === 'any_of') {
    return filtered[0] ? [filtered[0].code] : [];
  }
  return filtered[0]?.code ?? '';
}

function buildDefaultRule(): EditorVisibilityRule {
  const lastGroup = props.earlierGroups.at(-1)!;
  const source = lastGroup.questions.at(-1)!;
  const operator = operatorsForQuestion(source, props.typeMap)[0] ?? 'answered';
  const row = props.typeMap[source.type]?.hasRows ? (source.rows[0]?.code ?? null) : null;
  return {
    questionKey: source.localKey,
    row,
    operator,
    value: defaultValueFor(source, operator),
  };
}

function addFirstRule(): void {
  emit('update:visibleIf', { match: 'all', rules: [buildDefaultRule()] });
}

function addRule(): void {
  const current = props.visibleIf ?? { match: 'all' as RuleMatch, rules: [] };
  emit('update:visibleIf', { match: current.match, rules: [...current.rules, buildDefaultRule()] });
}

function updateMatch(value: string | number | null | undefined): void {
  if (!props.visibleIf) {
    return;
  }
  emit('update:visibleIf', { ...props.visibleIf, match: value === 'any' ? 'any' : 'all' });
}

function updateRule(index: number, patch: Partial<EditorVisibilityRule>): void {
  if (!props.visibleIf) {
    return;
  }
  const next = props.visibleIf.rules.map((rule, idx) =>
    idx === index ? { ...rule, ...patch } : rule,
  );
  emit('update:visibleIf', { ...props.visibleIf, rules: next });
}

function onSourceChange(index: number, questionKey: string): void {
  const source = findQuestionByKey(props.sections, questionKey);
  if (!source) {
    updateRule(index, { questionKey, row: null, value: null });
    return;
  }
  const operator = operatorsForQuestion(source, props.typeMap)[0] ?? 'answered';
  const row = props.typeMap[source.type]?.hasRows ? (source.rows[0]?.code ?? null) : null;
  updateRule(index, { questionKey, row, operator, value: defaultValueFor(source, operator) });
}

function onOperatorChange(index: number, operator: VisibilityOperator): void {
  const rule = rules.value[index];
  const source = rule ? sourceOf(rule) : null;
  if (!rule || !source) {
    return;
  }
  updateRule(index, { operator, value: defaultValueFor(source, operator) });
}

function toggleAnyOfValue(index: number, code: string, checked: boolean): void {
  const rule = rules.value[index];
  if (!rule) {
    return;
  }
  const current = Array.isArray(rule.value) ? rule.value : [];
  const next = checked
    ? current.includes(code)
      ? current
      : [...current, code]
    : current.filter((item) => item !== code);
  updateRule(index, { value: next });
}

function removeRule(index: number): void {
  if (!props.visibleIf) {
    return;
  }
  const next = props.visibleIf.rules.filter((_, idx) => idx !== index);
  emit('update:visibleIf', next.length > 0 ? { ...props.visibleIf, rules: next } : null);
}

function ruleErrors(index: number): string[] {
  const prefix = `visible_if.rules.${index}.`;
  return ['question', 'row', 'operator', 'value']
    .map((field) => props.errors[`${prefix}${field}`])
    .filter((message): message is string => Boolean(message));
}
</script>
