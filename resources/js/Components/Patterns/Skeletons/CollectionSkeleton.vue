<template>
  <div
    data-slot="collection-skeleton"
    :class="cn('space-y-4', props.class)"
  >
    <!-- Rows View Skeleton -->
    <div
      v-if="viewMode === 'rows'"
      :class="ROW_LIST_PANEL_CLASS"
    >
      <div
        v-for="n in rows"
        :key="n"
        class="flex items-center gap-4 px-3 py-3.5 sm:px-4 sm:py-4"
      >
        <div v-if="selectable" class="w-7 shrink-0 self-start sm:w-8">
          <Skeleton class="size-4" />
        </div>

        <!-- Icon / Date plate skeleton -->
        <Skeleton class="size-10 shrink-0" />

        <!-- Title & Subtitle lines -->
        <div class="min-w-0 flex-1 space-y-2">
          <Skeleton
            class="h-4"
            :style="{ width: `${45 + ((n * 13) % 35)}%` }"
          />
          <Skeleton
            class="h-3"
            :style="{ width: `${25 + ((n * 17) % 25)}%` }"
          />
        </div>

        <!-- Badges & trailing actions -->
        <div class="hidden items-center gap-2 sm:flex">
          <Skeleton class="h-5 w-20" />
          <Skeleton class="h-3 w-16" />
        </div>
      </div>
    </div>

    <!-- Table View Skeleton -->
    <div
      v-else
      class="overflow-x-auto u-panel"
    >
      <table class="w-full text-left">
        <thead class="border-b border-border">
          <tr>
            <th v-if="selectable" class="w-12 p-3">
              <span class="sr-only">Pasirinkimas</span>
              <Skeleton class="size-4" />
            </th>
            <th class="p-3">
              <span class="sr-only">Pavadinimas</span>
              <Skeleton class="h-4 w-32" />
            </th>
            <th class="p-3 hidden sm:table-cell">
              <span class="sr-only">Kategorija</span>
              <Skeleton class="h-4 w-24" />
            </th>
            <th class="p-3 hidden md:table-cell">
              <span class="sr-only">Data</span>
              <Skeleton class="h-4 w-28" />
            </th>
            <th class="p-3">
              <span class="sr-only">Būsena</span>
              <Skeleton class="h-4 w-20" />
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <tr
            v-for="n in rows"
            :key="n"
          >
            <td v-if="selectable" class="w-12 p-3 align-top">
              <Skeleton class="size-4" />
            </td>
            <td class="p-3">
              <Skeleton
                class="h-4"
                :style="{ width: `${50 + ((n * 11) % 40)}%` }"
              />
            </td>
            <td class="p-3 hidden sm:table-cell">
              <Skeleton class="h-4 w-20" />
            </td>
            <td class="p-3 hidden md:table-cell">
              <Skeleton class="h-4 w-24" />
            </td>
            <td class="p-3">
              <Skeleton class="h-5 w-16" />
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { ROW_LIST_PANEL_CLASS } from '../panel';

import { Skeleton } from '@/Components/ui/skeleton';
import { cn } from '@/Utils/Shadcn/utils';

interface Props {
  viewMode?: 'rows' | 'table';
  rows?: number;
  selectable?: boolean;
  class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
  viewMode: 'rows',
  rows: 5,
  class: undefined,
});
</script>
