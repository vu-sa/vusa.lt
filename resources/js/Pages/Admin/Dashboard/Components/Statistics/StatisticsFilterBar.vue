<template>
  <!-- The index pages' filter vocabulary, kept open: three filters fit, and hiding them would hide which period the numbers are for. -->
  <div class="flex flex-wrap items-center gap-2 border-y border-border py-3" data-slot="statistics-filters">
    <CollectionQuickFilters :filters="partFilters" @toggle="id => emit('part', id as PeriodPart)" />

    <span class="mx-1 hidden h-6 w-px bg-border sm:block" aria-hidden="true" />

    <Popover>
      <PopoverTrigger as-child>
        <button type="button" :class="controlVariants({ size: 'sm', voice: 'sentence' })" data-testid="statistics-cadence-trigger">
          <span class="text-muted-foreground">{{ $t('visak.statistics.cadence') }}</span>
          <span class="font-semibold tabular-nums">{{ cadenceLabel }}</span>
          <ChevronDown class="size-3.5" aria-hidden="true" />
        </button>
      </PopoverTrigger>
      <PopoverContent align="start" class="max-h-80 w-56 overflow-y-auto p-1">
        <div role="radiogroup" :aria-label="$t('visak.statistics.cadence')">
          <button
            v-for="cadence in cadences"
            :key="cadence.id"
            type="button"
            role="radio"
            :aria-checked="cadence.id === cadenceId"
            class="flex min-h-9 w-full items-center gap-3 px-2 py-1.5 text-left text-sm tabular-nums hover:bg-secondary pointer-coarse:min-h-11"
            :data-cadence="cadence.id"
            @click="emit('cadence', cadence.id)"
          >
            <span class="flex size-4 shrink-0 items-center justify-center" aria-hidden="true">
              <Check v-if="cadence.id === cadenceId" class="size-4 text-brand" />
            </span>
            {{ cadence.label }}
          </button>
        </div>
      </PopoverContent>
    </Popover>

    <Popover>
      <PopoverTrigger as-child>
        <button
          type="button"
          :class="controlVariants({ size: 'sm', active: selectedTenantCount > 0, voice: 'sentence' })"
          data-testid="statistics-tenants-trigger"
        >
          <span>{{ $t('Padaliniai') }}</span>
          <span v-if="selectedTenantCount > 0" :class="controlCountClass">{{ selectedTenantCount }}</span>
          <ChevronDown class="size-3.5" aria-hidden="true" />
        </button>
      </PopoverTrigger>
      <PopoverContent align="start" class="max-h-96 w-64 overflow-y-auto p-1">
        <CollectionFacetOptions :facet="tenantFacet" @toggle="(_, value) => emit('toggleTenant', Number(value))" />
      </PopoverContent>
    </Popover>

    <Popover v-if="types.length > 1">
      <PopoverTrigger as-child>
        <button
          type="button"
          :class="controlVariants({ size: 'sm', active: filteredTypeIds.length > 0, voice: 'sentence' })"
          data-testid="statistics-types-trigger"
        >
          <span>{{ $t('visak.statistics.types_filter') }}</span>
          <span v-if="filteredTypeIds.length > 0" :class="controlCountClass">{{ filteredTypeIds.length }}</span>
          <ChevronDown class="size-3.5" aria-hidden="true" />
        </button>
      </PopoverTrigger>
      <PopoverContent align="start" class="max-h-96 w-72 overflow-y-auto p-1">
        <CollectionFacetOptions :facet="typeFacet" @toggle="(_, value) => emit('toggleType', Number(value))" />
      </PopoverContent>
    </Popover>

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
import { Check, ChevronDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionFacetOptions from '@/Components/Collection/CollectionFacetOptions.vue';
import CollectionQuickFilters from '@/Components/Collection/CollectionQuickFilters.vue';
import type { CollectionQuickFilter } from '@/Components/Collection/types';
import type { CollectionFacet } from '@/Composables/useCollectionSource';
import { Button } from '@/Components/ui/button';
import { controlCountClass, controlVariants } from '@/Components/ui/control';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';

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
  clear: [];
}>();

const partFilters = computed<CollectionQuickFilter[]>(() => (['whole', 'autumn', 'spring'] as const).map(part => ({
  id: part,
  label: $t(`visak.statistics.part.${part}`),
  active: props.part === part,
})));

const cadenceLabel = computed(() => props.cadences.find(cadence => cadence.id === props.cadenceId)?.label ?? $t('visak.statistics.last_12_months'));

const selectedTenantCount = computed(() => props.filteredTenantIds.length);

const tenantFacet = computed<CollectionFacet>(() => ({
  field: 'tenant_ids',
  label: $t('Padaliniai'),
  type: 'checkbox',
  values: props.tenants.map(tenant => ({
    value: String(tenant.id),
    label: tenant.shortname,
    isSelected: props.filteredTenantIds.includes(tenant.id),
  })),
}));

const typeFacet = computed<CollectionFacet>(() => ({
  field: 'type_ids',
  label: $t('visak.statistics.types_filter'),
  type: 'checkbox',
  values: props.types.map(type => ({
    value: String(type.id),
    label: type.title,
    isSelected: props.filteredTypeIds.includes(type.id),
  })),
}));
</script>
