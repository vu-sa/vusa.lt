<template>
  <OverviewSection
    v-if="categories.length > 0"
    :title="$t('reservations.overview.browse_categories')"
    :icon="PackageSearch"
    :href="route('resources.index')"
    :href-label="entityText('all', 'resource')"
    data-slot="reservation-browse-categories"
  >
    <ul
      :class="[
        PANEL_CLASS,
        'grid grid-cols-1 divide-y divide-border/60',
        'sm:grid-cols-2 sm:divide-y-0 [&>li]:border-border/60 [&>li:nth-child(even)]:sm:border-l [&>li:nth-child(n+3)]:sm:border-t',
      ]"
    >
      <li v-for="category in categories" :key="category.id">
        <Link
          :href="
            route('resources.index', {
              category_name: category.filter_value,
              is_reservable: 'true',
            })
          "
          prefetch
          :class="[
            'group flex min-h-11 items-center justify-between gap-3 px-4 py-3 transition-colors',
            'hover:bg-foreground/[0.05] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
          ]"
        >
          <span class="min-w-0">
            <span :class="[ROW_TITLE_CLASS, 'block truncate']">
              {{ category.name }}
            </span>
            <span class="block text-xs text-muted-foreground tabular-nums">
              {{
                $tChoice('reservations.cart.items', category.count, {
                  count: String(category.count),
                })
              }}
            </span>
          </span>
          <ArrowRight
            class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5"
            aria-hidden="true"
          />
        </Link>
      </li>
    </ul>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, PackageSearch } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';

import { ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import { OverviewSection } from '@/Components/Patterns';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { entityText } from '@/Utils/entityText';

import type { BrowseCategoryItem } from './types';

defineProps<{
  categories: BrowseCategoryItem[];
}>();
</script>
