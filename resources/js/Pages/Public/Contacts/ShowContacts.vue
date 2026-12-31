<template>
  <div class="contacts-page">
    <PageTitleBand
      :eyebrow="page.props.tenant?.shortname"
      :title="$t('Kontaktai')"
      :lead="$t('search.institution_page_description')"
    >
      <template #breadcrumbs>
        <PublicBreadcrumbs />
      </template>

      <template v-if="tabs.length > 1" #tabs>
        <LinkTabs :tabs :active="activeTab" :label="$t('Kontaktai')" :rule="false" />
      </template>
    </PageTitleBand>

    <!-- Main Content -->
    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8">
      <!-- Search, Filter Controls & View Mode -->
      <div class="space-y-4" data-nosnippet>
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
          <PublicSearchInput
            v-model="searchInput"
            :placeholder="$t('search.search_institutions_placeholder')"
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
        </div>

        <!-- Filter Popovers Bar (toggled by the filter button) -->
        <div
          v-show="showFilterBar"
          class="flex flex-wrap items-center gap-2 border-t border-border/60 pt-3"
        >
          <!-- Tenant / Padalinys Filter Popover -->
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

          <!-- Institution Type Filter Popover -->
          <PublicFilterPopover
            v-if="typeOptions.length > 0"
            :label="$t('search.institution_type')"
            :options="typeOptions"
            field="type_slugs"
            :selected="filters.types || []"
            searchable
            :search-placeholder="`${$t('Ieškoti tipo')}...`"
            trigger-class="h-9 px-3"
            @toggle="searchController.toggleType"
            @clear="clearTypes"
          />
        </div>

        <!-- Active Filter Tags -->
        <div v-if="hasActiveFilters" class="flex flex-wrap items-center gap-1.5 pt-1">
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
        </div>
      </div>

      <p class="mt-8 border-b border-border pb-3 text-sm text-muted-foreground" role="status">
        {{
          isSearching
            ? $t('search.searching')
            : $tChoice('search.results_count', totalHits, { count: String(totalHits) })
        }}
      </p>

      <!-- Results -->
      <div class="mt-6">
        <!-- Initial Loading Skeletons -->
        <div
          v-if="isSearching && !hasResults"
          class="grid grid-cols-1 items-start gap-5 md:grid-cols-2 lg:grid-cols-3"
        >
          <InstitutionResultsSkeleton v-for="i in 6" :key="`skeleton-${i}`" />
        </div>

        <!-- Empty State -->
        <PublicEmptyState
          v-else-if="!hasResults && !isSearching"
          heading-tag="h2"
          :title="$t('search.no_institutions_found')"
          :description="$t('search.no_institutions_criteria')"
        >
          <template #icon>
            <IFluentBuilding20Regular aria-hidden="true" />
          </template>
          <template v-if="hasActiveFilters" #default>
            <Button voice="brand" variant="outline" size="sm" @click="clearAllFilters">
              {{ $t('common.clear_filters') }}
            </Button>
          </template>
        </PublicEmptyState>

        <!-- Results Grid -->
        <ul v-else class="grid grid-cols-1 items-start gap-5 md:grid-cols-2 lg:grid-cols-3">
          <li v-for="institution in institutions" :key="institution.id">
            <StudentRepInstitutionCard
              v-if="isStudentRepInstitution(institution)"
              :institution
              :scope="scopeOf(institution)"
              :omit-type-slugs="filters.types"
              heading-tag="h2"
            />
            <NewInstitutionCard
              v-else
              :institution
              :eager="institution.id === leadPhotoId"
              :omit-type-slugs="filters.types"
              heading-tag="h2"
            />
          </li>
        </ul>

        <!-- Loading More Skeletons -->
        <div v-if="isLoadingMore" class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
          <InstitutionResultsSkeleton v-for="i in 3" :key="`more-skeleton-${i}`" />
        </div>

        <!-- Load More Button -->
        <LoadMoreButton
          class="mt-8"
          voice="brand"
          :has-more="hasMoreResults && !isLoadingMore"
          :label="$t('search.load_more_results')"
          @load="searchController.loadMore"
        />
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useDebounceFn, useStorage } from '@vueuse/core';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { ref, computed, watch, onMounted } from 'vue';
import IFluentBuilding20Regular from '~icons/fluent/building-20-regular';
import IFluentChevronDown16Regular from '~icons/fluent/chevron-down-16-regular';
import IFluentDismiss16Regular from '~icons/fluent/dismiss-16-regular';
import IFluentFilter20Regular from '~icons/fluent/filter-20-regular';
import IFluentPeople16Regular from '~icons/fluent/people-16-regular';

import {
  LinkTabs,
  type LinkTab,
  PageTitleBand,
  PublicEmptyState,
  PublicSearchInput,
} from '@/Components/Public/Base';
import PublicFilterPopover, {
  type FilterOption,
} from '@/Components/Public/Base/PublicFilterPopover.vue';
import NewInstitutionCard from '@/Components/Public/Institutions/NewInstitutionCard.vue';
import StudentRepInstitutionCard from '@/Components/Public/Institutions/StudentRepInstitutionCard.vue';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import InstitutionResultsSkeleton from '@/Components/Public/Search/InstitutionResultsSkeleton.vue';
import ActiveFilterChips from '@/Components/Shared/ActiveFilterChips.vue';
import FilterToggle from '@/Components/Shared/FilterToggle.vue';
import LoadMoreButton from '@/Components/Shared/LoadMoreButton.vue';
import { Button } from '@/Components/ui/button';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import { useInstitutionSearch } from '@/Composables/useInstitutionSearch';
import { InstitutionScope, TenantType } from '@/Types/enums';
import type { InstitutionSearchHit } from '@/Types/InstitutionSearchTypes';
import { imageFromSearch } from '@/Types/media';

interface InstitutionTypeNode {
  slug: string;
  title: string;
  parent_slug: string | null;
  governance_scope?: `${InstitutionScope}` | null;
}

interface Props {
  institutionTypes?: InstitutionTypeNode[];
  studentRepTypeSlugs?: string[];
  tabs?: LinkTab[];
  activeTab?: string;
}

const props = withDefaults(defineProps<Props>(), {
  institutionTypes: () => [],
  studentRepTypeSlugs: () => [],
  tabs: () => [],
  activeTab: 'all',
});

/** The first photo in the top row; the leading card may have none. */
const leadPhotoId = computed(
  () =>
    institutions.value
      .slice(0, 3)
      .find(
        (inst) =>
          !isStudentRepInstitution(inst) &&
          (inst.image_url || imageFromSearch(inst as unknown as Record<string, unknown>)),
      )?.id,
);

const isStudentRepInstitution = (inst: InstitutionSearchHit): boolean => {
  if (inst.is_student_representation === true) {
    return true;
  }
  const slugs: string[] =
    inst.type_slugs || inst.types?.map((t) => t.slug).filter((s): s is string => Boolean(s)) || [];
  return slugs.some((slug) => props.studentRepTypeSlugs.includes(slug));
};

/** As `InstitutionScopeResolver::forInstitution()`: a VU, national or international type wins, and no scope means VU. */
const scopeOf = (inst: InstitutionSearchHit): `${InstitutionScope}` => {
  const slugs = inst.type_slugs || inst.types?.map((type) => type.slug) || [];
  const scopes = props.institutionTypes
    .filter((type) => slugs.includes(type.slug))
    .flatMap((type) => type.governance_scope ?? []);

  return (
    scopes.find((scope) => scope !== InstitutionScope.Vusa) ??
    scopes[0] ??
    InstitutionScope.University
  );
};

const childTypes = (slug: string) =>
  props.institutionTypes.filter((type) => type.parent_slug === slug);

const descendantSlugs = (slug: string): string[] =>
  childTypes(slug).flatMap((child) => [child.slug, ...descendantSlugs(child.slug)]);

const rootTypes = computed(() => props.institutionTypes.filter((type) => !type.parent_slug));

const page = usePage();
const searchController = useInstitutionSearch({
  typeDescendants: Object.fromEntries(
    props.institutionTypes.map((type) => [type.slug, descendantSlugs(type.slug)]),
  ),
});
const {
  results: institutions,
  isSearching: isQuerying,
  isLoadingFacets,
  isLoadingMore,
  hasResults,
  hasMoreResults,
  totalHits,
  facets,
  filters,
} = searchController;
// The filters load before the first search; until then nothing has been looked for yet.
const isSearching = computed(() => isQuerying.value || isLoadingFacets.value);

const showFilterBar = useStorage('vusa-show-filters-expanded', false);
const searchInput = ref('');

function applyCurrentTenantFilter(): void {
  const { tenant } = page.props;

  if (tenant?.type !== TenantType.Padalinys || !tenant.shortname) {
    return;
  }

  filters.value.tenants = [tenant.shortname];
}

// Breadcrumbs in band placement per redesign
usePageBreadcrumbs(
  () =>
    BreadcrumbHelpers.publicContent([
      BreadcrumbHelpers.createBreadcrumbItem($t('Kontaktai'), undefined, IFluentPeople16Regular),
    ]),
  { placement: 'band' },
);

const getTypeLabel = (typeSlug: string) => {
  return props.institutionTypes.find((type) => type.slug === typeSlug)?.title || typeSlug;
};

// Tenant options computed from facets
const tenantFacet = computed(() => {
  return facets.value.find((f) => f.field === 'tenant_shortname');
});

const tenantOptions = computed<FilterOption[]>(() => {
  const facet = tenantFacet.value;
  if (!facet?.values) return [];
  return [...facet.values]
    .sort((a, b) => (b.count ?? 0) - (a.count ?? 0))
    .map((v) => ({
      value: String(v.value),
      label: String(v.value),
      count: v.count,
    }));
});

const clearTenants = () => {
  searchController.setFilter('tenants', []);
};

// Institution type options computed from facets
const typeFacet = computed(() => {
  return facets.value.find((f) => f.field === 'type_slugs');
});

// Parents are listed above their sub-types. A parent filter also matches its sub-types, so its
// own facet count would undercount; it gets none rather than a misleading one.
const typeOptions = computed<FilterOption[]>(() => {
  const counts = new Map((typeFacet.value?.values ?? []).map((v) => [String(v.value), v.count]));

  const branch = (type: InstitutionTypeNode, depth: number): FilterOption[] => {
    const children = childTypes(type.slug);
    return [
      {
        value: type.slug,
        label: type.title,
        depth,
        count: children.length > 0 ? null : (counts.get(type.slug) ?? 0),
      },
      ...children.flatMap((child) => branch(child, depth + 1)),
    ];
  };

  return rootTypes.value.flatMap((type) => branch(type, 0));
});

const clearTypes = () => {
  searchController.setFilter('types', []);
};

// Active filter count
const activeFilterCount = computed(() => {
  const f = filters.value;
  let count = 0;
  if (f.tenants?.length) count += f.tenants.length;
  if (f.types?.length) count += f.types.length;
  return count;
});

const hasActiveQuery = computed(() => {
  const q = filters.value.query?.trim();
  return Boolean(q && q !== '*');
});

const hasActiveFilters = computed(() => {
  return hasActiveQuery.value || activeFilterCount.value > 0;
});

// Clear all filters
const clearAllFilters = () => {
  searchInput.value = '';
  searchController.clearFilters();
  searchController.cancelPendingSearch?.();
  searchController.search('*', true);
};

// Debounced search on input change
const debouncedSearch = useDebounceFn((query: string) => {
  const trimmed = query.trim();
  if (trimmed) {
    searchController.search(trimmed, false);
  } else {
    searchController.search('*', false);
  }
}, 200);

watch(searchInput, (newQuery) => {
  debouncedSearch(newQuery);
});

watch(
  () => filters.value.query,
  (q) => {
    const displayQ = q === '*' || !q ? '' : q;
    if (displayQ !== searchInput.value) {
      searchInput.value = displayQ;
    }
  },
);

// Extract initial params from URL on mount
const parseInitialUrlParams = () => {
  if (typeof window === 'undefined') return;
  const params = new URLSearchParams(window.location.search);

  const query = params.get('q');
  if (query) {
    searchInput.value = query;
    filters.value.query = query;
  }

  // Parse tenants
  const tenants: string[] = [];
  for (let i = 0; i < 29; i++) {
    const val = params.get(`tenants[${i}]`);
    if (val) {
      tenants.push(val);
    } else {
      break;
    }
  }
  if (tenants.length > 0) {
    filters.value.tenants = tenants;
  }

  // Parse types
  const types: string[] = [];
  for (let i = 0; i < 29; i++) {
    const val = params.get(`types[${i}]`);
    if (val) {
      types.push(val);
    } else {
      break;
    }
  }
  if (types.length > 0) {
    filters.value.types = types;
  }
};

onMounted(async () => {
  parseInitialUrlParams();
  applyCurrentTenantFilter();
  await searchController.initializeSearchClient();

  const initialQuery = filters.value.query?.trim();
  if (initialQuery && initialQuery !== '*') {
    searchController.search(initialQuery, true);
  } else {
    searchController.search('*', true);
  }
});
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
  ...(filters.value.tenants ?? []).map((value: string) => ({
    id: `0-${value}`,
    label: value,
    remove: () => searchController.toggleTenant(value),
  })),
  ...(filters.value.types ?? []).map((value: string) => ({
    id: `1-${value}`,
    label: getTypeLabel(value),
    remove: () => searchController.toggleType(value),
  })),
]);
</script>
