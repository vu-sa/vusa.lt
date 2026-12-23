<template>
  <!-- Two columns only where both full dates fit beside their buttons. -->
  <div class="grid gap-3 @min-[30rem]/dates:grid-cols-2">
    <div class="min-w-0 space-y-1">
      <Label :for="`add-start-${idPrefix}`" class="text-xs text-muted-foreground">{{ $t('forms.fields.duty_start_date') }}</Label>
      <DatePicker
        :id="`add-start-${idPrefix}`"
        size="sm"
        :model-value="startDate"
        :locale
        :aria-invalid="invalid"
        @update:model-value="date => emit('update:startDate', iso(date))"
      />
    </div>
    <div class="min-w-0 space-y-1">
      <Label :for="`add-end-${idPrefix}`" class="text-xs text-muted-foreground">{{ $t('forms.fields.duty_end_date') }}</Label>
      <DatePicker
        :id="`add-end-${idPrefix}`"
        size="sm"
        :model-value="endDate"
        :locale
        :aria-invalid="invalid"
        clearable
        @update:model-value="date => emit('update:endDate', iso(date) ?? null)"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { DatePicker } from '@/Components/ui/date-picker';
import { Label } from '@/Components/ui/label';

defineProps<{
  idPrefix: string;
  startDate?: string;
  endDate?: string | null;
  invalid?: boolean;
}>();

const emit = defineEmits<{
  'update:startDate': [value: string | undefined];
  'update:endDate': [value: string | null];
}>();

const locale = computed(() => usePage().props.app?.locale);
// The picker speaks UTC-noon Dates.
const iso = (date?: Date) => date?.toISOString().slice(0, 10);
</script>
