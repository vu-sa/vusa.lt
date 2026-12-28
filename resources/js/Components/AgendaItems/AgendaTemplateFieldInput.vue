<template>
  <NativeSelect
    v-if="field.kind === 'select'"
    :id
    v-model="value"
    :options="field.options"
    :placeholder="$t('Pasirink')"
    :error
  />
  <Input
    v-else-if="field.kind === 'text'"
    :id
    v-model="value"
    :placeholder="field.example ?? undefined"
    :maxlength="field.max_length ?? undefined"
    autocomplete="off"
  />
  <Textarea
    v-else
    :id
    v-model="value"
    :placeholder="field.example ?? undefined"
    :rows="field.group ? 4 : 3"
    :maxlength="field.max_length ?? undefined"
  />
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';

import type { AgendaTemplateField } from './agendaTemplates';

/** The one place that maps a template field's kind to a control; a new kind is added here. */
defineProps<{
  id: string;
  field: AgendaTemplateField;
  error?: string;
}>();

const model = defineModel<string | null>({ required: true });

const value = computed<string | number>({
  get: () => model.value ?? '',
  set: (next) => {
    model.value = next === '' || next === null || next === undefined ? null : String(next);
  },
});
</script>
