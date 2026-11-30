<template>
  <div class="space-y-5" data-slot="survey-question-fields">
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
        :options="typeOptions"
        :disabled
        :error="Boolean(errors.type)"
        @update:model-value="onTypeChange"
      />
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
        @update:model-value="draft.is_required = $event === true"
      />
      <label :for="`${idPrefix}-required`" class="cursor-pointer">
        {{ $t('surveys.fields.is_required') }}
      </label>
    </div>

    <div v-if="typeHasOptions" class="space-y-3 border-t border-border pt-4" data-testid="question-options-section">
      <p class="text-xs font-semibold uppercase tracking-[0.06em] text-muted-foreground">
        {{ $t('surveys.fields.options') }}
      </p>

      <div v-if="draft.options.length > 0" class="divide-y divide-border border-y border-border">
        <div
          v-for="(option, optionIndex) in draft.options"
          :key="`${idPrefix}-opt-${optionIndex}`"
          class="space-y-1.5 py-2.5"
          data-testid="question-option-row"
        >
          <div class="flex items-center gap-2">
            <span class="w-6 shrink-0 text-right text-xs tabular-nums text-muted-foreground">
              {{ optionIndex + 1 }}.
            </span>
            <Input
              :id="`${idPrefix}-option-${optionIndex}`"
              v-model="option.label[locale]"
              variant="surface"
              class="flex-1"
              :placeholder="$t('surveys.editor.option_placeholder')"
              :disabled
              :aria-invalid="Boolean(optionError(optionIndex))"
            />
            <Button
              v-if="!disabled"
              type="button"
              variant="ghost"
              size="icon-lg"
              :aria-label="$t('surveys.actions.remove_option')"
              data-testid="remove-option"
              @click="removeOption(optionIndex)"
            >
              <Trash2 class="size-4 text-muted-foreground hover:text-destructive" aria-hidden="true" />
            </Button>
          </div>
          <OtherLocaleText :value="option.label" :locale class="pl-8" />
          <p v-if="optionError(optionIndex)" class="pl-8 text-xs text-destructive">
            {{ optionError(optionIndex) }}
          </p>
        </div>
      </div>

      <p v-if="errors.options" class="text-xs text-destructive">
        {{ errors.options }}
      </p>

      <Button
        v-if="!disabled"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        data-testid="add-option"
        @click="addOption"
      >
        <Plus aria-hidden="true" />
        {{ $t('surveys.actions.add_option') }}
      </Button>
    </div>

    <details
      :open="advancedOpen"
      class="group border-t border-border pt-4"
      data-testid="question-advanced-settings"
      @toggle="onAdvancedToggle"
    >
      <summary
        :class="[
          'flex min-h-11 cursor-pointer items-center justify-between text-xs font-semibold uppercase',
          'tracking-[0.06em] text-muted-foreground select-none hover:text-foreground',
        ]"
      >
        <span class="inline-flex items-center gap-2">
          {{ $t('Papildomi nustatymai') }}
          <span
            v-if="!draft.group_name[locale].trim()"
            class="inline-block size-1.5 bg-destructive"
            :title="$t('Trūksta vertimų')"
            data-testid="advanced-missing"
          >
            <span class="sr-only">{{ $t('Trūksta vertimų') }}</span>
          </span>
        </span>
        <ChevronDown class="size-4 transition-transform group-open:rotate-180" aria-hidden="true" />
      </summary>

      <div class="mt-4 space-y-4">
        <FormFieldWrapper
          :id="`${idPrefix}-group`"
          :label="$t('surveys.fields.group_name')"
          :required="locale === 'lt'"
          :error="errors[`group_name.${locale}`] ?? errors.group_name"
        >
          <Input
            :id="`${idPrefix}-group`"
            v-model="draft.group_name[locale]"
            variant="surface"
            :disabled
          />
          <OtherLocaleText :value="draft.group_name" :locale />
        </FormFieldWrapper>

        <FormFieldWrapper
          :id="`${idPrefix}-title`"
          :label="$t('surveys.fields.title')"
          required
          :hint="$t('surveys.helpers.question_code')"
          :error="errors.title"
        >
          <Input
            :id="`${idPrefix}-title`"
            v-model="draft.title"
            variant="surface"
            class="font-mono"
            :maxlength="QUESTION_CODE_MAX"
            :disabled
            data-testid="question-code-input"
          />
        </FormFieldWrapper>

        <div v-if="typeHasOptions && draft.options.length > 0" class="space-y-2">
          <p class="text-xs font-semibold uppercase tracking-[0.06em] text-muted-foreground">
            {{ $t('surveys.fields.option_code') }}
          </p>
          <p class="text-xs text-muted-foreground">
            {{ $t('surveys.helpers.option_codes') }}
          </p>
          <div class="divide-y divide-border border-y border-border">
            <div
              v-for="(option, optionIndex) in draft.options"
              :key="`${idPrefix}-code-${optionIndex}`"
              class="space-y-1 py-2"
            >
              <div class="flex items-center gap-3">
                <Input
                  :id="`${idPrefix}-option-code-${optionIndex}`"
                  v-model="option.code"
                  variant="surface"
                  size="sm"
                  class="w-28 shrink-0 font-mono"
                  :maxlength="optionCodeMaxLength"
                  :disabled
                  :aria-label="`${$t('surveys.fields.option_code')} ${optionIndex + 1}`"
                  data-testid="option-code-input"
                />
                <span class="min-w-0 flex-1 truncate text-xs text-muted-foreground">
                  {{ option.label[locale] || option.label.lt || `${optionIndex + 1}.` }}
                </span>
              </div>
              <p v-if="errors[`options.${optionIndex}.code`]" class="text-xs text-destructive">
                {{ errors[`options.${optionIndex}.code`] }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </details>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ChevronDown, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import type { SurveyQuestionType } from '@/Types/enums';

import OtherLocaleText from './OtherLocaleText.vue';
import {
  emptyLocalizedText,
  generateAnswerCode,
  hasAdvancedQuestionErrors,
  maxAnswerCodeLength,
  normalizeAnswerCodesForType,
  QUESTION_CODE_MAX,
} from './questionCodes';
import type { QuestionDraft, QuestionTypeOption, SurveyLocale } from './types';

const draft = defineModel<QuestionDraft>({ required: true });

const props = withDefaults(defineProps<{
  locale: SurveyLocale;
  questionTypes: QuestionTypeOption[];
  errors?: Record<string, string>;
  idPrefix?: string;
  disabled?: boolean;
}>(), {
  errors: () => ({}),
  idPrefix: 'question',
});

const advancedOpen = ref(hasAdvancedQuestionErrors(props.errors));

watch(
  () => props.errors,
  (nextErrors) => {
    if (hasAdvancedQuestionErrors(nextErrors)) {
      advancedOpen.value = true;
    }
  },
  { deep: true },
);

function onAdvancedToggle(event: Event): void {
  const details = event.target as HTMLDetailsElement | null;
  if (details) {
    advancedOpen.value = details.open;
  }
}

const typeOptions = computed(() =>
  props.questionTypes.map(type => ({ value: type.value, label: type.label })),
);

const typeHasOptions = computed(() =>
  props.questionTypes.find(type => type.value === draft.value.type)?.hasOptions ?? false,
);

const optionCodeMaxLength = computed(() => maxAnswerCodeLength(draft.value.type));

function onTypeChange(value: string | number | null | undefined): void {
  if (!value) return;
  const nextType = String(value) as SurveyQuestionType;
  draft.value.type = nextType;

  const hasOptions = props.questionTypes.find(type => type.value === nextType)?.hasOptions ?? false;
  if (!hasOptions) {
    return;
  }

  if (draft.value.options.length === 0) {
    const first = generateAnswerCode([], nextType);
    const second = generateAnswerCode([first], nextType);
    draft.value.options.push(
      { code: first, label: emptyLocalizedText() },
      { code: second, label: emptyLocalizedText() },
    );
    return;
  }

  draft.value.options = normalizeAnswerCodesForType(draft.value.options, nextType);
}

function addOption(): void {
  const existing = draft.value.options.map(option => option.code);
  const code = generateAnswerCode(existing, draft.value.type);
  draft.value.options.push({ code, label: emptyLocalizedText() });
}

function removeOption(index: number): void {
  draft.value.options.splice(index, 1);
}

function optionError(optionIndex: number): string | undefined {
  return props.errors[`options.${optionIndex}.label.${props.locale}`]
    ?? props.errors[`options.${optionIndex}.label`]
    ?? props.errors[`options.${optionIndex}.code`];
}
</script>
