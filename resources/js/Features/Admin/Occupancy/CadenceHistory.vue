<template>
  <ol class="space-y-6" data-slot="cadence-history">
    <li
      v-for="(group, index) in groups"
      :key="group.key"
      class="grid grid-cols-1 gap-2 md:grid-cols-[8rem_41px_minmax(0,1fr)] md:gap-0"
      :data-cadence-group="group.key"
    >
      <div class="min-w-0 md:pt-3">
        <p class="text-sm font-semibold text-foreground tabular-nums">
          {{ group.cadence ? group.cadence.label : $t('dutiables.other_dates') }}
        </p>
        <p v-if="withDates && group.cadence" class="text-xs text-muted-foreground tabular-nums">
          {{ group.cadence.start_date.slice(0, 7) }} – {{ group.cadence.end_date.slice(0, 7) }}
        </p>
      </div>
      <!-- One line through every cadence, bridging the gap below; the dot shares the label's line box. -->
      <div class="relative hidden pt-3 md:block" aria-hidden="true">
        <span
          class="absolute left-5 w-px bg-border"
          :class="[
            index === 0 ? 'top-5.5' : 'top-0',
            index < groups.length - 1 ? '-bottom-6' : 'bottom-0',
          ]"
        />
        <span class="relative flex h-5 items-center justify-center">
          <span
            class="size-[9px] rounded-xl"
            :class="isCurrent(group) ? 'bg-brand' : 'bg-muted-foreground'"
            data-slot="cadence-dot"
          />
        </span>
      </div>
      <CollectionRowList
        class="min-w-0"
        frame="panel"
        :items="group.items"
        :item-key="(entry) => entry.rowKey"
        :row-hover="() => false"
        :row-muted="(entry) => termStatus(entry.pivot ?? {}) === 'ended'"
      >
        <template #default="{ item }">
          <slot :item />
        </template>
      </CollectionRowList>
    </li>
  </ol>
</template>

<script setup lang="ts" generic="T extends DatedFormerTerm">
import { trans as $t } from 'laravel-vue-i18n';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { todayIso } from '@/Utils/dateTime';
import { termStatus } from '@/Utils/occupancy';

import type { CadenceFormerGroup, DatedFormerTerm } from './formerTermsByCadence';

/** Terms by cadence, newest first, from `groupTermsByCadence`. Only ended terms are dimmed, whichever cadence they stand in. */
defineProps<{
  groups: CadenceFormerGroup<T>[];
  /** The cadence's months under its name, when every term here runs on the same dates. */
  withDates?: boolean;
}>();

defineSlots<{ default: (props: { item: CadenceFormerGroup<T>['items'][number] }) => unknown }>();

const today = todayIso();
const isCurrent = ({ cadence }: CadenceFormerGroup<T>) =>
  cadence !== null && cadence.start_date <= today && cadence.end_date >= today;
</script>
