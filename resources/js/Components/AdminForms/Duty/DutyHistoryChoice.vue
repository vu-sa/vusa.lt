<template>
  <div class="space-y-6">
    <FormFieldWrapper
      id="duty-history"
      :label="$t('dutiables.split.question')"
      required
      :hint
      :error="errors.history"
    >
      <FormSegmentedControl
        id="duty-history"
        v-model="history"
        :options
        :label="$t('dutiables.split.question')"
        test-id-prefix="duty-history"
      />
    </FormFieldWrapper>
    <FormFieldWrapper
      v-if="history === 'split'"
      id="duty-effective-on"
      :label="$t('Nuo')"
      required
      :error="errors.effective_on"
    >
      <DatePicker
        :model-value="effectiveOn"
        @update:model-value="(value?: Date) => (effectiveOn = value ? formatDate(value) : '')"
      />
    </FormFieldWrapper>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import FormSegmentedControl, {
  type FormSegmentOption,
} from '@/Components/Patterns/FormSegmentedControl.vue';
import { DatePicker } from '@/Components/ui/date-picker';
import { formatDate } from '@/Utils/dateTime';

/** Empty until chosen. */
export type DutyHistoryMove = '' | 'move' | 'split';

/** Asked when a duty with past members changes institution: a correction moves them, a reorganisation must not. */
defineProps<{ errors: { history?: string; effective_on?: string } }>();

const history = defineModel<DutyHistoryMove>('history', { required: true });
const effectiveOn = defineModel<string>('effectiveOn', { required: true });

const options = computed<FormSegmentOption<DutyHistoryMove>[]>(() => [
  { value: 'move', label: $t('dutiables.split.move') },
  { value: 'split', label: $t('dutiables.split.reorganised') },
]);

const hint = computed(() => {
  if (history.value === '') {
    return undefined;
  }

  return history.value === 'move'
    ? $t('dutiables.split.move_hint')
    : $t('dutiables.split.split_hint');
});
</script>
