<template>
  <div data-slot="cadence-row-form" class="space-y-4">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-4">
      <FormFieldWrapper
        v-for="side in SIDES"
        :id="`${uid}-${side}`"
        :key="side"
        :label="$t(`cadences.fields.${side}_date`)"
        :error="errors[`${side}_date`]"
      >
        <DatePicker
          :id="`${uid}-${side}`"
          :model-value="draft[`${side}_date`]"
          @update:model-value="(date) => (draft[`${side}_date`] = toIsoDay(date) ?? '')"
        />
      </FormFieldWrapper>
    </div>

    <div class="flex items-center justify-end gap-3">
      <Button type="button" variant="ghost" :disabled="processing" @click="emit('cancel')">
        {{ $t('common.cancel') }}
      </Button>
      <Button
        type="button"
        variant="brand"
        :disabled="!isComplete || processing"
        @click="emit('save', { ...draft })"
      >
        {{ $t('common.save') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, reactive, useId, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Button } from '@/Components/ui/button';
import { DatePicker } from '@/Components/ui/date-picker';
import { toIsoDay } from '@/Utils/dateTime';

const SIDES = ['start', 'end'] as const;

export interface CadenceDraft {
  start_date: string;
  end_date: string;
}

const props = withDefaults(
  defineProps<{
    modelValue?: CadenceDraft | null;
    processing?: boolean;
    errors?: Record<string, string>;
  }>(),
  {
    modelValue: null,
    processing: false,
    errors: () => ({}),
  },
);

const emit = defineEmits<{
  save: [value: CadenceDraft];
  cancel: [];
}>();

const uid = useId();
const draft = reactive<CadenceDraft>({ start_date: '', end_date: '' });

watch(
  () => props.modelValue,
  (next) => {
    draft.start_date = next?.start_date ?? '';
    draft.end_date = next?.end_date ?? '';
  },
  { immediate: true },
);

const isComplete = computed(
  () => Boolean(draft.start_date && draft.end_date) && draft.end_date > draft.start_date,
);
</script>
