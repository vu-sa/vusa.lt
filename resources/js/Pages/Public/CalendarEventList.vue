<template>
  <div class="calendar-list-page">
    <!-- Page Title Band per v0 redesign -->
    <PageTitleBand
      :eyebrow="$t('Renginių kalendorius')"
      :title="$t('Renginiai')"
      :lead="$t('Sek visus VU studentų renginius bei įvykius – nuo koncertų iki atstovavimo iniciatyvų.')"
    >
      <template #breadcrumbs>
        <PublicBreadcrumbs variant="inline" />
      </template>

      <template #actions>
        <Button
          voice="brand"
          variant="outline"
          size="lg"
          @click="showModal = true"
        >
          <IFluentArrowSync20Regular class="size-4" />
          <span>{{ $t('Sinchronizuoti') }}</span>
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
            <div class="inline-flex h-10 border border-border bg-background p-0.5">
              <button
                type="button"
                :class="[
                  'h-full px-4 text-xs font-bold uppercase tracking-wide transition-colors flex items-center justify-center',
                  tab === 'upcoming'
                    ? 'bg-brand-fill text-brand-foreground'
                    : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="setTab('upcoming')"
              >
                {{ $t('Būsimi') }}
              </button>
              <button
                type="button"
                :class="[
                  'h-full px-4 text-xs font-bold uppercase tracking-wide transition-colors flex items-center justify-center',
                  tab === 'past'
                    ? 'bg-brand-fill text-brand-foreground'
                    : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="setTab('past')"
              >
                {{ $t('Praėję') }}
              </button>
              <button
                type="button"
                :class="[
                  'h-full px-4 text-xs font-bold uppercase tracking-wide transition-colors flex items-center justify-center',
                  tab === 'all'
                    ? 'bg-brand-fill text-brand-foreground'
                    : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="setTab('all')"
              >
                {{ $t('Visi') }}
              </button>
            </div>
          </div>

          <!-- Total count indicator on desktop -->
          <div class="hidden text-xs font-mono uppercase tracking-wider text-muted-foreground sm:block">
            <template v-if="!isLoading">
              {{ $t('Rasta :count renginių', { count: totalHits }) }}
            </template>
          </div>
        </div>

        <!-- Search Bar and Filters Button in the same row on desktop -->
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
          <PublicSearchInput v-model="query" :placeholder="`${$t('Ieškoti pagal pavadinimą')}...`" />

          <!-- Filter Button (opens filter popovers row) -->
          <button
            type="button"
            :class="[
              'inline-flex h-11 items-center justify-center gap-2 border px-5 text-xs font-bold uppercase tracking-wide transition-colors shrink-0',
              showFilterBar || activeFilterCount > 0
                ? 'border-brand text-brand bg-brand/5 hover:bg-brand/10'
                : 'border-border bg-background text-foreground hover:border-brand hover:text-brand',
            ]"
            @click="showFilterBar = !showFilterBar"
          >
            <IFluentFilter20Regular class="size-4" />
            <span>{{ $t('Filtrai') }}</span>
            <span
              v-if="activeFilterCount > 0"
              class="flex size-4 items-center justify-center bg-brand-fill text-brand-foreground text-[0.625rem] font-mono leading-none"
            >
              {{ activeFilterCount }}
            </span>
            <IFluentChevronDown16Regular
              class="size-3.5 transition-transform duration-200"
              :class="{ 'rotate-180': showFilterBar }"
            />
          </button>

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
            :options="yearOptions" field="year"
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
            :options="eventTypeOptions" field="event_type_name"
            :selected="selectedEventTypes"
            trigger-class="h-9 px-3"
            @toggle="toggleEventType"
            @clear="selectedEventTypes = []"
          />

          <!-- Tenant/Padalinys Filter Popover -->
          <CalendarFilterPopover
            :label="$t('Padalinys')"
            :options="tenantOptions" field="tenant_shortname"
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
            :class="[
              'inline-flex h-9 items-center gap-2 border px-3 text-xs font-bold uppercase tracking-wide transition-colors',
              isRemoteOnly
                ? 'border-brand text-brand bg-brand/5 hover:bg-brand/10'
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
          <span class="text-xs font-bold uppercase tracking-wider text-muted-foreground mr-1">
            {{ $t('calendar.filters.active') }}:
          </span>

          <!-- Search term chip -->
          <TagChip
            v-if="query.trim()"
            variant="muted"
            removable
            class="normal-case font-medium text-xs tracking-normal bg-background text-foreground"
            :label="`&quot;${query.trim()}&quot;`"
            @remove="query = ''"
          />

          <!-- Event type chips -->
          <TagChip
            v-for="type in selectedEventTypes"
            :key="`type-${type}`"
            variant="muted"
            removable
            class="normal-case font-medium text-xs tracking-normal bg-background text-foreground"
            :label="eventTypeLabel(type)"
            @remove="toggleEventType(type)"
          />

          <!-- Tenant chips -->
          <TagChip
            v-for="t in selectedTenants"
            :key="`tenant-${t}`"
            variant="muted"
            removable
            class="normal-case font-medium text-xs tracking-normal bg-background text-foreground"
            :label="t"
            @remove="toggleTenant(t)"
          />

          <!-- Year chips -->
          <TagChip
            v-for="yr in selectedYears"
            :key="`year-${yr}`"
            variant="muted"
            removable
            class="normal-case font-medium text-xs tracking-normal bg-background text-foreground"
            :label="String(yr)"
            @remove="toggleYear(yr)"
          />

          <!-- Remote only chip -->
          <TagChip
            v-if="isRemoteOnly"
            variant="muted"
            removable
            class="normal-case font-medium text-xs tracking-normal bg-background text-foreground"
            :label="$t('Tik nuotoliniai')"
            @remove="toggleRemote"
          />

          <!-- Clear all button -->
          <button
            type="button"
            class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-muted-foreground transition-colors hover:text-brand ml-1"
            @click="clearFilters"
          >
            <IFluentDelete20Regular class="size-3.5" />
            <span>{{ $t('Išvalyti visus') }}</span>
          </button>
        </div>
      </div>

      <!-- Results Section -->
      <div class="mt-8">
        <!-- Initial Loading State -->
        <div
          v-if="isLoading && events.length === 0"
          class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3"
        >
          <div
            v-for="n in 6"
            :key="n"
            class="flex flex-col animate-pulse"
          >
            <div class="aspect-[16/9] bg-secondary border border-border" />
            <div class="mt-4 h-5 w-3/4 bg-secondary" />
            <div class="mt-2 h-4 w-1/2 bg-secondary" />
            <div class="mt-4 h-4 w-1/4 bg-secondary" />
          </div>
        </div>

        <!-- Empty State -->
        <PublicEmptyState
          v-else-if="!isLoading && events.length === 0"
          :title="$t('Renginių nerasta')"
          :description="$t('Pagal pasirinktus kriterijus renginių nerasta. Pabandykite pakeisti paieškos frazę arba išvalyti filtrus.')"
        >
          <template #icon>
            <IFluentCalendarLtr24Regular aria-hidden="true" />
          </template>
          <template v-if="hasActiveFilters" #default>
            <Button
              voice="brand"
              variant="outline"
              size="sm"
              @click="clearFilters"
            >
              {{ $t('Išvalyti filtrus') }}
            </Button>
          </template>
        </PublicEmptyState>

        <!-- Event Grid -->
        <div
          v-else
          class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3"
        >
          <EventCard
            v-for="event in events"
            :key="event.id"
            :event
            :variant="tab === 'past' ? 'past' : 'upcoming'"
          />
        </div>

        <!-- Load More Button -->
        <div
          v-if="hasMore"
          class="mt-12 flex justify-center"
        >
          <Button
            voice="brand"
            variant="outline"
            size="lg"
            :disabled="isLoadingMore"
            @click="loadMore"
          >
            <IFluentArrowSync20Regular
              v-if="isLoadingMore"
              class="size-4 animate-spin"
            />
            <span v-if="isLoadingMore">{{ $t('Kraunama...') }}</span>
            <span v-else>{{ $t('Rodyti daugiau renginių') }}</span>
          </Button>
        </div>
      </div>
    </section>

    <!-- Calendar Sync Modal -->
    <CalendarSyncModal
      v-model:show-modal="showModal"
      @close="showModal = false"
    />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useStorage } from '@vueuse/core';

import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import { useCalendarSearch, type CalendarSearchSort } from '@/Composables/useCalendarSearch';
import { TenantType } from '@/Types/enums';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import { PageTitleBand, PublicEmptyState, PublicSearchInput, PublicSortMenu, type PublicSortOption } from '@/Components/Public/Base';
import TagChip from '@/Components/Brand/TagChip.vue';
import EventCard from '@/Components/Public/Calendar/EventCard.vue';
import CalendarFilterPopover, { type FilterOption } from '@/Components/Public/Calendar/CalendarFilterPopover.vue';
import CalendarSyncModal from '@/Components/Public/CalendarSyncModal.vue';
import { Button } from '@/Components/ui/button';

import IFluentCalendarLtr24Regular from '~icons/fluent/calendar-ltr-24-regular';
import IFluentArrowSync20Regular from '~icons/fluent/arrow-sync-20-regular';
import IFluentFilter20Regular from '~icons/fluent/filter-20-regular';
import IFluentChevronDown16Regular from '~icons/fluent/chevron-down-16-regular';
import IFluentGlobe20Regular from '~icons/fluent/globe-20-regular';
import IFluentDelete20Regular from '~icons/fluent/delete-20-regular';
import IFluentArrowSort24Regular from '~icons/fluent/arrow-sort-24-regular';
import IFluentArrowSortDownLines24Regular from '~icons/fluent/arrow-sort-down-lines-24-regular';
import IFluentArrowSortUpLines24Regular from '~icons/fluent/arrow-sort-up-lines-24-regular';

// Breadcrumbs in band placement per redesign
usePageBreadcrumbs(
  () => BreadcrumbHelpers.publicContent([
    BreadcrumbHelpers.createBreadcrumbItem(
      'Kalendorius',
      undefined,
      IFluentCalendarLtr24Regular,
    ),
  ]),
  { placement: 'band' },
);

const props = defineProps<{
  events?: {
    data: App.Entities.Calendar[];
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

// Landing here via a subdomain switch (see PadalinysSelector) carries the previous tenant's
// query string along with it — override rather than merge, so the new subdomain always wins.
const currentTenant = page.props.tenant;
if (currentTenant?.type === TenantType.Padalinys && currentTenant.shortname) {
  selectedTenants.value = [currentTenant.shortname];
}

const sortOptions: PublicSortOption<CalendarSearchSort>[] = [
  { value: 'relevance', label: $t('Pagal aktualumą'), icon: IFluentArrowSort24Regular },
  { value: 'date_desc', label: $t('Tolimiausi ateityje pirmi'), icon: IFluentArrowSortDownLines24Regular },
  { value: 'date_asc', label: $t('Seniausi pirmi'), icon: IFluentArrowSortUpLines24Regular },
];

// Preserve the configured EventType sort_order while overlaying live Typesense facet counts.
const eventTypeOptions = computed<FilterOption[]>(() => {
  if (props.allEventTypes?.length) {
    const counts = new Map(eventTypeFacets.value.map(f => [f.value, f.count]));
    const ordered = props.allEventTypes.map(t => ({
      label: t.name,
      value: t.value,
      count: counts.get(t.value),
    }));
    const known = new Set(ordered.map(o => o.value));
    const extras = eventTypeFacets.value.filter(f => !known.has(f.value));
    return [...ordered, ...extras];
  }
  return eventTypeFacets.value;
});

const eventTypeLabel = (value: string): string =>
  eventTypeOptions.value.find(option => option.value === value)?.label ?? value;

// The backend's `allTenants` is the full list regardless of filters; Typesense's facet
// of the list the moment one is picked — see PadalinysSelector's auto-filter above). Use
// `allTenants` for which options exist, and overlay live counts where available.
const tenantOptions = computed<FilterOption[]>(() => {
  if (props.allTenants?.length) {
    const counts = new Map(tenantFacets.value.map(f => [f.value, f.count]));
    return props.allTenants.map(t => ({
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
</script>
