<template>
  <div class="overflow-hidden u-panel" data-testid="relationship-passes">
    <div class="border-b border-border px-4 py-3">
      <p class="text-sm font-semibold text-foreground">
        {{ $t('pending_agenda.passes') }}
      </p>
      <p class="mt-0.5 text-xs text-pretty text-muted-foreground">
        {{ $t('pending_agenda.passes_hint', { from, to }) }}
      </p>
    </div>
    <div
      v-for="template in templates"
      :key="template.key"
      class="border-b border-border last:border-b-0"
    >
      <FormCheckboxRow
        :model-value="template.key in rules"
        :label="template.label"
        :data-testid="`relationship-passes-${template.key}`"
        @update:model-value="toggleTemplate(template.key, $event === true)"
      />
      <fieldset v-if="template.filter && template.key in rules" class="px-4 pb-4">
        <legend class="pt-3 pb-2 text-xs text-muted-foreground">
          {{ template.filter.label }}. {{ $t('pending_agenda.passes_all') }}
        </legend>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="option in template.filter.options"
            :key="option.value"
            type="button"
            :aria-pressed="isPicked(template, option.value)"
            :class="[
              controlVariants({
                size: 'sm',
                active: isPicked(template, option.value),
                voice: 'sentence',
              }),
              'pointer-coarse:min-h-11',
            ]"
            @click="toggleOption(template, option.value)"
          >
            <Check v-if="isPicked(template, option.value)" class="size-3.5" aria-hidden="true" />
            {{ option.label }}
          </button>
        </div>
      </fieldset>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Check } from '@lucide/vue';
import { computed } from 'vue';

import { FormCheckboxRow } from '@/Components/Patterns';
import { controlVariants } from '@/Components/ui/control';

import type { PassRules, PassTemplateOption } from './types';

/** Which accepted agenda items the seen body passes on to the body that sees it. */
defineProps<{
  templates: PassTemplateOption[];
  from: string;
  to: string;
}>();

const model = defineModel<PassRules | null>({ required: true });
const rules = computed<PassRules>(() => model.value ?? {});

const picked = (template: PassTemplateOption) =>
  template.filter ? (rules.value[template.key]?.[template.filter.key] ?? []) : [];
const isPicked = (template: PassTemplateOption, value: string) => picked(template).includes(value);

const toggleTemplate = (key: string, on: boolean) => {
  const next = Object.fromEntries(
    Object.entries(rules.value).filter(([template]) => template !== key),
  );
  if (on) next[key] = {};
  model.value = Object.keys(next).length ? next : null;
};

const toggleOption = (template: PassTemplateOption, value: string) => {
  if (!template.filter) return;
  const values = isPicked(template, value)
    ? picked(template).filter((current) => current !== value)
    : [...picked(template), value];
  model.value = {
    ...rules.value,
    [template.key]: values.length ? { [template.filter.key]: values } : {},
  };
};
</script>
