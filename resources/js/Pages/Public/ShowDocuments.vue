<template>
  <div class="documents-page">
    <!-- Page Title Band per v0 redesign -->
    <PageTitleBand
      :eyebrow="pageEyebrow"
      :title="$t('Dokumentai')"
      :lead="$t('search.document_page_description')"
    >
      <template #breadcrumbs>
        <PublicBreadcrumbs variant="inline" />
      </template>
    </PageTitleBand>

    <!-- Main Content -->
    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8">
      <!-- Search, Quick Types + Filter Controls -->
      <div class="space-y-4" data-nosnippet>
        <!-- Quick Important Document Types Row -->
        <div
          v-if="importantContentTypes.length > 0"
          class="hidden flex-wrap items-center gap-1.5 sm:flex"
        >
          <span
            class="mr-1 flex shrink-0 items-center gap-1 text-xs font-bold tracking-wider text-muted-foreground uppercase"
          >
            <IFluentStar16Filled class="size-3 text-brand" />
            {{ $t('search.most_important') }}:
          </span>
          <button
            v-for="type in importantContentTypes"
            :key="`quick-${type}`"
            type="button"
            :aria-pressed="isContentTypeSelected(type)"
            :class="controlVariants({ size: 'sm', active: isContentTypeSelected(type) })"
            @click="searchController.toggleContentType(type)"
          >
            <span>{{ type }}</span>
            <span
              v-if="isContentTypeSelected(type)"
              class="size-1.5 shrink-0 rounded-none bg-brand-fill"
            />
          </button>
        </div>

        <!-- Search Bar, Filter Toggle + View Mode -->
        <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
          <PublicSearchInput
            v-model="searchInput"
            :placeholder="`${$t('search.enter_search_or_browse')}...`"
          />

          <div class="grid grid-cols-[minmax(0,1fr)_auto_auto] gap-2.5 lg:flex lg:items-center">
            <!-- Filter Button (opens filter popovers row) -->
            <FilterToggle
              :open="showFilterBar"
              :active="showFilterBar || activeFilterCount > 0"
              :count="activeFilterCount"
              label-class="max-[359px]:hidden"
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

            <PublicSortMenu
              v-model="documentSort"
              :options="sortOptions"
              :default-value="hasQuery ? 'relevance' : 'date_desc'"
              label-class="hidden lg:inline"
            />

            <!-- View Mode Toggle -->
            <SegmentedToggle
              :model-value="viewMode"
              :options="viewOptions"
              :label="$t('Rodinys')"
              :icon-only="!isWide"
              @update:model-value="searchController.setViewMode"
            />
          </div>
        </div>

        <!-- Filter Popovers Bar (toggled by the filter button) -->
        <div
          v-show="showFilterBar"
          class="flex flex-wrap items-center gap-2 border-t border-border/60 pt-3"
        >
          <!-- On phones the quick types live here instead of above the search -->
          <div
            v-if="importantContentTypes.length > 0"
            class="flex w-full flex-wrap items-center gap-1.5 pb-1 sm:hidden"
          >
            <span
              class="mr-1 flex shrink-0 items-center gap-1 text-xs font-bold tracking-wider text-muted-foreground uppercase"
            >
              <IFluentStar16Filled class="size-3 text-brand" />
              {{ $t('search.most_important') }}:
            </span>
            <button
              v-for="type in importantContentTypes"
              :key="`quick-panel-${type}`"
              type="button"
              :aria-pressed="isContentTypeSelected(type)"
              :class="controlVariants({ size: 'sm', active: isContentTypeSelected(type) })"
              @click="searchController.toggleContentType(type)"
            >
              <span>{{ type }}</span>
              <span
                v-if="isContentTypeSelected(type)"
                class="size-1.5 shrink-0 rounded-none bg-brand-fill"
              />
            </button>
          </div>

          <!-- Effect Status Filter: defaults to Galioja + Nenustatyta, hiding "Negalioja" -->
          <PublicFilterPopover
            :label="$t('Galiojimas')"
            :options="effectStatusOptions"
            field="is_in_effect"
            :selected="filters.effectStatuses || []"
            trigger-class="h-9 px-3"
            @toggle="toggleEffectStatusOption"
            @clear="searchController.clearEffectStatuses"
          />

          <!-- Content Type Filter Popover -->
          <PublicFilterPopover
            :label="$t('search.document_type')"
            :options="contentTypeOptions"
            field="content_type"
            :selected="filters.contentTypes || []"
            searchable
            :search-placeholder="`${$t('Ieškoti tipo')}...`"
            trigger-class="h-9 px-3"
            @toggle="searchController.toggleContentType"
            @clear="clearContentTypes"
          />

          <!-- Padalinys Filter Popover -->
          <PublicFilterPopover
            :label="$t('Padalinys')"
            :options="tenantOptions"
            field="tenant_shortname"
            :selected="filters.tenants || []"
            searchable
            :search-placeholder="`${$t('Ieškoti padalinio')}...`"
            trigger-class="h-9 px-3"
            @toggle="searchController.toggleTenant"
            @clear="clearTenants"
          />

          <!-- Language Filter Popover -->
          <PublicFilterPopover
            :label="$t('search.language')"
            :options="languageOptions"
            field="language"
            :selected="filters.languages || []"
            trigger-class="h-9 px-3"
            @toggle="searchController.toggleLanguage"
            @clear="clearLanguages"
          />
        </div>

        <!-- Active Filter Chips & Hit Count -->
        <div
          class="flex min-h-9 flex-wrap items-center justify-between gap-3 border-t border-border/40 pt-2.5"
        >
          <!-- Active Filter Chips -->
          <div class="flex min-h-8 flex-wrap items-center gap-2 pointer-coarse:min-h-11">
            <template v-if="hasActiveFilters">
              <ActiveFilterChips
                class="flex-wrap"
                :chips="activeChips"
                :label="$t('common.active_filters')"
                @remove="(id) => activeChips.find((chip) => chip.id === id)?.remove()"
                @clear="clearAllFilters"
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
            class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs tracking-wider text-muted-foreground uppercase"
          >
            <span role="status">
              <template v-if="!isSearching">
                {{ $t('Rasta :count dokumentų', { count: String(totalHits || 0) }) }}
              </template>
            </span>
            <template v-if="!isSearching">
              <Button
                v-if="hiddenExpiredCount > 0"
                variant="link"
                size="sm"
                data-slot="show-expired-documents"
                @click="searchController.toggleEffectStatus('false')"
              >
                {{ $t('search.show_expired_documents', { count: String(hiddenExpiredCount) }) }}
              </Button>
            </template>
          </div>
        </div>
      </div>

      <!-- Results Section -->
      <div class="mt-8">
        <!-- Initial Loading State -->
        <HairlineList v-if="isSearching && documents.length === 0" as="ul">
          <DocumentResultsSkeleton
            v-for="n in viewMode === 'compact' ? 10 : 5"
            :key="n"
            :view-mode
          />
        </HairlineList>

        <!-- Empty State -->
        <PublicEmptyState
          v-else-if="!isSearching && documents.length === 0"
          :title="$t('search.no_documents_found')"
          :description="
            $t(
              'Pagal pasirinktus kriterijus dokumentų nerasta. Pabandykite pakeisti paieškos frazę arba išvalyti filtrus.',
            )
          "
        >
          <template #icon>
            <IFluentDocumentMultiple24Regular aria-hidden="true" />
          </template>
          <template v-if="hasActiveFilters" #default>
            <Button voice="brand" variant="outline" size="sm" @click="clearAllFilters">
              {{ $t('common.clear_filters') }}
            </Button>
          </template>
        </PublicEmptyState>

        <!-- Document Results List -->
        <div v-else>
          <section
            v-if="recommendedDocuments.length"
            class="mb-10"
            aria-labelledby="recommended-documents-title"
            data-slot="recommended-documents"
          >
            <h2
              id="recommended-documents-title"
              class="flex items-center gap-2 pb-3 text-sm font-bold text-foreground"
            >
              <IFluentPin24Regular class="size-4 text-brand" aria-hidden="true" />{{
                $t('search.recommended_documents')
              }}
            </h2>
            <HairlineList as="ul">
              <component
                :is="rowComponent"
                v-for="item in recommendedDocuments"
                :key="item.id"
                :document="item"
              />
            </HairlineList>
          </section>
          <section v-if="ordinaryDocuments.length">
            <h2
              :class="
                recommendedDocuments.length ? 'pb-3 text-sm font-bold text-foreground' : 'sr-only'
              "
            >
              {{ recommendedDocuments.length ? $t('Kiti dokumentai') : $t('Dokumentai') }}
            </h2>
            <HairlineList as="ul">
              <component
                :is="rowComponent"
                v-for="item in ordinaryDocuments"
                :key="item.id"
                :document="item"
              />
            </HairlineList>
          </section>

          <!-- Load More Button -->
          <LoadMoreButton
            class="mt-12"
            voice="brand"
            :has-more="hasMoreResults"
            :loading="isLoadingMore"
            :label="isLoadingMore ? $t('common.loading') : $t('Rodyti daugiau dokumentų')"
            @load="searchController.loadMore"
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
import { useStorage, useDebounceFn } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch, onMounted } from 'vue';
import IFluentArrowSort24Regular from '~icons/fluent/arrow-sort-24-regular';
import IFluentArrowSortDownLines24Regular from '~icons/fluent/arrow-sort-down-lines-24-regular';
import IFluentArrowSortUpLines24Regular from '~icons/fluent/arrow-sort-up-lines-24-regular';
import IFluentArrowSync20Regular from '~icons/fluent/arrow-sync-20-regular';
import IFluentChevronDown16Regular from '~icons/fluent/chevron-down-16-regular';
import IFluentDismiss16Regular from '~icons/fluent/dismiss-16-regular';
import IFluentDocument16Regular from '~icons/fluent/document-16-regular';
import IFluentDocumentMultiple24Regular from '~icons/fluent/document-multiple-24-regular';
import IFluentFilter20Regular from '~icons/fluent/filter-20-regular';
import IFluentPin24Regular from '~icons/fluent/pin24-regular';
import IFluentRowChild20Regular from '~icons/fluent/row-child-20-regular';
import IFluentStar16Filled from '~icons/fluent/star-16-filled';
import IFluentList20Regular from '~icons/fluent/text-bullet-list-square-20-regular';

import {
  PageTitleBand,
  PublicEmptyState,
  PublicSearchInput,
  PublicSortMenu,
  type PublicSortOption,
} from '@/Components/Public/Base';
import HairlineList from '@/Components/Public/Base/HairlineList.vue';
import PublicFilterPopover, {
  type FilterOption,
} from '@/Components/Public/Base/PublicFilterPopover.vue';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import DocumentCompactListItem from '@/Components/Public/Search/DocumentCompactListItem.vue';
import DocumentListItem from '@/Components/Public/Search/DocumentListItem.vue';
import DocumentResultsSkeleton from '@/Components/Public/Search/DocumentResultsSkeleton.vue';
import ActiveFilterChips from '@/Components/Shared/ActiveFilterChips.vue';
import FilterToggle from '@/Components/Shared/FilterToggle.vue';
import LoadMoreButton from '@/Components/Shared/LoadMoreButton.vue';
import { Button } from '@/Components/ui/button';
import { controlVariants } from '@/Components/ui/control';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { useAtLeast } from '@/Composables/useAtLeast';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import { useDocumentSearch } from '@/Composables/useDocumentSearch';
import type { DocumentFacet, DocumentSearchSort } from '@/Types/DocumentSearchTypes';
import { TenantType } from '@/Types/enums';

interface Props {
  allContentTypes?: string[];
  importantContentTypes?: string[];
}

const props = withDefaults(defineProps<Props>(), {
  allContentTypes: () => [],
  importantContentTypes: () => [],
});

const page = usePage();

// Breadcrumbs in band placement
usePageBreadcrumbs(
  () =>
    BreadcrumbHelpers.publicContent([
      BreadcrumbHelpers.createBreadcrumbItem('Dokumentai', undefined, IFluentDocument16Regular),
    ]),
  { placement: 'band' },
);

const showFilterBar = useStorage('vusa-show-filters-expanded', false);

const pageEyebrow = computed(() => {
  const tenant = page.props.tenant as { shortname?: string } | undefined;
  return tenant?.shortname ?? 'VU SA';
});

// Initialize document search controller
const searchController = useDocumentSearch();
const {
  results: documents,
  isSearching: isQuerying,
  isLoadingFacets,
  isLoadingMore,
  hasMoreResults,
  totalHits,
  facets,
  filters,
  hasQuery,
  activeSort,
  hiddenExpiredCount,
  viewMode,
} = searchController;
// The filters load before the first search; until then nothing has been looked for yet.
const isSearching = computed(() => isQuerying.value || isLoadingFacets.value);

const rowComponent = computed(() =>
  viewMode.value === 'list' ? DocumentListItem : DocumentCompactListItem,
);
const recommendedDocuments = computed(() =>
  documents.value.filter((item) => item._searchRecommended),
);
const ordinaryDocuments = computed(() =>
  documents.value.filter((item) => !item._searchRecommended),
);

const searchInput = ref(
  filters.value.query && filters.value.query !== '*' ? filters.value.query : '',
);

function applyCurrentTenantFilter(): void {
  const { tenant } = page.props;

  if (tenant?.type !== TenantType.Padalinys || !tenant.shortname) {
    return;
  }

  filters.value.tenants = [tenant.shortname];
}

// Without a query there is nothing to rank by, so relevance is only offered once one exists.
const sortOptions = computed<PublicSortOption<DocumentSearchSort>[]>(() => [
  ...(hasQuery.value
    ? [
        {
          value: 'relevance' as const,
          label: $t('Pagal aktualumą'),
          icon: IFluentArrowSort24Regular,
        },
      ]
    : []),
  { value: 'date_desc', label: $t('Naujausi pirmi'), icon: IFluentArrowSortDownLines24Regular },
  { value: 'date_asc', label: $t('Seniausi pirmi'), icon: IFluentArrowSortUpLines24Regular },
]);

const documentSort = computed<DocumentSearchSort>({
  get: () => activeSort.value,
  set: searchController.setSortBy,
});

// Sync search input with debounce to controller
const debouncedSearch = useDebounceFn((query: string) => {
  const trimmed = query.trim();
  if (trimmed) {
    searchController.search(trimmed, false);
  } else {
    searchController.search('*', false);
  }
}, 250);

watch(searchInput, (newQuery) => {
  debouncedSearch(newQuery);
});

// Watch controller query (e.g. from URL or reset) to sync local input
watch(
  () => filters.value.query,
  (q) => {
    const displayQ = q === '*' || !q ? '' : q;
    if (displayQ !== searchInput.value) {
      searchInput.value = displayQ;
    }
  },
);

const isContentTypeSelected = (type: string): boolean => {
  return filters.value.contentTypes?.includes(type) ?? false;
};

// The three states calculateIsInEffect() can produce (see DocumentSearchTypes.ts). Counts
// for true/false come straight from the same is_in_effect facet the main search already
// requests — same as every other filter here, its counts are post-filter (whichever
// statuses are currently hidden read as absent, not 0). "unknown" has no facet value of its
// own (the field is simply absent for those documents), so it's left uncounted rather than
// guessed at.
const effectStatusOptions = computed<FilterOption[]>(() => {
  const facetList = facets.value as DocumentFacet[] | undefined;
  const facet = facetList?.find((f) => f.field === 'is_in_effect');
  const trueCount = facet?.values.find((v) => v.value === 'true')?.count;
  const falseCount = facet?.values.find((v) => v.value === 'false')?.count;

  return [
    { value: 'true', label: $t('Galioja'), count: trueCount },
    { value: 'false', label: $t('Negalioja'), count: falseCount },
    { value: 'unknown', label: $t('Nenustatyta') },
  ];
});

// PublicFilterPopover's `toggle` emits a plain string; narrow it back to the three
// known values before handing it to the controller.
const toggleEffectStatusOption = (value: string) => {
  if (value === 'true' || value === 'false' || value === 'unknown') {
    searchController.toggleEffectStatus(value);
  }
};

// Content type options: starred when important, ordered most-abundant first once counts
// are known (falls back to important-first + alphabetical before facets load).
const contentTypeOptions = computed<FilterOption[]>(() => {
  const facetList = facets.value as DocumentFacet[] | undefined;
  const facet = facetList?.find((f) => f.field === 'content_type');
  const importantSet = new Set(props.importantContentTypes);

  let options: FilterOption[] = [];
  if (facet?.values?.length) {
    options = facet.values.map((v) => ({
      label: v.label || v.value,
      value: v.value,
      count: v.count,
      starred: importantSet.has(v.value),
    }));
  } else if (props.allContentTypes.length) {
    options = props.allContentTypes.map((type) => ({
      label: type,
      value: type,
      starred: importantSet.has(type),
    }));
  }

  return options.sort((a, b) => {
    // Starred (important) types lead regardless of count; each group is then
    // ordered most-abundant first.
    if (!!a.starred !== !!b.starred) return a.starred ? -1 : 1;
    if (a.count !== undefined && b.count !== undefined) {
      return b.count - a.count;
    }
    return a.label.localeCompare(b.label);
  });
});

// Tenant options from facets
const tenantOptions = computed<FilterOption[]>(() => {
  const facetList = facets.value as DocumentFacet[] | undefined;
  const facet = facetList?.find((f) => f.field === 'tenant_shortname');
  if (!facet?.values?.length) return [];
  return facet.values.map((v) => ({
    label: v.label || v.value,
    value: v.value,
    count: v.count,
  }));
});

// Language options from facets
const languageOptions = computed<FilterOption[]>(() => {
  const facetList = facets.value as DocumentFacet[] | undefined;
  const facet = facetList?.find((f) => f.field === 'language');
  if (facet?.values?.length) {
    return facet.values.map((v) => ({
      label: getLanguageLabel(v.value),
      value: v.value,
      count: v.count,
    }));
  }
  return [
    { label: 'Lietuvių', value: 'lt' },
    { label: 'English', value: 'en' },
  ];
});

const getLanguageLabel = (code: string): string => {
  const map: Record<string, string> = {
    lt: 'Lietuvių',
    en: 'English',
  };
  return map[code] || code.toUpperCase();
};

const activeFilterCount = computed(() => {
  const f = filters.value;
  return (f.contentTypes?.length || 0) + (f.tenants?.length || 0) + (f.languages?.length || 0);
});

const hasActiveQuery = computed(() => {
  const q = filters.value.query?.trim();
  return Boolean(q && q !== '*');
});

const hasActiveFilters = computed(() => {
  return hasActiveQuery.value || activeFilterCount.value > 0;
});

const clearContentTypes = () => {
  searchController.setFilter('contentTypes', []);
};

const clearTenants = () => {
  searchController.setFilter('tenants', []);
};

const clearLanguages = () => {
  searchController.setFilter('languages', []);
};

const clearAllFilters = () => {
  searchInput.value = '';
  searchController.clearFilters();
  searchController.cancelPendingSearch?.();
  searchController.search('*', true);
};

onMounted(async () => {
  await searchController.initializeSearchClient();
  applyCurrentTenantFilter();
  await searchController.loadInitialFacets();

  const initialQuery = filters.value.query?.trim();
  if (initialQuery && initialQuery !== '*') {
    searchController.search(initialQuery, true);
  } else {
    searchController.search('*', true);
  }
});
const isWide = useAtLeast('lg');
const viewOptions = computed(() => [
  { value: 'list' as const, label: $t('search.view_mode_list'), icon: IFluentList20Regular },
  {
    value: 'compact' as const,
    label: $t('search.view_mode_compact'),
    icon: IFluentRowChild20Regular,
  },
]);

const activeChips = computed<{ id: string; label: string; remove: () => void }[]>(() => [
  ...(hasActiveQuery.value
    ? [
        {
          id: 'query',
          label: `"${filters.value.query.trim()}"`,
          remove: () => {
            searchInput.value = '';
          },
        },
      ]
    : []),
  ...(filters.value.contentTypes ?? []).map((value: string) => ({
    id: `0-${value}`,
    label: value,
    remove: () => searchController.toggleContentType(value),
  })),
  ...(filters.value.tenants ?? []).map((value: string) => ({
    id: `1-${value}`,
    label: value,
    remove: () => searchController.toggleTenant(value),
  })),
  ...(filters.value.languages ?? []).map((value: string) => ({
    id: `2-${value}`,
    label: getLanguageLabel(value),
    remove: () => searchController.toggleLanguage(value),
  })),
]);
</script>
