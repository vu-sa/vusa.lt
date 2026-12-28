<template>
  <DocumentFolderBrowser
    v-if="discovery"
    ref="browser"
    :eyebrow
    :title="$t('Dokumentai')"
    :lead
    :pending-count="discovery.counts.pending"
    :removed-count="discovery.counts.removed"
    :refresh-key="discovery.lastRunAt"
    :changed-counts
    :titles-read-only
  >
    <template #actions>
      <FilePicker v-if="pickerAvailable" @pick="handlePick">
        <template #trigger>
          <Button variant="outline" voice="sentence" :disabled="picking">
            <Spinner v-if="picking" aria-hidden="true" />
            <FileUp v-else aria-hidden="true" />
            {{ $t('Pasirinkti iš SharePoint') }}
          </Button>
        </template>
      </FilePicker>
      <Button
        variant="outline"
        voice="sentence"
        :disabled="discoverLoading"
        @click="handleDiscover"
      >
        <RefreshCw :class="['size-4', discoverLoading && 'animate-spin']" aria-hidden="true" />
        {{ $t('Tikrinti SharePoint') }}
      </Button>
    </template>
  </DocumentFolderBrowser>

  <CollectionPage
    v-else
    :row-actions="(item) => rowActions(item)"
    :source="source!"
    collection="documents"
    :eyebrow
    :title="$t('Dokumentai')"
    :lead
    default-view="table"
    :item-key="documentKey"
    :quick-filters
    :columns
    record-dates
    table-fixed
    :search-placeholder="entityText('search', 'document')"
    @row-action="(item, key) => selectRowAction(key, item)"
    @quick-filter="toggleQuickFilter"
  >
    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow
        :actions="view === 'preview' ? [] : recordActions"
        class="px-3 py-3 sm:px-4"
        data-slot="document-collection-row"
        @select="(key) => selectRowAction(key, item)"
      >
        <div class="flex min-w-0 flex-1 items-center gap-3">
          <div
            class="flex size-10 shrink-0 items-center justify-center rounded-md border border-border bg-muted text-muted-foreground"
          >
            <DocumentIcon class="size-5" />
          </div>
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
              <component
                :is="documentHref(item) ? 'a' : 'span'"
                :href="safeHref(documentHref(item))"
                :data-collection-open="documentHref(item) ? '' : undefined"
                class="inline-flex items-center gap-1.5 truncate font-medium hover:text-brand"
              >
                <span class="truncate"
                  ><SearchMatch
                    :match="matchTitle(item.title || $t('Be pavadinimo'), item._searchTitleMatches)"
                    :title="item.title || $t('Be pavadinimo')"
                /></span>
              </component>
              <span
                v-if="view !== 'preview' && item.language"
                class="rounded-sm border border-border bg-muted px-1.5 py-0.5 text-xs text-muted-foreground"
              >
                {{
                  item.language === 'Lietuvių'
                    ? 'LT'
                    : item.language === 'Anglų'
                      ? 'EN'
                      : item.language
                }}
              </span>
            </div>
            <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
              <span
                v-if="view !== 'preview' && item.content_type"
                class="rounded-sm border border-border bg-muted px-1 py-0.5"
              >
                <SearchMatch
                  :match="item._searchFieldMatches?.content_type"
                  :title="item.content_type"
                />
              </span>
              <span
                v-if="view !== 'preview' && item.content_type && institutionName(item)"
                aria-hidden="true"
                >·</span
              >
              <span v-if="institutionName(item)">
                <SearchMatch :match="institutionMatch(item)" :title="institutionName(item)" />
              </span>
              <span
                v-if="
                  item.document_date &&
                  (institutionName(item) || (view !== 'preview' && item.content_type))
                "
                aria-hidden="true"
                >·</span
              >
              <span v-if="item.document_date" class="tabular-nums">
                {{ formatDocDate(item.document_date) }}
              </span>
            </div>
          </div>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <span v-if="column.key === 'date'" class="text-xs tabular-nums">
        {{ formatDocDate(item.document_date) }}
      </span>

      <div v-else-if="column.key === 'title'" class="min-w-0">
        <component
          :is="documentHref(item) ? 'a' : 'span'"
          :href="safeHref(documentHref(item))"
          :data-collection-open="documentHref(item) ? '' : undefined"
          class="inline-flex items-center gap-1.5 font-medium hover:text-brand"
        >
          <span class="line-clamp-2"
            ><SearchMatch
              :match="matchTitle(item.title || $t('Be pavadinimo'), item._searchTitleMatches)"
              :title="item.title || $t('Be pavadinimo')"
          /></span>
        </component>
      </div>

      <span v-else-if="column.key === 'content_type'" class="truncate text-xs">
        <span
          v-if="item.content_type"
          class="rounded-sm border border-border bg-muted px-1.5 py-0.5"
        >
          <SearchMatch :match="item._searchFieldMatches?.content_type" :title="item.content_type" />
        </span>
        <span v-else class="text-muted-foreground">—</span>
      </span>

      <span v-else-if="column.key === 'institution'" class="truncate text-xs">
        <SearchMatch
          v-if="institutionName(item)"
          :match="institutionMatch(item)"
          :title="institutionName(item)"
        />
        <template v-else>—</template>
      </span>

      <span v-else-if="column.key === 'language'">
        <span
          v-if="item.language"
          class="rounded-sm border border-border bg-muted px-1.5 py-0.5 text-xs text-muted-foreground"
        >
          {{
            item.language === 'Lietuvių' ? 'LT' : item.language === 'Anglų' ? 'EN' : item.language
          }}
        </span>
        <span v-else class="text-muted-foreground">—</span>
      </span>
    </template>

    <template #preview="{ item, actions: recordActions }">
      <DocumentPreview :key="item.id" :document="item">
        <template #actions>
          <CollectionRowActions
            :actions="recordActions"
            layout="preview"
            full-labels
            @select="(key) => selectRowAction(key, item)"
          />
        </template>
      </DocumentPreview>
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="DocumentIcon"
        :title="entityText('empty', 'document')"
        :description="$t('Dokumentai automatiškai sinchronizuojami iš SharePoint archyvo.')"
      />
    </template>
  </CollectionPage>

  <ConfirmDialog
    :open="documentToHide !== null"
    :title="$t('Slėpti dokumentą?')"
    :description="hideDescription"
    :confirm-label="$t('Slėpti')"
    @update:open="!$event && (documentToHide = null)"
    @confirm="handleHide"
  />
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { ExternalLink, EyeOff, FileUp, Globe, RefreshCw } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onScopeDispose, ref } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions, {
  type CollectionRowAction,
} from '@/Components/Collection/CollectionRowActions.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import { DocumentFolderBrowser } from '@/Components/Files';
import DocumentPreview from '@/Components/Files/DocumentPreview.vue';
import FilePicker from '@/Components/Files/Sharepoint/FilePicker.vue';
import {
  isPickerAvailable,
  pickedDocuments,
  type Item,
} from '@/Components/Files/Sharepoint/picker';
import { DocumentIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { ConfirmDialog, EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import SearchMatch from '@/Components/ui/SearchMatch.vue';
import { Spinner } from '@/Components/ui/spinner';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import { useTypesenseCollectionSource } from '@/Composables/useCollectionSource';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { useLiveChanges } from '@/Composables/useLiveChanges';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { getSearchTranslation } from '@/Composables/useTranslatedTitle';
import { onLiveUpdate } from '@/Plugins/inertiaLive';
import { highlightText, matchTitle } from '@/Search/core/matches';
import type { DocumentSearchResult } from '@/Search/core/types';
import { formatRecordDate, formatDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import { safeHref } from '@/Utils/safeHref';

const { formatNearDate } = useDateFormatter();

const props = defineProps<{
  importantContentTypes: string[];
  abilities: {
    create: boolean;
    update: boolean;
    updateTenantShortnames: string[] | null;
    updateInstitutionIds: string[];
  };
  /** The user's padaliniai plus VU SA: a first visit starts filtered to them. */
  defaultTenantShortnames: string[];
  /** Managers get every SharePoint file from the database; null for members who browse the published archive. */
  discovery: { lastRunAt: string | null; counts: { pending: number; removed: number } } | null;
  /** SharePoint may not be written to here (everywhere but production). */
  titlesReadOnly: boolean;
}>();

const { activeWorkspace } = useAdminNavigation();

// Listed in both ViSAK and Svetainė; the eyebrow names whichever the user came through.
const eyebrow = computed(() =>
  $t(activeWorkspace.value?.label ?? 'shell.workspaces.svetaine.title'),
);

const lead = computed(() => {
  if (!props.discovery) {
    return $t('VU SA ir padalinių dokumentų archyvas.');
  }

  const checked = props.discovery.lastRunAt
    ? $t('SharePoint tikrintas :time.', { time: formatNearDate(props.discovery.lastRunAt) })
    : $t('SharePoint dar netikrintas.');

  return `${$t('Visi SharePoint archyvo failai. Nuspręsk, kurie rodomi vusa.lt.')} ${checked}`;
});

const browser = ref<InstanceType<typeof DocumentFolderBrowser> | null>(null);

const documentHref = (item: DocumentSearchResult) =>
  rowAbilities.can(item.id, 'update')
    ? route('documents.edit', item.id)
    : item.anonymous_url || undefined;

const rowActions = (item: DocumentSearchResult): CollectionRowAction[] => {
  const canEdit = rowAbilities.can(item.id, 'update');

  return [
    ...(canEdit
      ? [
          {
            key: 'sharepoint',
            label: $t('Atidaryti SharePoint'),
            shortLabel: $t('SharePoint'),
            icon: ExternalLink,
            role: 'open' as const,
            primary: true,
            external: true,
            href: route('documents.edit', item.id),
          },
        ]
      : []),
    ...(item.anonymous_url
      ? [
          {
            key: 'open',
            label: canEdit ? $t('Atidaryti vusa.lt nuorodą') : $t('common.open'),
            icon: canEdit ? Globe : ExternalLink,
            role: 'open' as const,
            primary: !canEdit,
            menuOnly: canEdit,
            external: true,
            href: item.anonymous_url,
          },
        ]
      : []),
    ...(canEdit
      ? [
          {
            key: 'refresh',
            label: $t('Atnaujinti iš SharePoint'),
            icon: RefreshCw,
            loading: refreshingId.value === String(item.id),
          },
          { key: 'hide', label: $t('Slėpti'), icon: EyeOff },
        ]
      : []),
  ];
};

function selectRowAction(key: string, item: DocumentSearchResult): void {
  if (key === 'refresh') refreshDocument(item);
  if (key === 'hide') documentToHide.value = item;
}

// Only the archive gets a search source: it syncs its state into the URL on mount and would
// otherwise erase the managers' view's `path`, `layout` and `status`.
const source = props.discovery
  ? null
  : useTypesenseCollectionSource<DocumentSearchResult>({
      collection: 'documents',
      preserveUrlKeys: ['view', 'item'],
      defaultFilters: { tenant_shortname: props.defaultTenantShortnames },
    });

const documentKey = (item: DocumentSearchResult) => String(item.id);

const columns = computed<CollectionColumn[]>(() => [
  { key: 'date', label: $t('Data'), class: 'w-28', sortField: 'document_date' },
  { key: 'title', label: $t('Pavadinimas'), sortField: 'title' },
  { key: 'content_type', label: $t('Rūšis'), class: 'w-44' },
  { key: 'institution', label: $t('Institucija'), class: 'w-44' },
  { key: 'language', label: $t('Kalba'), class: 'w-20' },
]);

function institutionMatch(item: DocumentSearchResult) {
  const name = institutionName(item);
  const fields = item._searchFieldMatches;
  const match =
    name === item.institution_name_en ? fields?.institution_name_en : fields?.institution_name_lt;
  return name ? highlightText(name, match) : undefined;
}

function institutionName(item: DocumentSearchResult): string | undefined {
  return getSearchTranslation(item, 'institution_name') || item.tenant_shortname;
}

function formatDocDate(timestamp?: number | null): string {
  if (!timestamp) return '—';
  return formatDate(new Date(timestamp * 1000));
}

const asList = (value: unknown): string[] => (Array.isArray(value) ? value.map(String) : []);

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  const chosenCategories = asList(source?.filters.value.content_type);

  return (props.importantContentTypes || []).map((type) => ({
    id: `ct_${type}`,
    label: quickFilterLabel(
      type,
      source?.facets?.value
        .find((facet) => facet.field === 'content_type')
        ?.values.find((value) => value.value === type)?.count ?? 0,
    ),
    active: chosenCategories.includes(type),
  }));
});

function toggleQuickFilter(id: string): void {
  if (id.startsWith('ct_')) {
    source?.toggleFilter('content_type', id.replace('ct_', ''));
  }
}

// Actions
const refreshingId = ref<string | null>(null);

function refreshDocument(item: DocumentSearchResult): void {
  refreshingId.value = item.id;
  router.post(
    route('documents.refresh', item.id),
    {},
    {
      preserveScroll: true,
      onSuccess: () => rowAbilities.invalidate([item.id]),
      onFinish: () => {
        refreshingId.value = null;
      },
    },
  );
}

const pickerAvailable = computed(() => isPickerAvailable(usePage().props.app?.url));
const picking = ref(false);

/** Coordinators' habit from before discovery: pick the file in SharePoint, and it is shown on vusa.lt. */
function handlePick(items: Item[]): void {
  picking.value = true;
  router.post(
    route('documents.pick'),
    { documents: pickedDocuments(items) },
    {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => browser.value?.refresh(),
      onFinish: () => {
        picking.value = false;
      },
    },
  );
}

const DISCOVERY_CHANNEL = 'document-discovery';
const discoverLoading = ref(false);

// Ends the spinner if the check's event never arrives, e.g. while the socket is down.
const DISCOVERY_TIMEOUT_MS = 180_000;
let discoveryTimeout: ReturnType<typeof setTimeout> | undefined;

function stopWaitingForDiscovery(): void {
  clearTimeout(discoveryTimeout);
  discoverLoading.value = false;
}

// The event, not `lastRunAt`: a failed check leaves that unchanged.
const { changedIds: changedCounts } = useLiveChanges(
  () => DISCOVERY_CHANNEL,
  () => Object.entries(props.discovery?.counts ?? {}).map(([id, count]) => ({ id, count })),
);
onScopeDispose(
  onLiveUpdate(({ channel }) => {
    if (channel === DISCOVERY_CHANNEL) stopWaitingForDiscovery();
  }),
);
onScopeDispose(stopWaitingForDiscovery);

function handleDiscover(): void {
  discoverLoading.value = true;
  discoveryTimeout = setTimeout(() => {
    stopWaitingForDiscovery();
    router.reload({ only: ['discovery'] });
  }, DISCOVERY_TIMEOUT_MS);
  router.post(
    route('documents.discover'),
    {},
    {
      preserveScroll: true,
      // A fresh page instance would lose the spinner.
      preserveState: true,
      onError: stopWaitingForDiscovery,
    },
  );
}

const documentToHide = ref<DocumentSearchResult | null>(null);

const hideDescription = computed(() =>
  $t('„:title“ nebebus rodomas vusa.lt, o jo vieša SharePoint nuoroda bus atšaukta.', {
    title: documentToHide.value?.title ?? '',
  }),
);

function handleHide(): void {
  if (!documentToHide.value) return;
  const { id } = documentToHide.value;
  router.post(
    route('documents.status'),
    { document_ids: [Number(id)], status: 'hidden' },
    {
      preserveScroll: true,
      onSuccess: () => {
        rowAbilities.invalidate([id]);
        documentToHide.value = null;
        source?.refresh();
      },
    },
  );
}

const rowAbilities = useRowAbilities(
  'documents',
  () => source?.items.value.map((item) => item.id) ?? [],
);
</script>
