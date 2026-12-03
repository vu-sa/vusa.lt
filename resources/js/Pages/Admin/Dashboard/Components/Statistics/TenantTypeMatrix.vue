<template>
  <div class="flex flex-col gap-3" data-slot="tenant-type-matrix">
    <div class="-mx-4 overflow-x-auto px-4 md:mx-0 md:px-0">
      <table class="w-full min-w-max border-collapse text-sm">
        <thead>
          <tr class="border-b border-border">
            <th scope="col" class="sticky left-0 z-10 bg-background py-2 pr-4 text-left text-[11px] font-medium uppercase tracking-wide text-muted-foreground">
              {{ $t('visak.statistics.tenant') }}
            </th>
            <th
              v-for="type in types"
              :key="type.id"
              scope="col"
              class="max-w-32 px-3 py-2 text-right align-bottom text-[11px] font-medium uppercase leading-tight tracking-wide text-muted-foreground"
            >
              {{ type.title }}
            </th>
            <th scope="col" class="py-2 pl-3 text-right text-[11px] font-medium uppercase tracking-wide text-muted-foreground">
              {{ $t('visak.statistics.total') }}
            </th>
            <th scope="col" class="py-2 pl-5 text-right text-[11px] font-medium uppercase tracking-wide text-muted-foreground">
              {{ $t('visak.statistics.vacancy.column') }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.tenant.id" class="border-b border-border" :data-tenant="row.tenant.id">
            <th scope="row" class="sticky left-0 z-10 bg-background py-1 pr-4 text-left font-medium">
              <a
                :href="`#tenant-${row.tenant.id}`"
                class="inline-flex min-h-11 items-center underline-offset-4 hover:underline focus-visible:underline md:min-h-8 pointer-coarse:min-h-11"
              >
                {{ row.tenant.shortname }}
              </a>
            </th>
            <td v-for="type in types" :key="type.id" class="px-3 py-1 text-right tabular-nums" :data-cell="`${row.tenant.id}-${type.id}`">
              <template v-if="row.cells[type.id]">
                <span class="inline-flex items-center justify-end gap-2" :title="cellTitle(row.cells[type.id]!)">
                  {{ row.cells[type.id]!.state === 'no_info' ? '–' : row.cells[type.id]!.meetings_count }}
                  <span
                    :class="['size-2 shrink-0 rounded-full', statusRoleParts[periodStates[row.cells[type.id]!.state].role].dot]"
                    :data-state="row.cells[type.id]!.state"
                    aria-hidden="true"
                  />
                  <span class="sr-only">{{ $t(periodStates[row.cells[type.id]!.state].labelKey) }}</span>
                </span>
              </template>
              <span v-else class="text-muted-foreground/60" :aria-label="$t('visak.statistics.no_such_body')">·</span>
            </td>
            <td class="py-1 pl-3 text-right font-semibold tabular-nums">
              {{ row.meetings }}
            </td>
            <td :class="['py-1 pl-5 text-right tabular-nums', row.tenant.duties_vacant > 0 ? 'text-status-danger' : 'text-muted-foreground']" :data-vacancies="row.tenant.id">
              {{ row.tenant.duties_vacant }} / {{ row.tenant.duties_total }}
            </td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <th scope="row" class="sticky left-0 z-10 bg-background py-2 pr-4 text-left font-semibold">
              {{ $t('visak.statistics.total') }}
            </th>
            <td v-for="type in types" :key="type.id" class="px-3 py-2 text-right font-semibold tabular-nums">
              {{ typeTotals[type.id] ?? 0 }}
            </td>
            <td class="py-2 pl-3 text-right font-semibold tabular-nums" data-testid="matrix-grand-total">
              {{ grandTotal }}
            </td>
            <td class="py-2 pl-5 text-right font-semibold tabular-nums">
              {{ vacancyTotals.vacant }} / {{ vacancyTotals.total }}
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
    <ul class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-muted-foreground" data-slot="matrix-legend">
      <li v-for="state in periodStateOrder" :key="state" class="inline-flex items-center gap-1.5">
        <span :class="['size-2 rounded-full', statusRoleParts[periodStates[state].role].dot]" aria-hidden="true" />
        {{ $t(periodStates[state].labelKey) }}
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { statusRoleParts } from '@/Constants/statuses';

import { periodStateOrder, periodStates } from './periodStates';
import type { StatisticsCell, StatisticsTenant, StatisticsType } from './types';

/** Every tenant against every institution type: the one view the reps compiled by hand. */
const props = defineProps<{
  types: StatisticsType[];
  tenants: StatisticsTenant[];
}>();

const rows = computed(() => props.tenants.map(tenant => ({
  tenant,
  cells: Object.fromEntries(tenant.cells.map(cell => [cell.type_id, cell])) as Record<number, StatisticsCell | undefined>,
  // From institutions, not cells: a body without a type column still counts in the total.
  meetings: tenant.institutions.reduce((sum, institution) => sum + institution.meetings_count, 0),
})));

const typeTotals = computed(() => {
  const totals: Record<number, number> = {};
  for (const tenant of props.tenants) {
    for (const cell of tenant.cells) {
      totals[cell.type_id] = (totals[cell.type_id] ?? 0) + cell.meetings_count;
    }
  }

  return totals;
});

const vacancyTotals = computed(() => ({
  vacant: props.tenants.reduce((sum, tenant) => sum + tenant.duties_vacant, 0),
  total: props.tenants.reduce((sum, tenant) => sum + tenant.duties_total, 0),
}));

const grandTotal = computed(() => rows.value.reduce((sum, row) => sum + row.meetings, 0));

function cellTitle(cell: StatisticsCell): string {
  return $t('visak.statistics.cell_title', {
    met: String(cell.met),
    declared: String(cell.declared_none),
    no_info: String(cell.no_info),
    total: String(cell.institutions_total),
  });
}
</script>
