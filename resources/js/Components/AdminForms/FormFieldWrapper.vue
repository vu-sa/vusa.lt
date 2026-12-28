<template>
  <div class="flex flex-col gap-2" data-slot="form-field">
    <div
      :class="[
        'flex justify-between gap-2',
        $slots['label-end'] ? 'items-center' : 'items-baseline',
      ]"
    >
      <Label
        :id="labelId"
        :for="id"
        :class="
          cn('flex items-center gap-1.5 text-sm font-(--label-weight) text-foreground', labelClass)
        "
      >
        {{ label }}
        <span v-if="required" class="text-destructive">*</span>
        <!-- Validation status indicators -->
        <span
          v-if="validating"
          class="ml-1 inline-flex items-center"
          role="status"
          aria-live="polite"
          :aria-label="$t('validation.validating')"
        >
          <Spinner class="h-3 w-3 text-muted-foreground" aria-hidden="true" />
        </span>
        <span
          v-else-if="valid"
          class="ml-1 text-status-success"
          role="status"
          aria-live="polite"
          :aria-label="$t('validation.valid')"
        >
          <CheckCircle2 class="size-3.5" aria-hidden="true" />
        </span>
        <span
          v-else-if="invalid"
          class="ml-1 text-destructive"
          role="status"
          aria-live="polite"
          :aria-label="$t('validation.invalid')"
        >
          <AlertCircle class="size-3.5" aria-hidden="true" />
        </span>
      </Label>
      <!-- A control over this field alone, e.g. its LT | EN switch. -->
      <slot name="label-end" />
      <span
        v-if="charCount !== undefined"
        class="text-2xs font-bold tabular-nums"
        :class="charCountClass"
      >
        {{ charCount }}<span v-if="maxLength">/{{ maxLength }}</span>
      </span>
    </div>

    <slot :control-attrs />

    <p v-if="hint" :id="hintId" class="text-xs leading-snug text-pretty text-muted-foreground">
      {{ hint }}
    </p>
    <p v-if="error" :id="errorId" class="text-xs text-destructive">
      {{ error }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { AlertCircle, CheckCircle2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, useId } from 'vue';

import { Label } from '@/Components/ui/label';
import Spinner from '@/Components/ui/spinner/Spinner.vue';
import { provideFieldLabel } from '@/Composables/useFieldLabel';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{
  id: string;
  label: string;
  labelClass?: string;
  required?: boolean;
  /** One line under the field — never hover-only (.ai/rules/admin-forms.md). */
  hint?: string;
  error?: string;
  charCount?: number;
  maxLength?: number;
  // Precognition validation states
  validating?: boolean;
  valid?: boolean;
  invalid?: boolean;
}>();

const uid = useId();
const labelId = computed(() => `${uid}-label`);
provideFieldLabel(labelId);

const hintId = computed(() => `${props.id}-hint`);
const errorId = computed(() => `${props.id}-error`);
const controlAttrs = computed(() => ({
  'aria-describedby':
    [props.hint && hintId.value, props.error && errorId.value].filter(Boolean).join(' ') ||
    undefined,
  'aria-invalid': props.error || props.invalid ? true : undefined,
}));

const charCountClass = computed(() => {
  if (props.charCount === undefined || props.maxLength === undefined) {
    return 'text-muted-foreground';
  }

  const ratio = props.charCount / props.maxLength;

  if (ratio > 1) {
    return 'text-destructive font-medium';
  }
  if (ratio >= 0.8) {
    return 'text-status-attention';
  }
  if (ratio >= 0.5) {
    return 'text-status-success';
  }
  return 'text-muted-foreground';
});
</script>
