<template>
  <div class="news-archive-page">
    <!-- Page Title Band per v0 redesign -->
    <PageTitleBand
      :eyebrow="pageEyebrow"
      :title="$t('Naujienos')"
      :lead="$t('seo.news_archive_description')"
    >
      <template #breadcrumbs>
        <PublicBreadcrumbs variant="inline" />
      </template>
    </PageTitleBand>

    <!-- Main Content -->
    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8">
      <!-- Search + Filter Controls; nosnippet keeps "Filtrai · Rikiuoti" out of Google's snippet. -->
      <div class="space-y-4" data-nosnippet>
        <!-- Search Bar and Filters Button in the same row on desktop -->
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
          <PublicSearchInput
            v-model="query"
            :placeholder="$t('news.archive.search_placeholder')"
            :aria-label="$t('news.archive.search_placeholder')"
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
          <!-- Padalinys Filter Popover -->
          <PublicFilterPopover
            :label="$t('Padalinys')"
            :options="tenantOptions"
            field="tenant_shortname"
            :selected="selectedTenants"
            searchable
            :search-placeholder="`${$t('news.archive.search_unit')}...`"
            trigger-class="h-9 px-3"
            @toggle="toggleTenant"
            @clear="selectedTenants = []"
          />

          <!-- Year Filter Popover -->
          <PublicFilterPopover
            :label="$t('Metai')"
            :options="yearOptions"
            field="year"
            :selected="selectedYears"
            searchable
            :search-placeholder="`${$t('news.archive.search_year')}...`"
            trigger-class="h-9 px-3"
            @toggle="toggleYear"
            @clear="selectedYears = []"
          />

          <!-- Tag Filter Popover (if tags exist) -->
          <PublicFilterPopover
            v-if="tagOptions.length > 0"
            :label="$t('Žymos')"
            :options="tagOptions"
            field="tag_names"
            :selected="selectedTags"
            searchable
            :search-placeholder="`${$t('news.archive.search_tag')}...`"
            trigger-class="h-9 px-3"
            @toggle="toggleTag"
            @clear="selectedTags = []"
          />
        </div>

        <!-- Active Filter Chips & Hit Count (space reserved to prevent layout shift on clear) -->
        <div
          class="flex min-h-9 flex-wrap items-center justify-between gap-3 border-t border-border/40 pt-2.5"
        >
          <!-- Active Filter Chips or reserved empty spacer -->
          <div class="flex min-h-8 flex-wrap items-center gap-2 pointer-coarse:min-h-11">
            <template v-if="hasActiveFilters">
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
            </template>
            <div v-else class="h-8 pointer-coarse:h-11" />
          </div>

          <!-- Total count indicator -->
          <div
            role="status"
            class="shrink-0 text-xs tracking-wider text-muted-foreground uppercase"
          >
            <template v-if="!isLoading">
              {{ $t('Rasta :count naujienų', { count: totalHits }) }}
            </template>
          </div>
        </div>
      </div>

      <!-- Results Section -->
      <div class="mt-8">
        <!-- Initial Loading State -->
        <div
          v-if="isLoading && news.length === 0"
          class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3"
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
          v-else-if="!isLoading && news.length === 0"
          :title="$t('news.archive.no_news')"
          :description="$t('news.archive.no_news_description')"
        >
          <template #icon>
            <IFluentNews24Regular aria-hidden="true" />
          </template>
          <template v-if="hasActiveFilters" #default>
            <Button voice="brand" variant="outline" size="sm" @click="clearFilters">
              {{ $t('common.clear_filters') }}
            </Button>
          </template>
        </PublicEmptyState>

        <!-- News Results -->
        <div v-else class="space-y-12">
          <!-- Featured Lead Article (always the first article) -->
          <div v-if="featuredArticle" class="border-b border-border pb-12">
            <NewsCard :news="featuredArticle" size="featured" heading-tag="h2" eager show-excerpt />
          </div>

          <!-- News Grid for remaining articles -->
          <ul
            v-if="gridArticles.length > 0"
            class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3"
          >
            <li v-for="item in gridArticles" :key="item.id">
              <NewsCard class="h-full" :news="item" size="sm" heading-tag="h2" show-excerpt />
            </li>
          </ul>

          <!-- Load More Button -->
          <LoadMoreButton
            class="mt-12"
            voice="brand"
            :has-more
            :loading="isLoadingMore"
            :label="isLoadingMore ? $t('common.loading') : $t('Rodyti daugiau naujienų')"
            @load="loadMore"
          >
            <template #spinner>
              <IFluentArrowSync20Regular class="size-4 animate-spin" />
            </template>
          </LoadMoreButton>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useStorage } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentArrowSort24Regular from '~icons/fluent/arrow-sort-24-regular';
import IFluentArrowSortDownLines24Regular from '~icons/fluent/arrow-sort-down-lines-24-regular';
import IFluentArrowSortUpLines24Regular from '~icons/fluent/arrow-sort-up-lines-24-regular';
import IFluentArrowSync20Regular from '~icons/fluent/arrow-sync-20-regular';
import IFluentChevronDown16Regular from '~icons/fluent/chevron-down-16-regular';
import IFluentDismiss16Regular from '~icons/fluent/dismiss-16-regular';
import IFluentFilter20Regular from '~icons/fluent/filter-20-regular';
import IFluentNews24Regular from '~icons/fluent/news-24-regular';

import {
  PageTitleBand,
  PublicEmptyState,
  PublicSearchInput,
  PublicSortMenu,
  type PublicSortOption,
} from '@/Components/Public/Base';
import PublicFilterPopover, {
  type FilterOption,
} from '@/Components/Public/Base/PublicFilterPopover.vue';
import NewsCard from '@/Components/Public/News/NewsCard.vue';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import ActiveFilterChips from '@/Components/Shared/ActiveFilterChips.vue';
import FilterToggle from '@/Components/Shared/FilterToggle.vue';
import LoadMoreButton from '@/Components/Shared/LoadMoreButton.vue';
import { Button } from '@/Components/ui/button';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import { useNewsSearch, type NewsSearchSort, type FacetOption } from '@/Composables/useNewsSearch';
import type { NewsItem } from '@/Types/contentParts';

// Breadcrumbs in band placement per redesign
usePageBreadcrumbs(
  () =>
    BreadcrumbHelpers.publicContent([
      BreadcrumbHelpers.createBreadcrumbItem('Naujienos', undefined, IFluentNews24Regular),
    ]),
  { placement: 'band' },
);

const page = usePage();

const props = defineProps<{
  news?: {
    data: NewsItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    path: string;
    links: unknown[];
  };
  currentTag?: App.Entities.Tag | null;
  allTenants?: Array<{ id: number; shortname: string }>;
}>();

const showFilterBar = useStorage('vusa-show-filters-expanded', false);

const initialTagName = computed<string | undefined>(() => {
  if (!props.currentTag) return undefined;
  const tagObj = props.currentTag as unknown as { name?: string | Record<string, string> };
  if (typeof tagObj.name === 'object' && tagObj.name !== null) {
    const locale = (page.props.app as { locale?: string })?.locale || 'lt';
    return tagObj.name[locale] || tagObj.name.lt || tagObj.name.en;
  }
  return typeof tagObj.name === 'string' ? tagObj.name : undefined;
});

const pageEyebrow = computed(() => {
  const tenant = page.props.tenant as { shortname?: string } | undefined;
  return tenant?.shortname ?? 'VU SA';
});

const {
  query,
  selectedTenants,
  selectedYears,
  selectedTags,
  sortBy,
  news,
  totalHits,
  isLoading,
  isLoadingMore,
  hasMore,
  hasActiveFilters,
  activeFilterCount,
  tenantFacets,
  yearFacets,
  tagFacets,
  toggleTenant,
  toggleYear,
  toggleTag,
  clearFilters,
  loadMore,
} = useNewsSearch({
  initialNews: props.news?.data,
  initialTotal: props.news?.total,
  initialTag: initialTagName.value,
});

// Unlike other search pages, the news archive defaults to *no* tenant filter once
// Typesense takes over client-side — the main tenant would otherwise show every
// tenant's news instead of its own. Seed the current tenant either way.
const currentTenant = page.props.tenant;

if (currentTenant?.shortname) {
  selectedTenants.value = [currentTenant.shortname];
}

const sortOptions: PublicSortOption<NewsSearchSort>[] = [
  { value: 'relevance', label: $t('Pagal aktualumą'), icon: IFluentArrowSort24Regular },
  { value: 'date_desc', label: $t('Naujausi pirmi'), icon: IFluentArrowSortDownLines24Regular },
  { value: 'date_asc', label: $t('Seniausi pirmi'), icon: IFluentArrowSortUpLines24Regular },
];

// The backend's `allTenants` is the full list regardless of filters; Typesense's facet
// of the list the moment one is picked). Use `allTenants` for which options exist, and
// overlay live counts from the facet response where available.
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
  for (let y = currentYear; y >= 2011; y--) {
    fallback.push({
      label: String(y),
      value: String(y),
      count: null,
    });
  }
  return fallback;
});

// Tag options derived from Typesense facets
const tagOptions = computed<FilterOption[]>(() => {
  return tagFacets.value;
});

const featuredArticle = computed<NewsItem | undefined>(() => {
  return news.value[0];
});

const gridArticles = computed<NewsItem[]>(() => {
  return news.value.slice(1);
});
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
  ...(selectedTenants.value ?? []).map((value) => ({
    id: `0-${value}`,
    label: value,
    remove: () => toggleTenant(value),
  })),
  ...(selectedYears.value ?? []).map((value) => ({
    id: `1-${value}`,
    label: String(value),
    remove: () => toggleYear(value),
  })),
  ...(selectedTags.value ?? []).map((value) => ({
    id: `2-${value}`,
    label: value,
    remove: () => toggleTag(value),
  })),
]);
</script>
