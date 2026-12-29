<template>
  <PaletteList
    v-show="!isEmpty"
    :aria-label="$t('Komandų paletė')"
    class="max-h-[50vh] max-sm:max-h-none max-sm:flex-1 sm:max-h-[60vh]"
  >
    <!-- Pinned pages, then recents: both empty-state only (O20, O15) -->
    <PaletteGroup
      v-if="!searchTerm && pinnedItems.length > 0"
      :heading="$t('shell.palette.pinned')"
    >
      <PaletteRow
        v-for="item in pinnedItems"
        :key="`pinned-${item.id}`"
        :value="`pinned-${item.id}`"
        v-bind="pageMark(item)"
        :title="item.title"
        @select="handleRecentSelect(item)"
      >
        <template #trailing>
          <PinButton
            pinned
            @toggle="togglePin({ routeName: item.routeName, href: item.href, title: item.title })"
          />
        </template>
      </PaletteRow>
    </PaletteGroup>

    <!-- Holds the place, so the rows below do not move under the pointer. -->
    <PaletteSkeleton v-if="!searchTerm && !personalRecords" :rows="3" />
    <PaletteGroup
      v-else-if="!searchTerm && personalItems.length > 0"
      :heading="$t('shell.palette.personal')"
    >
      <PaletteRow
        v-for="item in personalItems"
        :key="`${item.kind}-${item.id}`"
        :value="`personal-${item.kind}-${item.id}`"
        :icon="resolvePageIcon(undefined, item.href)"
        :entity-type="item.kind === 'duty' ? ModelEnum.DUTY : ModelEnum.INSTITUTION"
        :title="item.title"
        :subtitle="personalSubtitle(item)"
        @select="navigateToHref(item.href)"
      />
    </PaletteGroup>

    <PaletteGroup
      v-if="!searchTerm && topRecentItems.length > 0"
      :heading="$t('shell.palette.recent')"
    >
      <PaletteRow
        v-for="item in topRecentItems"
        :key="`recent-${item.type}-${item.id}`"
        :value="`recent-${item.type}-${item.id}`"
        v-bind="pageMark(item)"
        :entity-type="recentEntityType(item.type)"
        :title="item.title"
        :subtitle="getRecentTypeBadge(item.type)"
        @select="handleRecentSelect(item)"
      >
        <template v-if="item.type === 'page' && item.routeName" #trailing>
          <PinButton
            :pinned="isPinned({ routeName: item.routeName, href: item.href })"
            @toggle="togglePin({ routeName: item.routeName, href: item.href, title: item.title })"
          />
        </template>
      </PaletteRow>
    </PaletteGroup>

    <PaletteGroup v-if="createActions.length > 0" :heading="$t('shell.palette.create')">
      <ActionResult v-for="action in createActions" :key="action.id" :action />
    </PaletteGroup>

    <PaletteGroup v-if="otherActions.length > 0" :heading="$t('common.actions')">
      <ActionResult v-for="action in otherActions" :key="action.id" :action />
    </PaletteGroup>

    <!-- Go to: the current workspace first -->
    <PaletteGroup v-if="goToActions.length > 0" :heading="$t('shell.palette.go_to')">
      <ActionResult v-for="action in goToActions" :key="action.id" :action />
    </PaletteGroup>

    <!-- Wiki articles come from the small index the Wiki hub searches too, not from Typesense. -->
    <PaletteGroup v-if="wikiHits.length > 0" :heading="$t('learning.pages.knowledge')">
      <PaletteRow
        v-for="page in wikiHits"
        :key="`wiki-${page.id}`"
        :value="`wiki-${page.id}`"
        :icon="Library"
        :entity-type="ModelEnum.KNOWLEDGE_ITEM"
        :title="page.abbreviation ? `${page.title} (${page.abbreviation})` : page.title"
        :subtitle="$t(`learning.kinds.${page.kind}`)"
        @select="navigateToHref(page.url)"
      />
    </PaletteGroup>
    <!-- One ranked list across collections; each row names its type. Small records are known at once, so they lead. -->
    <PaletteGroup
      v-if="recordHits.length > 0 || flatHits.length > 0"
      :heading="$t('shell.palette.results')"
    >
      <PaletteRow
        v-for="record in recordHits"
        :key="`${record.key}-${record.id}`"
        :value="`${record.key}-${record.id}`"
        :entity-type="PALETTE_RECORD_TYPES[record.key].type"
        :title="record.title"
        :subtitle="recordSubtitle(record)"
        @select="navigateToHref(record.url)"
      />
      <HitResult v-for="hit in flatHits" :key="hit.id" :hit @visit="navigateToHref" />
    </PaletteGroup>
  </PaletteList>

  <!-- Rate limit warning -->
  <div
    v-if="searchError && searchError.includes('užklausų')"
    class="mx-4 my-2 border border-status-attention-border bg-status-attention-surface p-3"
  >
    <p class="flex items-center gap-2 text-sm text-status-attention">
      <Clock class="size-4" />
      {{ searchError }}
    </p>
  </div>

  <!-- Messages stand outside the list: a grid may hold only its rows. -->
  <div role="status">
    <div v-if="isEmpty" class="py-14 text-center max-sm:flex-1">
      <div
        class="mx-auto mb-4 flex size-12 items-center justify-center border border-border bg-secondary"
      >
        <SearchX class="size-6 text-muted-foreground" />
      </div>
      <p class="text-sm font-medium text-foreground">
        {{ $t('Rezultatų nerasta') }}
      </p>
      <p class="mt-1 text-xs text-muted-foreground">
        {{ $t('Pabandyk kitą paieškos frazę') }}
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Clock, Library, SearchX } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { trans as $t, transChoice } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import {
  adminSearchRequests,
  collectAllTabHits,
  type AdminSearchCollectionId,
  type NormalizedSearchHit,
} from '@/Components/Search/adminSearchCollections';
import { resolvePageIcon } from '@/Composables/pageIcons';
import { useAdminSearch } from '@/Composables/useAdminSearch';
import { useCommandPalette, type RecentItem } from '@/Composables/useCommandPalette';
import { useUIPreferences } from '@/Composables/useUIPreferences';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { loadWikiLinkTargets } from '@/Search/admin/useWikiLinkTargets';
import type { MapperContext } from '@/Search/admin/Utils/searchHitMappers';
import { searchWiki } from '@/Search/admin/wikiSearch';
import type { MultiSearchResults } from '@/Search/core/types';
import { ModelEnum } from '@/Types/enums';
import type { WikiIndexEntry } from '@/Types/learning';

import {
  PALETTE_RECORD_TYPES,
  loadPaletteRecords,
  searchPaletteRecords,
  type PaletteRecord,
} from './paletteRecords';
import {
  loadPersonalRecords,
  rememberedPersonalRecords,
  type PersonalRecord,
} from './personalRecords';
import ActionResult from './results/ActionResult.vue';
import HitResult from './results/HitResult.vue';
import PaletteGroup from './results/PaletteGroup.vue';
import PaletteList from './results/PaletteList.vue';
import PaletteRow from './results/PaletteRow.vue';
import PaletteSkeleton from './results/PaletteSkeleton.vue';
import PinButton from './results/PinButton.vue';
import { useCommandActions } from './useCommandActions';

const isSearching = defineModel<boolean>('searching', { default: false });

const { query, recentItems, close } = useCommandPalette();

const { isPinned, togglePin, pinnedPages } = useUIPreferences();

// Admin search
const {
  multiSearch,
  initialize: initializeSearch,
  isRateLimited,
  getDirectInstitutionIds,
} = useAdminSearch();

// Command actions
const { actions, filterActions, activeWorkspace } = useCommandActions();

const searchTerm = computed(() => query.value.trim());
const searchError = ref<string | null>(null);
const searchResults = ref<MultiSearchResults<AdminSearchCollectionId>>({});

const pinnedItems = computed<RecentItem[]>(() => pinnedPages.value);
const linkPath = (href?: string) =>
  href ? new URL(href, 'https://local.invalid').pathname : undefined;
const pinnedPaths = computed(() => new Set(pinnedItems.value.map((item) => linkPath(item.href))));

/** A menu page keeps its menu icon and colour; a page under it (a form, a record) takes the colour only. */
const pageMark = (item: RecentItem) => {
  const path = linkPath(item.href) ?? '';
  const owner = actions.value
    .filter(
      (action) =>
        action.page &&
        (path === linkPath(action.page.href) || path.startsWith(`${linkPath(action.page.href)}/`)),
    )
    .sort((a, b) => b.page!.href.length - a.page!.href.length)[0];

  return {
    icon:
      owner && path === linkPath(owner.page?.href)
        ? owner.icon
        : resolvePageIcon(item.routeName, item.href),
    family: owner?.family,
  };
};

const userId = usePage().props.auth?.user?.id;
const personalRecords = ref<PersonalRecord[] | null>(rememberedPersonalRecords(userId));
const personalOrder = { assigned: 0, followed: 1, duty: 2 };
const personalItems = computed(() =>
  (personalRecords.value ?? [])
    .filter((item) => !pinnedPaths.value.has(linkPath(item.href)))
    .sort(
      (a, b) =>
        personalOrder[a.kind] - personalOrder[b.kind] ||
        // Duties come in order of importance; institutions read alphabetically.
        (a.kind === 'duty'
          ? 0
          : a.title.localeCompare(b.title, document.documentElement.lang || undefined) ||
            a.id.localeCompare(b.id)),
    ),
);

const personalSubtitle = (item: PersonalRecord): string =>
  [$t(`shell.palette.personal_${item.kind}`), item.context].filter(Boolean).join(' · ');

const wikiIndex = ref<WikiIndexEntry[]>([]);
const wikiHits = computed(() =>
  searchTerm.value ? searchWiki(wikiIndex.value, searchTerm.value).slice(0, 4) : [],
);

const paletteRecords = ref<PaletteRecord[]>([]);
const recordHits = computed(() => searchPaletteRecords(paletteRecords.value, searchTerm.value));
const recordSubtitle = (record: PaletteRecord): string => {
  const noun = transChoice(`entities.${PALETTE_RECORD_TYPES[record.key].entity}.model`, 1);

  return [noun.charAt(0).toUpperCase() + noun.slice(1), record.alt].filter(Boolean).join(' · ');
};

const topRecentItems = computed<RecentItem[]>(() => {
  const shown = new Set([
    ...pinnedPaths.value,
    ...personalItems.value.map((item) => linkPath(item.href)),
  ]);

  return recentItems.value.filter((item) => !shown.has(linkPath(item.href))).slice(0, 5);
});

// Context for mappers that need user-relative state (isRelated badges).
const mapperCtx = computed<MapperContext>(() => ({
  directInstitutionIds: [
    ...getDirectInstitutionIds('meetings'),
    ...getDirectInstitutionIds('agenda_items'),
  ],
}));

const flatHits = computed<NormalizedSearchHit[]>(() =>
  searchTerm.value
    ? collectAllTabHits(searchResults.value, {
        query: searchTerm.value,
        mapperContext: mapperCtx.value,
      })
    : [],
);

const matchingActions = computed(() => filterActions(searchTerm.value));
const createActions = computed(() =>
  searchTerm.value ? matchingActions.value.filter((action) => action.category === 'create') : [],
);
const otherActions = computed(() =>
  searchTerm.value ? matchingActions.value.filter((action) => action.category === 'action') : [],
);
const goToActions = computed(() => {
  const navigation = matchingActions.value.filter((action) => action.category === 'navigation');

  return (
    searchTerm.value
      ? navigation
      : navigation.filter((action) => action.workspaceKey === activeWorkspace.value?.key)
  ).slice(0, 8);
});

// Check if we have any results
const hasResults = computed(
  () =>
    createActions.value.length > 0 ||
    otherActions.value.length > 0 ||
    goToActions.value.length > 0 ||
    flatHits.value.length > 0 ||
    recordHits.value.length > 0 ||
    wikiHits.value.length > 0,
);

const isEmpty = computed(
  () => Boolean(searchTerm.value) && !hasResults.value && !isSearching.value && !searchError.value,
);

let searchVersion = 0;
const performSearch = useDebounceFn(async (term: string, version: number) => {
  if (version !== searchVersion) return;
  if (isRateLimited.value) {
    searchError.value = $t('Per daug užklausų. Palauk ir bandyk vėliau.');
    isSearching.value = false;
    return;
  }

  try {
    const results = await multiSearch(term, adminSearchRequests());
    if (version === searchVersion) searchResults.value = results;
  } catch (error) {
    if (version !== searchVersion) return;
    const message = error instanceof Error ? error.message : 'Search failed';
    searchError.value = message.includes('Too many requests')
      ? $t('Per daug užklausų. Palauk ir bandyk vėliau.')
      : message;
  } finally {
    if (version === searchVersion) isSearching.value = false;
  }
}, 300);

watch(
  searchTerm,
  (term, _previous, onCleanup) => {
    const version = ++searchVersion;
    onCleanup(() => {
      searchVersion++;
    });
    searchResults.value = {};
    searchError.value = null;
    isSearching.value = Boolean(term);
    if (term) performSearch(term, version);
  },
  { immediate: true },
);

loadPersonalRecords(userId).then((records) => {
  personalRecords.value = records ?? personalRecords.value ?? [];
});
loadPaletteRecords(userId).then((records) => {
  paletteRecords.value = records;
});
initializeSearch();
loadWikiLinkTargets().then((index) => {
  wikiIndex.value = index;
});

const navigateToHref = (href?: string) => {
  if (href) {
    close();
    router.visit(href);
  }
};

// Handle a pinned or recent item selection
const handleRecentSelect = (item: RecentItem) => {
  close();

  if (item.href) {
    router.visit(item.href);
  }
};

// Admin pages and actions have no record type; everything else reads the shared glossary.
const recentEntityType = (type: RecentItem['type']): string | undefined =>
  type === 'page' || type === 'action' ? undefined : type;

const getRecentTypeBadge = (type: RecentItem['type']): string => {
  if (type === 'action') return $t('Veiksmas');
  if (type === 'page') return $t('Puslapis');
  const definition = getEntityTypeDefinition(type);
  return definition ? $t(definition.label) : '';
};
</script>
