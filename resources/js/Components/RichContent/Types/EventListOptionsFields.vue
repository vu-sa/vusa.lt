<template>
  <div class="flex flex-col gap-5">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Field>
        <FieldLabel>{{ $t('rich-content.event_list_mode') }}</FieldLabel>
        <FormSegmentedControl
          :model-value="options.mode ?? 'upcoming'"
          :options="modeOptions"
          :label="$t('rich-content.event_list_mode')"
          stack-when-narrow
          @update:model-value="(v) => patchOptions({ mode: v })"
        />
      </Field>
      <Field>
        <FieldLabel>{{ $t('rich-content.style') }}</FieldLabel>
        <FormSegmentedControl
          :model-value="options.style ?? 'cards'"
          :options="styleOptions"
          :label="$t('rich-content.style')"
          @update:model-value="(v) => patchOptions({ style: v })"
        />
      </Field>
    </div>

    <Field v-if="options.mode === 'year'">
      <FieldLabel>{{ $t('rich-content.year') }}</FieldLabel>
      <NumberField
        :model-value="options.year ?? currentYear"
        :min="2000"
        :max="currentYear + 2"
        @update:model-value="patchOptions({ year: $event })"
      />
    </Field>

    <div v-else-if="options.mode === 'range'" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Field>
        <FieldLabel>{{ $t('rich-content.date_from') }}</FieldLabel>
        <DatePicker
          :model-value="options.dateFrom"
          clearable
          @update:model-value="(date) => patchOptions({ dateFrom: toIsoDay(date) ?? '' })"
        />
      </Field>
      <Field>
        <FieldLabel>{{ $t('rich-content.date_to') }}</FieldLabel>
        <DatePicker
          :model-value="options.dateTo"
          clearable
          @update:model-value="(date) => patchOptions({ dateTo: toIsoDay(date) ?? '' })"
        />
      </Field>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Field>
        <FieldLabel>{{ $t('rich-content.event_type') }}</FieldLabel>
        <RCEventTypeSelect
          :model-value="options.eventTypeSlug"
          @update:model-value="(v) => patchOptions({ eventTypeSlug: v })"
        />
      </Field>
      <Field>
        <FieldLabel>{{ $t('rich-content.limit') }}</FieldLabel>
        <NumberField
          :model-value="options.limit ?? 12"
          :min="1"
          :max="24"
          @update:model-value="patchOptions({ limit: $event })"
        />
      </Field>
      <Field>
        <FieldLabel>{{ $t('rich-content.empty_message') }}</FieldLabel>
        <Input
          :model-value="options.emptyMessage"
          type="text"
          :placeholder="$t('rich-content.event_list_empty')"
          @update:model-value="(v) => patchOptions({ emptyMessage: String(v) })"
        />
      </Field>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Field>
        <FieldLabel>{{ $t('rich-content.tenant_scope') }}</FieldLabel>
        <FormSegmentedControl
          :model-value="tenantScopeToggle"
          :options="tenantScopeOptions"
          :label="$t('rich-content.tenant_scope')"
          @update:model-value="onTenantScopeChange"
        />
      </Field>
      <Field>
        <FieldLabel>{{ $t('rich-content.group_by') }}</FieldLabel>
        <FormSegmentedControl
          :model-value="options.groupBy ?? 'none'"
          :options="groupByOptions"
          :label="$t('rich-content.group_by')"
          @update:model-value="(v) => patchOptions({ groupBy: v })"
        />
      </Field>
    </div>

    <template v-if="options.groupBy === 'tenant'">
      <Field>
        <FieldLabel>{{ $t('rich-content.tenant_label_style') }}</FieldLabel>
        <FormSegmentedControl
          :model-value="options.tenantLabelStyle ?? 'full'"
          :options="tenantLabelStyleOptions"
          :label="$t('rich-content.tenant_label_style')"
          @update:model-value="(v) => patchOptions({ tenantLabelStyle: v })"
        />
        <p class="text-xs text-muted-foreground">
          {{ $t('rich-content.tenant_label_style_hint') }}
        </p>
      </Field>

      <Field v-if="(options.tenantLabelStyle ?? 'full') === 'full'">
        <FieldLabel>{{ $t('rich-content.tenant_label_prefix') }}</FieldLabel>
        <Input
          :model-value="options.tenantLabelPrefix"
          type="text"
          placeholder="VU "
          @update:model-value="(v) => patchOptions({ tenantLabelPrefix: String(v) })"
        />
      </Field>
    </template>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
/**
 * `event-list`'s fetch-configuration fields — everything beyond the shared
 * title/subtitle/eyebrow header (`RCSectionOptions`). Shared between `EventListEditor.vue`
 * (the regular side form) and `EventListBlockToolbar.vue`'s full-screen options popover so
 * the two surfaces can't drift apart. Entirely option-driven — there is no author-written
 * `json_content` (see `EventListResolver`).
 */
import { computed } from 'vue';

import FormSegmentedControl, {
  type FormSegmentOption,
} from '@/Components/Patterns/FormSegmentedControl.vue';
import { DatePicker } from '@/Components/ui/date-picker';
import { Field, FieldLabel } from '@/Components/ui/field';
import { Input } from '@/Components/ui/input';
import { NumberField } from '@/Components/ui/number-field';
import type { EventList } from '@/Types/contentParts';
import { toIsoDay } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

import RCEventTypeSelect from '../Editor/RCEventTypeSelect.vue';

const options = defineModel<EventList['options']>('options', { required: true });

const currentYear = new Date().getFullYear();

// Immutable updates throughout this file — see LinkListOptionsFields.vue's identical
// note: `EventListBlockToolbar.vue`'s popover only observes changes through
// defineModel's setter, so a direct nested mutation on `options.value.field` silently
// does nothing there.
function patchOptions(patch: Partial<EventList['options']>): void {
  options.value = { ...options.value, ...patch };
}

const modeOptions = computed<FormSegmentOption<NonNullable<EventList['options']['mode']>>[]>(() => [
  { value: 'upcoming', label: $t('rich-content.event_list_mode_upcoming') },
  { value: 'range', label: $t('rich-content.event_list_mode_range') },
  { value: 'year', label: $t('rich-content.event_list_mode_year') },
]);

const styleOptions = computed<FormSegmentOption<NonNullable<EventList['options']['style']>>[]>(
  () => [
    { value: 'cards', label: $t('rich-content.event_list_style_cards') },
    { value: 'list', label: $t('rich-content.event_list_style_list') },
  ],
);

const tenantScopeOptions = computed<FormSegmentOption<'current' | 'all'>[]>(() => [
  { value: 'current', label: $t('rich-content.tenant_scope_current') },
  { value: 'all', label: entityText('all', 'tenant') },
]);

const groupByOptions = computed<FormSegmentOption<NonNullable<EventList['options']['groupBy']>>[]>(
  () => [
    { value: 'none', label: $t('rich-content.group_by_none') },
    { value: 'tenant', label: $t('rich-content.group_by_tenant') },
  ],
);

const tenantLabelStyleOptions = computed<FormSegmentOption<'full' | 'faculty'>[]>(() => [
  { value: 'full', label: $t('rich-content.tenant_label_style_full') },
  { value: 'faculty', label: $t('rich-content.tenant_label_style_faculty') },
]);

const tenantScopeToggle = computed<'current' | 'all'>(() =>
  options.value.tenantScope === 'all' ? 'all' : 'current',
);

function onTenantScopeChange(value: unknown) {
  patchOptions({ tenantScope: value === 'all' ? 'all' : 'current' });
}
</script>
