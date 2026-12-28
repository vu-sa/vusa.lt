<template>
  <div data-slot="agenda-item-template-fields" class="space-y-5">
    <FormFieldWrapper
      v-for="field in identity"
      :id="fieldId(field)"
      :key="field.key"
      :label="field.label"
      :hint="field.help ?? undefined"
      :error="errorFor(field)"
      :required="field.required"
    >
      <AgendaTemplateFieldInput
        :id="fieldId(field)"
        :model-value="model[field.key] ?? null"
        :field
        :error="errorFor(field)"
        @update:model-value="(value: string | null) => set(field.key, value)"
      />
    </FormFieldWrapper>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';

import AgendaTemplateFieldInput from './AgendaTemplateFieldInput.vue';
import {
  templateFieldGroups,
  type AgendaTemplateData,
  type AgendaTemplateField,
  type AgendaTemplateSchema,
} from './agendaTemplates';

const props = withDefaults(
  defineProps<{
    schema: AgendaTemplateSchema;
    /** Server errors keyed like the request: `template_data.full_name`. */
    errors?: Partial<Record<string, string>>;
    errorPrefix?: string;
    idPrefix?: string;
  }>(),
  {
    errors: () => ({}),
    errorPrefix: 'template_data',
    idPrefix: 'agenda-template',
  },
);

const model = defineModel<AgendaTemplateData>({ required: true });

/** The grouped texts are written on the item's own page. */
const identity = computed(() => templateFieldGroups(props.schema).identity);

const fieldId = (field: AgendaTemplateField) => `${props.idPrefix}-${field.key}`;
const errorFor = (field: AgendaTemplateField) => props.errors[`${props.errorPrefix}.${field.key}`];

const set = (key: string, value: string | null) => {
  model.value = { ...model.value, [key]: value };
};
</script>
