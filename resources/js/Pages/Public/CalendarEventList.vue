<template>
  <div class="calendar-list-page">
    <!-- Page Title Band per v0 redesign -->
    <PageTitleBand
      :eyebrow="$t('Renginių kalendorius')"
      :title="$t('Renginiai')"
      :lead="
        $t('Sek visus VU studentų renginius bei įvykius – nuo koncertų iki atstovavimo iniciatyvų.')
      "
    >
      <template #breadcrumbs>
        <PublicBreadcrumbs />
      </template>

      <template #actions>
        <Button voice="brand" variant="outline" size="lg" @click="showModal = true">
          <IFluentArrowSync20Regular class="size-4" />
          <span>{{ $t('common.sync') }}</span>
        </Button>
      </template>
    </PageTitleBand>

    <!-- Main Content -->
    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8">
      <!-- Tabs + Search + Filter Controls -->
      <div class="space-y-4" data-nosnippet>
        <!-- Top row: Tabs on left + Year selector in the same row, count on right -->
        <div class="flex flex-wrap items-center justify-between gap-4">
          <!-- Left side: Date tabs -->
          <div class="flex flex-wrap items-center gap-3">
            <SegmentedToggle
              :model-value="tab"
              :options="tabOptions"
              :label="$t('Renginiai')"
              @update:model-value="setTab"
            />
          </div>

          <!-- Total count indicator on desktop -->
          <div
            role="status"
            class="text-xs tracking-wider text-muted-foreground uppercase max-sm:sr-only"
          >
            <template v-if="!isLoading">
              {{ $t('Rasta :count renginių', { count: totalHits }) }}
            </template>
          </div>
        </div>

        <!-- Search Bar and Filters Button in the same row on desktop -->
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
          <PublicSearchInput
            v-model="query"
            :placeholder="`${$t('Ieškoti pagal pavadinimą')}...`"
          />

          <!-- Filter Button (opens filter popovers row) -->
          <FilterToggle
            :open="showFilterBar"
            :active="showFilterBar || activeFilterCount > 0"
            :count="activeFilterCount"
            @toggle="showFilterBar = !showFilterBar"
          >
            <template #icon>
              <IFluentFilter20Regular class="size-4" />
            </template>
            <template #trailing>
              <IFluentChevronDown16Regular
                :class="[
                  'size-3.5 transition-transform duration-200',
                  showFilterBar && 'rotate-180',
                ]"
              />
            </template>
          </FilterToggle>

          <PublicSortMenu v-model="sortBy" :options="sortOptions" default-value="relevance" />
        </div>

        <!-- Filter Popovers Bar (toggled by the filter button) -->
        <div
          v-show="showFilterBar"
          class="flex flex-wrap items-center gap-2 border-t border-border/60 pt-3"
        >
          <!-- Year Filter Popover -->
          <CalendarFilterPopover
            :label="$t('Metai')"
            :options="yearOptions"
            field="year"
            :selected="selectedYears"
            searchable
            :search-placeholder="`${$t('calendar.filters.search_year')}...`"
            trigger-class="h-9 px-3"
            @toggle="toggleYear"
            @clear="selectedYears = []"
          />

          <!-- Event Type Filter Popover -->
          <CalendarFilterPopover
            :label="$t('Tipas')"
            :options="eventTypeOptions"
            field="event_type_name"
            :selected="selectedEventTypes"
            trigger-class="h-9 px-3"
            @toggle="toggleEventType"
            @clear="selectedEventTypes = []"
          />

          <!-- Tenant/Padalinys Filter Popover -->
          <CalendarFilterPopover
            :label="$t('Padalinys')"
            :options="tenantOptions"
            field="tenant_shortname"
            :selected="selectedTenants"
            searchable
            :search-placeholder="`${$t('calendar.filters.search_unit')}...`"
            trigger-class="h-9 px-3"
            @toggle="toggleTenant"
            @clear="selectedTenants = []"
          />

          <!-- Remote Events Toggle -->
          <button
            type="button"
            :aria-pressed="isRemoteOnly"
            :class="[
              'inline-flex h-9 items-center gap-2 border px-3 text-xs font-bold tracking-wide uppercase transition-colors',
              isRemoteOnly
                ? 'border-brand bg-brand/5 text-brand hover:bg-brand/10'
                : 'border-border bg-background text-foreground hover:border-brand hover:text-brand',
            ]"
            @click="toggleRemote"
          >
            <IFluentGlobe20Regular class="size-3.5" />
            <span>{{ $t('Tik nuotoliniai') }}</span>
          </button>
        </div>

        <!-- Active Filter Chips -->
        <div v-if="hasActiveFilters" class="flex flex-wrap items-center gap-2 pt-1">
          <ActiveFilterChips
            class="flex-wrap"
            :chips="activeChips"
            :label="$t('common.active_filters')"
            @remove="(id) => activeChips.find((chip) => chip.id === id)?.remove()"
            @clear="clearFilters"
          >
            <template #remove-icon>
              <IFluentDismiss16Regular aria-hidden="true" />
            </template>
          </ActiveFilterChips>
        </div>
      </div>

      <!-- Results Section -->
      <div class="mt-8">
        <!-- Initial Loading State -->
        <div
          v-if="isLoading && events.length === 0"
          class="grid grid-cols-1 gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3"
        >
          <div v-for="n in 6" :key="n" class="flex animate-pulse flex-col">
            <div class="aspect-[16/9] border border-border bg-secondary" />
            <div class="mt-4 h-5 w-3/4 bg-secondary" />
            <div class="mt-2 h-4 w-1/2 bg-secondary" />
            <div class="mt-4 h-4 w-1/4 bg-secondary" />
          </div>
        </div>

        <!-- Empty State -->
        <PublicEmptyState
          v-else-if="!isLoading && events.length === 0"
          :title="$t('Renginių nerasta')"
          :description="
            $t(
              'Pagal pasirinktus kriterijus renginių nerasta. Pabandykite pakeisti paieškos frazę arba išvalyti filtrus.',
            )
          "
        >
          <template #icon>
            <IFluentCalendarLtr24Regular aria-hidden="true" />
          </template>
          <template v-if="hasActiveFilters" #default>
            <Button voice="brand" variant="outline" size="sm" @click="clearFilters">
              {{ $t('common.clear_filters') }}
            </Button>
          </template>
        </PublicEmptyState>

        <!-- Event Grid -->
        <ul v-else class="grid grid-cols-1 gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
          <li v-for="event in events" :key="event.id">
            <EventCard
              class="h-full"
              :event
              :variant="tab === 'past' ? 'past' : 'upcoming'"
              :eager="event.id === leadPhotoId"
            />
          </li>
        </ul>

        <!-- Load More Button -->
        <LoadMoreButton
          class="mt-12"
          voice="brand"
          :has-more
          :loading="isLoadingMore"
          :label="isLoadingMore ? $t('common.loading') : $t('Rodyti daugiau renginių')"
          @load="loadMore"
        >
          <template #spinner>
            <IFluentArrowSync20Regular class="size-4 animate-spin" />
          </template>
        </LoadMoreButton>
      </div>
    </section>

    <!-- Calendar Sync Modal -->
    <CalendarSyncModal v-model:show-modal="showModal" @close="showModal = false" />
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useStorage } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, computed } from 'vue';
import IFluentArrowSort24Regular from '~icons/fluent/arrow-sort-24-regular';
import IFluentArrowSortDownLines24Regular from '~icons/fluent/arrow-sort-down-lines-24-regular';
import IFluentArrowSortUpLines24Regular from '~icons/fluent/arrow-sort-up-lines-24-regular';
import IFluentArrowSync20Regular from '~icons/fluent/arrow-sync-20-regular';
import IFluentCalendarLtr24Regular from '~icons/fluent/calendar-ltr-24-regular';
import IFluentChevronDown16Regular from '~icons/fluent/chevron-down-16-regular';
import IFluentDismiss16Regular from '~icons/fluent/dismiss-16-regular';
import IFluentFilter20Regular from '~icons/fluent/filter-20-regular';
import IFluentGlobe20Regular from '~icons/fluent/globe-20-regular';

import {
  PageTitleBand,
  PublicEmptyState,
  PublicSearchInput,
  PublicSortMenu,
  type PublicSortOption,
} from '@/Components/Public/Base';
import CalendarFilterPopover, {
  type FilterOption,
} from '@/Components/Public/Calendar/CalendarFilterPopover.vue';
import EventCard from '@/Components/Public/Calendar/EventCard.vue';
import CalendarSyncModal from '@/Components/Public/CalendarSyncModal.vue';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import ActiveFilterChips from '@/Components/Shared/ActiveFilterChips.vue';
import FilterToggle from '@/Components/Shared/FilterToggle.vue';
import LoadMoreButton from '@/Components/Shared/LoadMoreButton.vue';
import { Button } from '@/Components/ui/button';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import { useCalendarSearch, type CalendarSearchSort } from '@/Composables/useCalendarSearch';
import type { CalendarEventData } from '@/Types/api';
import { TenantType } from '@/Types/enums';
import { imageFromSearch } from '@/Types/media';

// Breadcrumbs in band placement per redesign
usePageBreadcrumbs(
  () =>
    BreadcrumbHelpers.publicContent([
      BreadcrumbHelpers.createBreadcrumbItem('Kalendorius', undefined, IFluentCalendarLtr24Regular),
    ]),
  { placement: 'band' },
);

const props = defineProps<{
  events?: {
    data: CalendarEventData[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    path: string;
    links: unknown[];
  };
  activeTab?: string;
  allEventTypes?: Array<{ id: number; name: string; value: string }>;
  allTenants?: Array<{ id: number; shortname: string }>;
}>();

const page = usePage();
const showModal = ref(false);
const showFilterBar = useStorage('vusa-show-filters-expanded', false);

const {
  query,
  tab,
  selectedEventTypes,
  selectedTenants,
  selectedYears,
  isRemoteOnly,
  sortBy,
  events,
  totalHits,
  isLoading,
  isLoadingMore,
  hasMore,
  hasActiveFilters,
  activeFilterCount,
  eventTypeFacets,
  tenantFacets,
  yearFacets,
  setTab,
  toggleEventType,
  toggleTenant,
  toggleYear,
  toggleRemote,
  clearFilters,
  loadMore,
} = useCalendarSearch({
  initialTab: (props.activeTab as 'upcoming' | 'past' | 'all') || 'upcoming',
});

/** The first photo in the top row; the leading event may have none. */
const leadPhotoId = computed(
  () =>
    events.value
      .slice(0, 3)
      .find(
        (event) =>
          event.main_image_url ||
          imageFromSearch(event as unknown as Record<string, unknown>, 'main_image'),
      )?.id,
);

// Landing here via a subdomain switch (see PadalinysSelector) carries the previous tenant's
// query string along with it — override rather than merge, so the new subdomain always wins.
const currentTenant = page.props.tenant;
if (currentTenant?.type === TenantType.Padalinys && currentTenant.shortname) {
  selectedTenants.value = [currentTenant.shortname];
}

const sortOptions: PublicSortOption<CalendarSearchSort>[] = [
  { value: 'relevance', label: $t('Pagal aktualumą'), icon: IFluentArrowSort24Regular },
  {
    value: 'date_desc',
    label: $t('Tolimiausi ateityje pirmi'),
    icon: IFluentArrowSortDownLines24Regular,
  },
  { value: 'date_asc', label: $t('Seniausi pirmi'), icon: IFluentArrowSortUpLines24Regular },
];

// Preserve the configured EventType sort_order while overlaying live Typesense facet counts.
const eventTypeOptions = computed<FilterOption[]>(() => {
  if (props.allEventTypes?.length) {
    const counts = new Map(eventTypeFacets.value.map((f) => [f.value, f.count]));
    const ordered = props.allEventTypes.map((t) => ({
      label: t.name,
      value: t.value,
      count: counts.get(t.value),
    }));
    const known = new Set(ordered.map((o) => o.value));
    const extras = eventTypeFacets.value.filter((f) => !known.has(f.value));
    return [...ordered, ...extras];
  }
  return eventTypeFacets.value;
});

const eventTypeLabel = (value: string): string =>
  eventTypeOptions.value.find((option) => option.value === value)?.label ?? value;

// The backend's `allTenants` is the full list regardless of filters; Typesense's facet
// of the list the moment one is picked — see PadalinysSelector's auto-filter above). Use
// `allTenants` for which options exist, and overlay live counts where available.
const tenantOptions = computed<FilterOption[]>(() => {
  if (props.allTenants?.length) {
    const counts = new Map(tenantFacets.value.map((f) => [f.value, f.count]));
    return props.allTenants.map((t) => ({
      label: t.shortname,
      value: t.shortname,
      count: counts.get(t.shortname),
    }));
  }
  return tenantFacets.value;
});

// Year options derived from Typesense facets with fallback range
const yearOptions = computed<FilterOption[]>(() => {
  if (yearFacets.value.length > 0) {
    return yearFacets.value;
  }
  const currentYear = new Date().getFullYear();
  const fallback: FilterOption[] = [];
  for (let y = currentYear + 1; y >= 2011; y--) {
    fallback.push({
      label: String(y),
      value: String(y),
      count: null,
    });
  }
  return fallback;
});
const tabOptions = computed(() => [
  { value: 'upcoming' as const, label: $t('Būsimi') },
  { value: 'past' as const, label: $t('Praėję') },
  { value: 'all' as const, label: $t('Visi') },
]);

const activeChips = computed<{ id: string; label: string; remove: () => void }[]>(() => [
  ...(query.value.trim()
    ? [
        {
          id: 'query',
          label: `"${query.value.trim()}"`,
          remove: () => {
            query.value = '';
          },
        },
      ]
    : []),
  ...(selectedEventTypes.value ?? []).map((value) => ({
    id: `0-${value}`,
    label: eventTypeLabel(value),
    remove: () => toggleEventType(value),
  })),
  ...(selectedTenants.value ?? []).map((value) => ({
    id: `1-${value}`,
    label: value,
    remove: () => toggleTenant(value),
  })),
  ...(selectedYears.value ?? []).map((value) => ({
    id: `2-${value}`,
    label: String(value),
    remove: () => toggleYear(value),
  })),
  ...(isRemoteOnly.value
    ? [{ id: 'remote', label: $t('Tik nuotoliniai'), remove: toggleRemote }]
    : []),
]);
</script>
