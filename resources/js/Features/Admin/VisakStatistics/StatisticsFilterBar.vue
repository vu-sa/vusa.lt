<template>
  <!-- The index pages' filter vocabulary, kept open: three filters fit, and hiding them would hide which period the numbers are for. -->
  <div class="flex flex-wrap items-center gap-2 border-y border-border py-3" data-slot="statistics-filters">
    <CollectionQuickFilters :filters="partFilters" @toggle="id => emit('part', id as PeriodPart)" />

    <span class="mx-1 hidden h-6 w-px bg-border sm:block" aria-hidden="true" />

    <FacetPopover
      :label="$t('visak.statistics.cadence')"
      :options="cadenceOptions"
      :selected="cadenceId ? [cadenceId] : []"
      mode="radio"
      voice="sentence"
      :active="false"
      content-class="w-64 sm:w-64"
      data-testid="statistics-cadence-trigger"
      @toggle="id => emit('cadence', id)"
    >
      <template #trigger>
        <span class="text-muted-foreground">{{ $t('visak.statistics.cadence') }}</span>
        <span class="font-semibold tabular-nums">{{ cadenceLabel }}</span>
      </template>
    </FacetPopover>

    <FacetPopover
      v-if="tenants.length > 1"
      :label="$t('Padaliniai')"
      :options="tenantOptions"
      :selected="shownTenantIds"
      :count="filteredTenantIds.length"
      select-all
      voice="sentence"
      data-testid="statistics-tenants-trigger"
      @toggle="id => emit('toggleTenant', Number(id))"
      @select-all="emit('allTenants')"
    />

    <FacetPopover
      v-if="types.length > 1"
      :label="$t('visak.statistics.types_filter')"
      :options="typeOptions"
      :selected="shownTypeIds"
      :count="filteredTypeIds.length"
      select-all
      voice="sentence"
      data-testid="statistics-types-trigger"
      @toggle="id => emit('toggleType', Number(id))"
      @select-all="emit('allTypes')"
    />

    <Button
      v-if="canClear"
      variant="ghost"
      size="sm"
      voice="sentence"
      class="sm:ml-auto"
      data-testid="statistics-clear"
      @click="emit('clear')"
    >
      {{ $t('Išvalyti visus') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionQuickFilters from '@/Components/Collection/CollectionQuickFilters.vue';
import type { CollectionQuickFilter } from '@/Components/Collection/types';
import type { FacetListOption } from '@/Components/Shared/FacetOptionList.vue';
import FacetPopover from '@/Components/Shared/FacetPopover.vue';
import { Button } from '@/Components/ui/button';

export type PeriodPart = 'whole' | 'autumn' | 'spring';

const props = defineProps<{
  cadences: Array<{ id: string; label: string }>;
  cadenceId: string | null;
  part: PeriodPart;
  tenants: Array<{ id: number; shortname: string }>;
  /** Empty means every unit, as on the index pages: nothing ticked is no filter. */
  filteredTenantIds: number[];
  types: Array<{ id: number; title: string }>;
  /** Empty means every type. */
  filteredTypeIds: number[];
  canClear: boolean;
}>();

const emit = defineEmits<{
  part: [part: PeriodPart];
  cadence: [id: string];
  toggleTenant: [id: number];
  toggleType: [id: number];
  allTenants: [];
  allTypes: [];
  clear: [];
}>();

const partFilters = computed<CollectionQuickFilter[]>(() => (['whole', 'autumn', 'spring'] as const).map(part => ({
  id: part,
  label: $t(`visak.statistics.part.${part}`),
  active: props.part === part,
})));

const cadenceLabel = computed(() => props.cadences.find(cadence => cadence.id === props.cadenceId)?.label ?? $t('visak.statistics.last_12_months'));

const cadenceOptions = computed<FacetListOption[]>(() => props.cadences.map(cadence => ({ value: cadence.id, label: cadence.label })));

const tenantOptions = computed<FacetListOption[]>(() => props.tenants.map(tenant => ({ value: String(tenant.id), label: tenant.shortname })));

const typeOptions = computed<FacetListOption[]>(() => props.types.map(type => ({ value: String(type.id), label: type.title })));

/** No filter means every unit and type, so all of them show ticked and unticking one narrows. */
const shownTenantIds = computed(() => (props.filteredTenantIds.length > 0 ? props.filteredTenantIds.map(String) : tenantOptions.value.map(option => option.value)));
const shownTypeIds = computed(() => (props.filteredTypeIds.length > 0 ? props.filteredTypeIds.map(String) : typeOptions.value.map(option => option.value)));
</script>
