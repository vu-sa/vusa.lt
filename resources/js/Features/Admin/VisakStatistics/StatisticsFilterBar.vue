<template>
  <div class="flex flex-wrap items-center gap-2" data-slot="statistics-filters">
    <FacetPopover
      :label="$t('visak.statistics.period')"
      :options="cadenceOptions"
      :selected="[]"
      mode="radio"
      voice="sentence"
      :active="part !== 'whole'"
      content-class="w-64 sm:w-64"
      data-testid="statistics-period-trigger"
    >
      <template #trigger>
        <span class="truncate font-semibold tabular-nums">{{ cadenceLabel }}</span>
        <span v-if="cadenceId">{{ $t(`visak.statistics.part.${part}`) }}</span>
      </template>

      <FacetOptionList
        :options="cadenceOptions"
        :selected="cadenceId ? [cadenceId] : []"
        mode="radio"
        :label="$t('visak.statistics.cadence')"
        data-testid="statistics-cadence-options"
        @toggle="(id) => emit('cadence', id)"
      />
      <div v-if="cadenceId" class="border-t border-border">
        <FacetOptionList
          :options="partOptions"
          :selected="[part]"
          mode="radio"
          :label="$t('visak.statistics.semester')"
          data-testid="statistics-part-options"
          @toggle="(id) => emit('part', id as PeriodPart)"
        />
      </div>
    </FacetPopover>

    <FacetPopover
      v-if="tenants.length > 1"
      :label="$t('forms.fields.tenants')"
      :options="tenantOptions"
      :selected="shownTenantIds"
      :count="filteredTenantIds.length"
      select-all
      draft
      voice="sentence"
      data-testid="statistics-tenants-trigger"
      @apply="(ids) => emit('tenants', ids.map(Number))"
    />

    <FacetPopover
      v-if="types.length > 1"
      :label="$t('visak.statistics.types_filter')"
      :options="typeOptions"
      :selected="shownTypeIds"
      :count="filteredTypeIds.length"
      select-all
      draft
      voice="sentence"
      data-testid="statistics-types-trigger"
      @apply="(ids) => emit('types', ids.map(Number))"
    />

    <Button
      v-if="canClear"
      variant="ghost"
      size="sm"
      voice="sentence"
      data-testid="statistics-clear"
      @click="emit('clear')"
    >
      {{ $t('common.clear') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import FacetOptionList, { type FacetListOption } from '@/Components/Shared/FacetOptionList.vue';
import FacetPopover from '@/Components/Shared/FacetPopover.vue';
import { Button } from '@/Components/ui/button';

export type PeriodPart = 'whole' | 'autumn' | 'spring';

const props = defineProps<{
  cadences: Array<{ id: string; label: string }>;
  cadenceId: string | null;
  part: PeriodPart;
  tenants: Array<{ id: number; shortname: string }>;
  /** Empty means every unit. */
  filteredTenantIds: number[];
  types: Array<{ id: number; title: string }>;
  /** Empty means every type. */
  filteredTypeIds: number[];
  canClear: boolean;
}>();

const emit = defineEmits<{
  part: [part: PeriodPart];
  cadence: [id: string];
  /** Every ticked unit; none and all both mean no filter. */
  tenants: [ids: number[]];
  types: [ids: number[]];
  clear: [];
}>();

const partOptions = computed<FacetListOption[]>(() =>
  (['whole', 'autumn', 'spring'] as const).map((part) => ({
    value: part,
    label: $t(`visak.statistics.part.${part}`),
  })),
);
const cadenceLabel = computed(
  () =>
    props.cadences.find((cadence) => cadence.id === props.cadenceId)?.label ??
    $t('visak.statistics.last_12_months'),
);
const cadenceOptions = computed<FacetListOption[]>(() =>
  props.cadences.map((cadence) => ({ value: cadence.id, label: cadence.label })),
);
const tenantOptions = computed<FacetListOption[]>(() =>
  props.tenants.map((tenant) => ({ value: String(tenant.id), label: tenant.shortname })),
);
const typeOptions = computed<FacetListOption[]>(() =>
  props.types.map((type) => ({ value: String(type.id), label: type.title })),
);

/** No filter means every unit and type, so all of them show ticked. */
const shownTenantIds = computed(() =>
  props.filteredTenantIds.length > 0
    ? props.filteredTenantIds.map(String)
    : tenantOptions.value.map((option) => option.value),
);
const shownTypeIds = computed(() =>
  props.filteredTypeIds.length > 0
    ? props.filteredTypeIds.map(String)
    : typeOptions.value.map((option) => option.value),
);
</script>
