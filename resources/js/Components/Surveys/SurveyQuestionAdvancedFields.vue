<template>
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
      <span>{{ $t('Papildomi nustatymai') }}</span>
      <ChevronDown class="size-4 transition-transform group-open:rotate-180" aria-hidden="true" />
    </summary>

    <div class="mt-4 space-y-4">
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

      <div v-if="showOptionCodes && draft.options.length > 0" class="space-y-2">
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
                :model-value="option.code"
                variant="surface"
                size="sm"
                class="w-28 shrink-0 font-mono"
                :maxlength="optionCodeMaxLength"
                :disabled
                :aria-label="`${$t('surveys.fields.option_code')} ${optionIndex + 1}`"
                data-testid="option-code-input"
                @change="retypeCode(draft.options, optionIndex, $event)"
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

      <div v-if="showRowCodes && draft.rows.length > 0" class="space-y-2">
        <p class="text-xs font-semibold uppercase tracking-[0.06em] text-muted-foreground">
          {{ $t('surveys.fields.row_code') }}
        </p>
        <p class="text-xs text-muted-foreground">
          {{ $t('surveys.helpers.row_codes') }}
        </p>
        <div class="divide-y divide-border border-y border-border">
          <div
            v-for="(row, rowIndex) in draft.rows"
            :key="`${idPrefix}-row-code-${rowIndex}`"
            class="space-y-1 py-2"
          >
            <div class="flex items-center gap-3">
              <Input
                :id="`${idPrefix}-row-code-${rowIndex}`"
                :model-value="row.code"
                variant="surface"
                size="sm"
                class="w-28 shrink-0 font-mono"
                :maxlength="ROW_CODE_MAX"
                :disabled
                :aria-label="`${$t('surveys.fields.row_code')} ${rowIndex + 1}`"
                data-testid="row-code-input"
                @change="retypeCode(draft.rows, rowIndex, $event)"
              />
              <span class="min-w-0 flex-1 truncate text-xs text-muted-foreground">
                {{ row.label[locale] || row.label.lt || `${rowIndex + 1}.` }}
              </span>
            </div>
            <p v-if="errors[`rows.${rowIndex}.code`]" class="text-xs text-destructive">
              {{ errors[`rows.${rowIndex}.code`] }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </details>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ChevronDown } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Input } from '@/Components/ui/input';

import {
  hasAdvancedQuestionErrors,
  maxAnswerCodeLength,
  QUESTION_CODE_MAX,
  ROW_CODE_MAX,
} from './questionCodes';
import type { AnswerOption, QuestionDraft, SurveyLocale } from './types';

const draft = defineModel<QuestionDraft>({ required: true });

const props = defineProps<{
  locale: SurveyLocale;
  showOptionCodes: boolean;
  showRowCodes: boolean;
  hasScale: boolean;
  errors: Record<string, string>;
  idPrefix: string;
  disabled?: boolean;
}>();

const optionCodeMaxLength = computed(() => maxAnswerCodeLength(draft.value.type));
const advancedOpen = ref(hasAdvancedQuestionErrors(props.errors, props.hasScale));

watch(
  () => props.errors,
  (nextErrors) => {
    if (hasAdvancedQuestionErrors(nextErrors, props.hasScale)) {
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

/** Conditions follow a code, so one that another answer already has is put back. */
function retypeCode(items: AnswerOption[], index: number, event: Event): void {
  const input = event.target as HTMLInputElement;
  const item = items[index]!;
  const code = input.value.trim();

  if (items.some((other, position) => position !== index && other.code.toLowerCase() === code.toLowerCase())) {
    input.value = item.code;
    return;
  }
  item.code = code;
}
</script>
