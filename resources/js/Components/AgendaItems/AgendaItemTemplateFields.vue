<template>
  <div data-slot="agenda-item-template-fields" class="space-y-5">
    <template v-if="part !== 'groups'">
      <FormFieldWrapper
        v-for="field in identity"
        :id="fieldId(field)"
        :key="field.key"
        :label="field.label"
        :hint="field.help ?? undefined"
        :error="errorFor(field)"
        :required="field.required"
      >
        <FormSegmentedControl
          v-if="field.kind === 'select' && field.options.length <= 5"
          :model-value="model[field.key] ?? ''"
          :options="field.options"
          :label="field.label"
          :test-id-prefix="`template-${field.key}`"
          @update:model-value="(value: string) => set(field.key, value)"
        />
        <NativeSelect
          v-else-if="field.kind === 'select'"
          :id="fieldId(field)"
          :model-value="model[field.key] ?? ''"
          :options="field.options"
          :placeholder="$t('Pasirink')"
          :error="errorFor(field)"
          @update:model-value="(value: string | number | null | undefined) => set(field.key, value)"
        />
        <Input
          v-else-if="field.kind === 'text'"
          :id="fieldId(field)"
          :model-value="model[field.key] ?? ''"
          :maxlength="field.max_length ?? undefined"
          autocomplete="off"
          :class="fieldSurfaceClass"
          @update:model-value="(value: string | number) => set(field.key, value)"
        />
        <Textarea
          v-else
          :id="fieldId(field)"
          :model-value="model[field.key] ?? ''"
          rows="3"
          :maxlength="field.max_length ?? undefined"
          :class="fieldSurfaceClass"
          @update:model-value="(value: string | number) => set(field.key, value)"
        />
      </FormFieldWrapper>
    </template>

    <template v-if="part !== 'identity'">
      <section
        v-for="group in groups"
        :key="group.key"
        :aria-labelledby="`${idPrefix}-group-${group.key}`"
        class="space-y-4"
        data-slot="template-group"
      >
        <h3 :id="`${idPrefix}-group-${group.key}`" class="border-t border-border pt-4 text-xs font-semibold uppercase tracking-wide text-foreground/80">
          {{ $t(`agenda_templates.groups.${group.key}`) }}
        </h3>
        <p
          v-if="group.key === 'student_position' && reasoningExpected"
          class="border-l-2 border-status-attention pl-3 text-sm text-foreground"
          data-testid="template-reasoning-hint"
        >
          {{ $t('agenda_templates.ui.reasoning_hint') }}
        </p>
        <FormFieldWrapper
          v-for="field in group.fields"
          :id="fieldId(field)"
          :key="field.key"
          :label="field.label"
          :hint="field.help ?? undefined"
          :error="errorFor(field)"
          :required="field.required"
        >
          <Textarea
            :id="fieldId(field)"
            :model-value="model[field.key] ?? ''"
            rows="4"
            :maxlength="field.max_length ?? undefined"
            :class="fieldSurfaceClass"
            @update:model-value="(value: string | number) => set(field.key, value)"
          />
        </FormFieldWrapper>
      </section>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { FormSegmentedControl } from '@/Components/Patterns';
import { fieldSurfaceClass } from '@/Components/ui/control';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';

import { templateFieldGroups, type AgendaTemplateData, type AgendaTemplateField, type AgendaTemplateSchema } from './agendaTemplates';

const props = withDefaults(defineProps<{
  schema: AgendaTemplateSchema;
  /** Server errors keyed like the request: `template_data.full_name`. */
  errors?: Partial<Record<string, string>>;
  errorPrefix?: string;
  idPrefix?: string;
  /** Students voted against or abstained, so the reasoning is what the record is for. */
  reasoningExpected?: boolean;
  /** Render only the identifying fields or only the grouped ones, for sheets that interleave other fields. */
  part?: 'all' | 'identity' | 'groups';
}>(), {
  errors: () => ({}),
  errorPrefix: 'template_data',
  idPrefix: 'agenda-template',
  reasoningExpected: false,
  part: 'all',
});

const model = defineModel<AgendaTemplateData>({ required: true });

const layout = computed(() => templateFieldGroups(props.schema));
const identity = computed(() => layout.value.identity);
const groups = computed(() => layout.value.groups);

const fieldId = (field: AgendaTemplateField) => `${props.idPrefix}-${field.key}`;
const errorFor = (field: AgendaTemplateField) => props.errors[`${props.errorPrefix}.${field.key}`];

const set = (key: string, value: string | number | null | undefined) => {
  const text = value === null || value === undefined ? '' : String(value);
  model.value = { ...model.value, [key]: text === '' ? null : text };
};
</script>
