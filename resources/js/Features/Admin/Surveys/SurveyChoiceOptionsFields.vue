<template>
  <div class="space-y-3 border-t border-border pt-4" data-testid="question-options-section">
    <p class="text-xs u-caps text-muted-foreground">
      {{ $t('surveys.fields.options') }}
    </p>

    <div v-if="options.length > 0" class="divide-y divide-border border-y border-border">
      <div
        v-for="(option, optionIndex) in options"
        :key="`${idPrefix}-opt-${optionIndex}`"
        class="space-y-1.5 py-2.5"
        data-testid="question-option-row"
      >
        <div class="flex items-center gap-2">
          <span class="w-6 shrink-0 text-right text-xs text-muted-foreground tabular-nums">
            {{ optionIndex + 1 }}.
          </span>
          <Input
            :id="`${idPrefix}-option-${optionIndex}`"
            :model-value="option.label[locale]"
            @update:model-value="option.label[locale] = String($event)"
            class="flex-1"
            :aria-label="`${$t('surveys.fields.options')} ${optionIndex + 1}`"
            :disabled
            :aria-invalid="Boolean(optionError(optionIndex))"
          />
          <Button
            v-if="!disabled"
            type="button"
            variant="ghost"
            size="icon-lg"
            :aria-label="$t('discussions.poll.remove_option')"
            data-testid="remove-option"
            @click="emit('remove-option', optionIndex)"
          >
            <Trash2
              class="size-4 text-muted-foreground hover:text-destructive"
              aria-hidden="true"
            />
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

    <div class="flex flex-wrap items-center justify-between gap-3">
      <Button
        v-if="!disabled"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        data-testid="add-option"
        @click="emit('add-option')"
      >
        <Plus aria-hidden="true" />
        {{ $t('discussions.poll.add_option') }}
      </Button>

      <div
        v-if="allowsOther"
        class="flex min-h-11 items-center gap-2.5 text-sm font-medium text-foreground"
      >
        <Checkbox
          :id="`${idPrefix}-has-other`"
          :model-value="hasOther"
          :disabled
          data-testid="question-has-other"
          @update:model-value="emit('toggle-other', $event === true)"
        />
        <label :for="`${idPrefix}-has-other`" class="cursor-pointer">
          {{ $t('surveys.fields.has_other') }}
        </label>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Plus, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';

import OtherLocaleText from './OtherLocaleText.vue';
import type { AnswerOption, SurveyLocale } from './types';

const props = defineProps<{
  options: AnswerOption[];
  hasOther: boolean;
  allowsOther: boolean;
  locale: SurveyLocale;
  errors: Record<string, string>;
  idPrefix: string;
  disabled?: boolean;
}>();

const emit = defineEmits<{
  'add-option': [];
  'remove-option': [index: number];
  'toggle-other': [enabled: boolean];
}>();

function optionError(optionIndex: number): string | undefined {
  return (
    props.errors[`options.${optionIndex}.label.${props.locale}`] ??
    props.errors[`options.${optionIndex}.label`] ??
    props.errors[`options.${optionIndex}.code`]
  );
}
</script>
