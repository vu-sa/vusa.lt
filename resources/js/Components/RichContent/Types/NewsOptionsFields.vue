<template>
  <div class="flex flex-col gap-4">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Field>
        <FieldLabel>{{ $t('rich-content.topic_alias') }}</FieldLabel>
        <RCTopicAliasSelect
          :model-value="options?.topicAlias"
          @update:model-value="(value) => patchOptions({ topicAlias: value })"
        />
      </Field>
      <Field>
        <FieldLabel>{{ $t('rich-content.tag_alias') }}</FieldLabel>
        <RCTagAliasSelect
          :model-value="options?.tagAlias"
          @update:model-value="(value) => patchOptions({ tagAlias: value })"
        />
      </Field>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Field>
        <FieldLabel>{{ $t('rich-content.limit') }}</FieldLabel>
        <NumberField
          :model-value="options?.limit ?? 4"
          :min="1"
          :max="4"
          @update:model-value="patchOptions({ limit: $event })"
        />
      </Field>
    </div>

    <Field>
      <FieldLabel>{{ $t('rich-content.tenant_scope') }}</FieldLabel>
      <FormSegmentedControl
        :model-value="tenantScopeMode"
        :options="tenantScopeOptions"
        :label="$t('rich-content.tenant_scope')"
        stack-when-narrow
        @update:model-value="onTenantScopeChange"
      />
      <RCTenantMultiSelect
        v-if="tenantScopeMode === 'selected'"
        :model-value="selectedTenantScope"
        class="mt-2"
        @update:model-value="(value) => patchOptions({ tenantScope: value })"
      />
    </Field>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import FormSegmentedControl, {
  type FormSegmentOption,
} from '@/Components/Patterns/FormSegmentedControl.vue';
import { Field, FieldLabel } from '@/Components/ui/field';
import { NumberField } from '@/Components/ui/number-field';
import type { News } from '@/Types/contentParts';
import { entityText } from '@/Utils/entityText';

import RCTagAliasSelect from '../Editor/RCTagAliasSelect.vue';
import RCTenantMultiSelect from '../Editor/RCTenantMultiSelect.vue';
import RCTopicAliasSelect from '../Editor/RCTopicAliasSelect.vue';

const options = defineModel<News['options']>({ required: true });

const tenantScopeOptions = computed<FormSegmentOption<'current' | 'all' | 'selected'>[]>(() => [
  { value: 'current', label: $t('rich-content.tenant_scope_current') },
  { value: 'all', label: entityText('all', 'tenant') },
  { value: 'selected', label: $t('rich-content.tenant_scope_selected') },
]);

const tenantScopeMode = computed<'current' | 'all' | 'selected'>(() => {
  const scope = options.value?.tenantScope;

  return Array.isArray(scope) ? 'selected' : (scope ?? 'current');
});
const selectedTenantScope = computed<number[]>(() =>
  Array.isArray(options.value?.tenantScope) ? options.value.tenantScope : [],
);

function patchOptions(patch: Partial<NonNullable<News['options']>>): void {
  options.value = { ...(options.value ?? {}), ...patch };
}

function onTenantScopeChange(value: unknown): void {
  if (value === 'current' || value === 'all') {
    patchOptions({ tenantScope: value });
  } else if (value === 'selected') {
    patchOptions({ tenantScope: selectedTenantScope.value });
  }
}
</script>
