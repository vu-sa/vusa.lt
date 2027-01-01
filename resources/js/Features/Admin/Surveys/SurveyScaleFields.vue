<template>
  <div class="space-y-5 border-t border-border pt-4" data-testid="question-scale-section">
    <div v-if="hasRows" class="space-y-3" data-testid="question-rows-section">
      <p class="text-xs u-caps text-muted-foreground">
        {{ $t('surveys.fields.rows') }}
      </p>

      <div v-if="rows.length > 0" class="divide-y divide-border border-y border-border">
        <div
          v-for="(row, rowIndex) in rows"
          :key="`${idPrefix}-row-${rowIndex}`"
          class="space-y-1.5 py-2.5"
          data-testid="question-row-item"
        >
          <div class="flex items-center gap-2">
            <span class="w-6 shrink-0 text-right text-xs text-muted-foreground tabular-nums">
              {{ rowIndex + 1 }}.
            </span>
            <Input
              :id="`${idPrefix}-row-${rowIndex}`"
              :model-value="row.label[locale]"
              @update:model-value="row.label[locale] = String($event)"
              class="flex-1"
              :aria-label="`${$t('surveys.fields.rows')} ${rowIndex + 1}`"
              :disabled
              :aria-invalid="Boolean(rowError(rowIndex))"
            />
            <Button
              v-if="!disabled"
              type="button"
              variant="ghost"
              size="icon-lg"
              :aria-label="$t('surveys.actions.remove_row')"
              data-testid="remove-row"
              @click="emit('remove-row', rowIndex)"
            >
              <Trash2
                class="size-4 text-muted-foreground hover:text-destructive"
                aria-hidden="true"
              />
            </Button>
          </div>
          <OtherLocaleText :value="row.label" :locale class="pl-8" />
          <p v-if="rowError(rowIndex)" class="pl-8 text-xs text-destructive">
            {{ rowError(rowIndex) }}
          </p>
        </div>
      </div>

      <p v-if="errors.rows" class="text-xs text-destructive">
        {{ errors.rows }}
      </p>

      <Button
        v-if="!disabled"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        data-testid="add-row"
        @click="emit('add-row')"
      >
        <Plus aria-hidden="true" />
        {{ $t('surveys.actions.add_row') }}
      </Button>
    </div>

    <div class="space-y-3">
      <FormFieldWrapper :id="`${idPrefix}-scale-preset`" :label="$t('surveys.fields.scale')">
        <NativeSelect
          :id="`${idPrefix}-scale-preset`"
          :model-value="selectedPresetValue"
          :options="presetOptions"
          :disabled
          data-testid="scale-preset-select"
          @update:model-value="onPresetPick"
        />
      </FormFieldWrapper>

      <RecordAlert v-if="pendingPreset" tone="attention" data-testid="scale-replace-confirm">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
          <span>{{
            $t('surveys.editor.scale_replace_confirm', { name: pendingPreset.label })
          }}</span>
          <div class="flex items-center gap-2">
            <Button
              type="button"
              variant="ghost"
              size="sm"
              voice="sentence"
              @click="pendingPreset = null"
            >
              {{ $t('common.cancel') }}
            </Button>
            <Button
              type="button"
              variant="outline"
              size="sm"
              voice="sentence"
              data-testid="confirm-scale-replace"
              @click="confirmPresetReplace"
            >
              {{ $t('surveys.actions.replace') }}
            </Button>
          </div>
        </div>
      </RecordAlert>

      <p class="text-xs u-caps text-muted-foreground">
        {{ $t('surveys.fields.scale_points') }}
      </p>

      <div class="divide-y divide-border border-y border-border">
        <div
          v-for="(point, pointIndex) in numericPoints"
          :key="`${idPrefix}-point-${pointIndex}`"
          class="space-y-1.5 py-2.5"
          data-testid="scale-point-row"
        >
          <div class="flex items-center gap-2">
            <span
              class="w-6 shrink-0 text-right font-mono text-xs text-muted-foreground tabular-nums"
            >
              {{ point.code }}.
            </span>
            <Input
              :id="`${idPrefix}-option-${pointIndex}`"
              :model-value="point.label[locale]"
              @update:model-value="point.label[locale] = String($event)"
              class="flex-1"
              :aria-label="`${$t('surveys.fields.scale_points')} ${point.code}`"
              :disabled
              :aria-invalid="Boolean(optionError(pointIndex))"
            />
            <Button
              v-if="!disabled && numericPoints.length > 2"
              type="button"
              variant="ghost"
              size="icon-lg"
              :aria-label="$t('surveys.actions.remove_point')"
              data-testid="remove-scale-point"
              @click="emit('remove-point', pointIndex)"
            >
              <Trash2
                class="size-4 text-muted-foreground hover:text-destructive"
                aria-hidden="true"
              />
            </Button>
          </div>
          <OtherLocaleText :value="point.label" :locale class="pl-8" />
          <p v-if="optionError(pointIndex)" class="pl-8 text-xs text-destructive">
            {{ optionError(pointIndex) }}
          </p>
        </div>
      </div>

      <p v-if="errors.options" class="text-xs text-destructive">
        {{ errors.options }}
      </p>

      <div class="flex flex-wrap items-center justify-between gap-3">
        <Button
          v-if="!disabled && numericPoints.length < 10"
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          data-testid="add-scale-point"
          @click="emit('add-point')"
        >
          <Plus aria-hidden="true" />
          {{ $t('surveys.actions.add_point') }}
        </Button>

        <div class="flex min-h-11 items-center gap-2.5 text-sm font-medium text-foreground">
          <Checkbox
            :id="`${idPrefix}-no-opinion`"
            :model-value="hasNoOpinion"
            :disabled
            data-testid="scale-no-opinion"
            @update:model-value="emit('toggle-no-opinion', $event === true)"
          />
          <label :for="`${idPrefix}-no-opinion`" class="cursor-pointer">
            {{ $t('surveys.fields.no_opinion') }}
          </label>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Plus, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';

import OtherLocaleText from './OtherLocaleText.vue';
import { NO_OPINION_CODE } from './questionCodes';
import type { AnswerOption, ScalePreset, SurveyLocale, SurveyScaleOptions } from './types';

const props = defineProps<{
  options: AnswerOption[];
  rows: AnswerOption[];
  hasRows: boolean;
  scales: SurveyScaleOptions;
  locale: SurveyLocale;
  errors: Record<string, string>;
  idPrefix: string;
  disabled?: boolean;
}>();

const emit = defineEmits<{
  'apply-preset': [preset: ScalePreset];
  'add-point': [];
  'remove-point': [index: number];
  'toggle-no-opinion': [enabled: boolean];
  'add-row': [];
  'remove-row': [index: number];
}>();

const pendingPreset = ref<ScalePreset | null>(null);

const hasNoOpinion = computed(() => props.options.at(-1)?.code === NO_OPINION_CODE);
const numericPoints = computed(() =>
  hasNoOpinion.value ? props.options.slice(0, -1) : props.options,
);

function matchesPreset(points: AnswerOption[], preset: ScalePreset): boolean {
  if (points.length !== preset.points.length) {
    return false;
  }
  return points.every((point, index) => {
    const target = preset.points[index]!;
    return (
      point.label.lt.trim() === target.label.lt.trim() &&
      point.label.en.trim() === target.label.en.trim()
    );
  });
}

const matchedPreset = computed(
  () => props.scales.scales.find((preset) => matchesPreset(numericPoints.value, preset)) ?? null,
);

const selectedPresetValue = computed(
  () => pendingPreset.value?.value ?? matchedPreset.value?.value ?? 'custom',
);

const presetOptions = computed(() => [
  ...props.scales.scales.map((preset) => ({ value: preset.value, label: preset.label })),
  { value: 'custom', label: $t('surveys.editor.custom_scale') },
]);

function onPresetPick(value: string | number | null | undefined): void {
  const preset = props.scales.scales.find((item) => item.value === String(value));
  if (!preset) {
    pendingPreset.value = null;
    return;
  }
  const hasCustomEdits =
    !matchedPreset.value &&
    numericPoints.value.some(
      (point) => point.label.lt.trim() !== '' || point.label.en.trim() !== '',
    );
  if (hasCustomEdits) {
    pendingPreset.value = preset;
    return;
  }
  pendingPreset.value = null;
  emit('apply-preset', preset);
}

function confirmPresetReplace(): void {
  if (!pendingPreset.value) {
    return;
  }
  const chosen = pendingPreset.value;
  pendingPreset.value = null;
  emit('apply-preset', chosen);
}

function optionError(optionIndex: number): string | undefined {
  return (
    props.errors[`options.${optionIndex}.label.${props.locale}`] ??
    props.errors[`options.${optionIndex}.label`]
  );
}

function rowError(rowIndex: number): string | undefined {
  return (
    props.errors[`rows.${rowIndex}.label.${props.locale}`] ??
    props.errors[`rows.${rowIndex}.label`] ??
    props.errors[`rows.${rowIndex}.code`]
  );
}
</script>
