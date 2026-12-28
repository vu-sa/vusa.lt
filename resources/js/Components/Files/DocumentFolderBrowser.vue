<template>
  <div
    ref="browser"
    class="flex min-w-0 flex-col gap-3 lg:gap-4"
    data-slot="document-folder-browser"
  >
    <Head :title />

    <CollectionTitleBand :eyebrow :title :lead>
      <template v-if="$slots.actions" #actions>
        <slot name="actions" />
      </template>
    </CollectionTitleBand>

    <section
      class="flex flex-col gap-2 border-y border-border py-3 lg:gap-3 lg:py-4"
      :aria-label="$t('Paieška ir filtrai')"
    >
      <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
        <SpotlightPopover
          :title="$t('Visi SharePoint failai vienoje vietoje')"
          :description="
            $t(
              'Žiūrėk failus sąrašu arba SharePoint aplankais. Būseną keisk paspaudęs ją eilutėje.',
            )
          "
          :is-dismissed="layoutSpotlight.isDismissed.value"
          @dismiss="layoutSpotlight.dismiss()"
        >
          <SegmentedToggle
            voice="sentence"
            :model-value="effectiveLayout"
            :options="
              layoutOptions.map((option) => ({
                ...option,
                disabled: option.value === 'folders' && status === 'removed',
              }))
            "
            :label="$t('Rodinys')"
            data-slot="document-layout-switch"
            @update:model-value="setLayout"
          />
        </SpotlightPopover>

        <!-- Files gone from SharePoint are listed from the whole archive, so no folder applies. -->
        <nav
          v-if="status !== 'removed'"
          :aria-label="$t('Aplanko kelias')"
          class="flex min-w-0 basis-full flex-wrap items-center gap-1 text-sm sm:flex-1 sm:basis-auto"
        >
          <PathBreadcrumb
            :crumbs="listing?.breadcrumbs ?? []"
            :root-label="$t('SharePoint')"
            root-path=""
            @navigate="openFolder"
          />
        </nav>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <SearchField
          v-model="search"
          :placeholder="$t('Ieškoti šiame aplanke...')"
          class="flex-1 basis-64"
        />
        <Select
          v-if="contentTypes.length > 0"
          :model-value="contentType ?? ALL_TYPES"
          @update:model-value="setContentType"
        >
          <SelectTrigger class="w-full sm:w-56" :aria-label="$t('Rūšis')">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem :value="ALL_TYPES">
              {{ $t('Visos rūšys') }}
            </SelectItem>
            <SelectItem v-for="type in contentTypes" :key="type" :value="type">
              {{ type }}
            </SelectItem>
          </SelectContent>
        </Select>
      </div>

      <div data-slot="document-status-filter">
        <CollectionQuickFilters :filters="statusFilters" @toggle="toggleStatus" />
      </div>

      <p
        v-if="titlesReadOnly"
        class="flex items-start gap-2 text-xs text-muted-foreground"
        data-slot="document-titles-read-only"
      >
        <Info class="mt-px size-3.5 shrink-0" aria-hidden="true" />
        {{ $t('files.ui.titles_read_only') }}
      </p>
    </section>

    <p
      v-if="error"
      class="border-l-2 border-status-danger bg-status-danger-surface px-4 py-3 text-sm text-status-danger"
      role="alert"
    >
      {{ error }}
    </p>

    <CollectionSkeleton v-else-if="!listing" />

    <!-- The bar overlays the list, so loading a folder never pushes it down. -->
    <div v-else :class="['relative', !tableShown && '-mt-3 lg:-mt-4']">
      <TopProgressBar :active="loading" class="absolute inset-x-0 top-0 z-10" />

      <template v-if="listing.folders.length > 0 || listing.files.length > 0">
        <!-- Fixed layout: a long title or path wraps or truncates instead of widening the table. -->
        <TableFrame v-if="showTable" ref="tableFrame" data-slot="document-folder-table">
          <Table
            class="table-fixed"
            :style="{ minWidth: `calc(${TABLE_COLUMNS_REM}rem + ${actionsWidth})` }"
          >
            <TableHeader>
              <TableRow>
                <TableHead v-if="selectableFiles.length > 0" class="w-10">
                  <Checkbox
                    :model-value="allSelected"
                    :aria-label="$t('Pažymėti visus')"
                    @update:model-value="toggleAll"
                  />
                </TableHead>
                <TableHead>{{ $t('Pavadinimas') }}</TableHead>
                <TableHead class="w-28">
                  {{ $t('Data') }}
                </TableHead>
                <TableHead class="w-36 xl:w-44">
                  {{ $t('Rūšis') }}
                </TableHead>
                <TableHead class="w-36 xl:w-44">
                  {{ $t('Institucija') }}
                </TableHead>
                <TableHead class="w-40">
                  {{ $t('Būsena') }}
                </TableHead>
                <TableHead :class="headClass()" :style="{ width: actionsWidth }">
                  <span class="sr-only">{{ $t('common.actions') }}</span>
                </TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <TableRow
                v-for="folder in listing.folders"
                :key="folder.path"
                class="cursor-pointer"
                data-slot="document-folder"
                @click="openFolder(folder.path)"
              >
                <TableCell v-if="selectableFiles.length > 0" />
                <TableCell colspan="4">
                  <!-- The row is clickable for pointers; the button makes it reachable by keyboard. -->
                  <button
                    type="button"
                    class="inline-flex min-h-11 max-w-full items-center gap-2 font-medium hover:text-brand"
                    @click.stop="openFolder(folder.path)"
                  >
                    <Folder class="size-4 shrink-0 text-brand" aria-hidden="true" />
                    <span class="truncate">{{ folder.name }}</span>
                  </button>
                </TableCell>
                <TableCell colspan="2" class="text-right text-xs text-muted-foreground">
                  {{ folderSummary(folder.counts) }}
                </TableCell>
              </TableRow>
              <TableRow
                v-for="file in listing.files"
                :key="file.id"
                data-slot="document-file"
                class="group"
                :class="
                  file.removed_from_sharepoint_at &&
                  'text-muted-foreground [&_a]:text-muted-foreground'
                "
              >
                <TableCell v-if="selectableFiles.length > 0">
                  <Checkbox
                    v-if="isSelectable(file)"
                    :model-value="selectedIds.has(file.id)"
                    :aria-label="$t('Pažymėti')"
                    @update:model-value="toggleSelected(file.id)"
                  />
                </TableCell>
                <TableCell>
                  <!-- Icons sit in the left gutter, so title, file name and folder start on one line. -->
                  <div class="relative pl-6">
                    <component
                      :is="fileHref(file) ? 'a' : 'span'"
                      :href="safeHref(fileHref(file))"
                      class="line-clamp-2 font-medium break-words hover:text-brand"
                      data-collection-open
                    >
                      <component
                        :is="file.removed_from_sharepoint_at ? CircleX : getFileIcon(file.name)"
                        class="absolute top-0.5 left-0 size-4 text-muted-foreground"
                        aria-hidden="true"
                      />
                      <span v-if="file.removed_from_sharepoint_at" class="sr-only"
                        >{{ $t('Pašalintas iš SharePoint') }}:</span
                      >
                      {{ file.title || file.name }}
                    </component>
                    <p
                      v-if="file.title && file.title !== file.name"
                      class="mt-0.5 truncate text-xs text-muted-foreground"
                    >
                      {{ file.name }}
                    </p>
                    <p
                      v-if="folderOf(file)"
                      class="relative mt-1 min-w-0 text-xs text-muted-foreground"
                      :title="file.sharepoint_path ?? undefined"
                      data-slot="document-file-folder"
                    >
                      <Folder class="absolute top-0 -left-6 size-4" aria-hidden="true" />
                      <span class="block truncate">{{ folderOf(file) }}</span>
                    </p>
                    <p
                      v-if="linkState(file) === 'failed'"
                      class="flex flex-wrap items-center gap-x-2 text-xs text-status-danger"
                      data-slot="document-link-failed"
                    >
                      {{ $t('Nepavyko sukurti viešos nuorodos') }}
                      <button
                        v-if="file.can.update"
                        type="button"
                        class="font-semibold underline underline-offset-2 disabled:opacity-50 pointer-coarse:min-h-11"
                        :disabled="busyIds.has(file.id)"
                        :title="file.sync_error_message ?? undefined"
                        @click="retryLink(file)"
                      >
                        {{ $t('common.try_again') }}
                      </button>
                    </p>
                    <p
                      v-else-if="linkState(file) === 'pending'"
                      class="text-xs text-muted-foreground"
                      data-slot="document-link-pending"
                    >
                      {{ $t('Vieša nuoroda dar nesukurta') }}
                    </p>
                    <p
                      v-if="file.problems.length > 0"
                      class="text-xs text-status-attention"
                      data-slot="document-problems"
                    >
                      {{ problemSummary(file) }}
                    </p>
                  </div>
                </TableCell>
                <TableCell class="text-xs tabular-nums">
                  {{ file.document_date ? formatDate(file.document_date) : '—' }}
                </TableCell>
                <TableCell class="text-xs break-words">
                  {{ file.content_type ?? '—' }}
                </TableCell>
                <TableCell class="text-xs break-words">
                  {{ file.institution?.name ?? '—' }}
                </TableCell>
                <TableCell>
                  <DocumentFileStatus :file :busy="busyIds.has(file.id)" @status="requestStatus" />
                </TableCell>
                <TableCell :class="cellClass()">
                  <div ref="actionGroups" class="ml-auto w-max">
                    <DocumentFileActions
                      :file
                      @delete="requestDelete([$event])"
                      @title="editTitle"
                    />
                  </div>
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
        </TableFrame>

        <CollectionRowList
          v-else
          :items="folderRows"
          :item-key="(row) => row.key"
          frame="panel"
          data-slot="document-folder-list"
        >
          <template #default="{ item: row }">
            <button
              v-if="row.kind === 'folder'"
              type="button"
              :class="[ROW_LINK_CLASS, 'min-h-14 items-center']"
              data-slot="document-folder"
              @click="openFolder(row.folder.path)"
            >
              <Folder class="size-5 shrink-0 text-brand" aria-hidden="true" />
              <span class="min-w-0 flex-1 truncate font-medium">{{ row.folder.name }}</span>
              <ChevronRight class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
            </button>
            <template v-else>
              <CollectionRow
                :actions="documentFileActions(row.file)"
                :class="[
                  ROW_PADDING_CLASS,
                  row.file.removed_from_sharepoint_at &&
                    'text-muted-foreground [&_a]:text-muted-foreground',
                ]"
                data-slot="document-file"
                @select="(key) => selectFileAction(row.file, key)"
              >
                <template v-if="isSelectable(row.file)" #lead>
                  <Checkbox
                    class="pointer-coarse:size-6"
                    :model-value="selectedIds.has(row.file.id)"
                    :aria-label="$t('Pažymėti')"
                    @update:model-value="toggleSelected(row.file.id)"
                  />
                </template>
                <div class="relative min-w-0 flex-1 pl-6">
                  <component
                    :is="fileHref(row.file) ? 'a' : 'span'"
                    :href="safeHref(fileHref(row.file))"
                    class="block truncate font-medium hover:text-brand"
                    data-collection-open
                  >
                    <component
                      :is="
                        row.file.removed_from_sharepoint_at ? CircleX : getFileIcon(row.file.name)
                      "
                      class="absolute top-0.5 left-0 size-4 text-muted-foreground"
                      aria-hidden="true"
                    />
                    <span v-if="row.file.removed_from_sharepoint_at" class="sr-only"
                      >{{ $t('Pašalintas iš SharePoint') }}:</span
                    >
                    {{ row.file.title || row.file.name }}
                  </component>
                  <p
                    v-if="row.file.title && row.file.title !== row.file.name"
                    class="mt-0.5 truncate text-xs text-muted-foreground"
                  >
                    {{ row.file.name }}
                  </p>
                  <div
                    class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground"
                  >
                    <span
                      v-if="folderOf(row.file)"
                      class="inline-flex min-w-0 items-center gap-1.5"
                      :title="row.file.sharepoint_path ?? undefined"
                    >
                      <Folder class="size-4 shrink-0" aria-hidden="true" />
                      <span class="truncate">{{ folderOf(row.file) }}</span>
                    </span>
                    <span v-if="folderOf(row.file) && row.file.document_date" aria-hidden="true"
                      >·</span
                    >
                    <span v-if="row.file.document_date" class="tabular-nums">{{
                      formatDate(row.file.document_date)
                    }}</span>
                    <span
                      v-if="row.file.content_type && (folderOf(row.file) || row.file.document_date)"
                      aria-hidden="true"
                      >·</span
                    >
                    <span v-if="row.file.content_type">{{ row.file.content_type }}</span>
                    <span
                      v-if="
                        row.file.institution &&
                        (folderOf(row.file) || row.file.document_date || row.file.content_type)
                      "
                      aria-hidden="true"
                      >·</span
                    >
                    <span v-if="row.file.institution">{{ row.file.institution.name }}</span>
                    <span
                      v-if="linkState(row.file) === 'failed'"
                      class="inline-flex flex-wrap items-center gap-x-2 text-status-danger"
                      data-slot="document-link-failed"
                    >
                      {{ $t('Nepavyko sukurti viešos nuorodos') }}
                      <button
                        v-if="row.file.can.update"
                        type="button"
                        class="font-semibold underline underline-offset-2 disabled:opacity-50 pointer-coarse:min-h-11"
                        :disabled="busyIds.has(row.file.id)"
                        @click="retryLink(row.file)"
                      >
                        {{ $t('common.try_again') }}
                      </button>
                    </span>
                    <span
                      v-else-if="linkState(row.file) === 'pending'"
                      data-slot="document-link-pending"
                    >
                      {{ $t('Vieša nuoroda dar nesukurta') }}
                    </span>
                    <span
                      v-if="row.file.problems.length > 0"
                      class="inline-flex items-center gap-1 text-status-attention"
                      data-slot="document-problems"
                    >
                      <TriangleAlert class="size-3 shrink-0" aria-hidden="true" />
                      {{ problemSummary(row.file) }}
                    </span>
                  </div>
                </div>
                <div class="mt-1.5">
                  <DocumentFileStatus
                    :file="row.file"
                    :busy="busyIds.has(row.file.id)"
                    @status="requestStatus"
                  />
                </div>
              </CollectionRow>
            </template>
          </template>
        </CollectionRowList>
      </template>

      <EmptyState
        v-else
        :mode="debouncedSearch.trim() ? 'no-results' : 'empty'"
        :icon="DocumentIcon"
        :title="emptyTitle"
        @clear="search = ''"
      />

      <div v-if="listing.next_offset !== null" class="mt-3 flex justify-center">
        <Button
          variant="outline"
          voice="sentence"
          :disabled="loading"
          data-slot="document-folder-more"
          @click="loadMore"
        >
          {{ $t('common.show_more') }}
        </Button>
      </div>
    </div>

    <CollectionSelectionBar
      v-if="selectedFiles.length > 0"
      :count="selectedFiles.length"
      :count-label="$t('Pažymėta')"
      @clear="selectedIds = new Set()"
    >
      <Button
        v-if="status === 'removed'"
        variant="destructive"
        size="sm"
        voice="sentence"
        data-slot="document-bulk-delete"
        @click="requestDelete(selectedFiles)"
      >
        <Trash2 aria-hidden="true" />
        {{ $t('common.delete') }}
      </Button>
      <template v-else>
        <Button
          v-if="bulkChoices.publish"
          variant="outline"
          size="sm"
          voice="sentence"
          data-slot="document-bulk-publish"
          @click="requestStatus(selectedFiles, DocumentStatus.Published)"
        >
          <Eye aria-hidden="true" />
          {{ $t('Paskelbti') }}
        </Button>
        <Button
          v-if="bulkChoices.hide"
          variant="outline"
          size="sm"
          voice="sentence"
          data-slot="document-bulk-hide"
          @click="requestStatus(selectedFiles, DocumentStatus.Hidden)"
        >
          <EyeOff aria-hidden="true" />
          {{ $t('Paslėpti') }}
        </Button>
      </template>
    </CollectionSelectionBar>
  </div>

  <SheetForm
    :open="titleFile !== null"
    :title="$t('files.ui.edit_document_title')"
    :dirty="documentTitle.trim() !== initialTitle"
    :disabled="!titleVersion || !documentTitle.trim() || documentTitle.trim() === initialTitle"
    :processing="savingTitle || loadingTitle"
    initial-focus="document-title"
    @update:open="!$event && (titleFile = null)"
    @submit="saveTitle"
  >
    <Skeleton v-if="loadingTitle" class="h-11" />
    <FormFieldWrapper
      v-else
      id="document-title"
      :label="$t('forms.fields.title')"
      :error="titleError"
      required
    >
      <Input
        id="document-title"
        v-model="documentTitle"
        maxlength="255"
        :readonly="!titleVersion"
      />
    </FormFieldWrapper>
  </SheetForm>

  <ConfirmDialog
    :open="publishCandidates.length > 0"
    :title="$t('Paskelbti be visų duomenų?')"
    :description="publishWarning"
    :confirm-label="$t('Vis tiek paskelbti')"
    @update:open="!$event && (publishCandidates = [])"
    @confirm="updateStatus(publishCandidates, DocumentStatus.Published)"
  />

  <ConfirmDialog
    :open="deleteCandidates.length > 0"
    :title="$t('Ištrinti dokumentus (:count)?', { count: String(deleteCandidates.length) })"
    :description="
      $t(
        'Jų failų SharePoint nebėra. Įrašai ir jų sąsajos su posėdžiais bus ištrinti visam laikui.',
      )
    "
    :confirm-label="$t('common.delete')"
    destructive
    @update:open="!$event && (deleteCandidates = [])"
    @confirm="deleteFiles(deleteCandidates)"
  />
</template>

<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
  CircleX,
  ChevronRight,
  Eye,
  EyeOff,
  Folder,
  FolderTree,
  Info,
  List,
  Trash2,
  TriangleAlert,
} from '@lucide/vue';
import { refDebounced, useElementSize, useStorage } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';
import { toast } from 'vue-sonner';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import CollectionQuickFilters from '@/Components/Collection/CollectionQuickFilters.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import CollectionSelectionBar from '@/Components/Collection/CollectionSelectionBar.vue';
import CollectionTitleBand from '@/Components/Collection/CollectionTitleBand.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import { ROW_LINK_CLASS, ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import TableFrame from '@/Components/Collection/TableFrame.vue';
import type { CollectionQuickFilter } from '@/Components/Collection/types';
import { useActionsColumn } from '@/Components/Collection/useActionsColumn';
import PathBreadcrumb from '@/Components/FileManager/Components/PathBreadcrumb.vue';
import { DocumentIcon } from '@/Components/icons';
import {
  SheetForm,
  CollectionSkeleton,
  ConfirmDialog,
  EmptyState,
  TopProgressBar,
} from '@/Components/Patterns';
import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { Input } from '@/Components/ui/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/Components/ui/select';
import { Skeleton } from '@/Components/ui/skeleton';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/Components/ui/table';
import { apiRequest } from '@/Composables/apiRequest';
import { useApiMutation } from '@/Composables/useApi';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import { DocumentStatus } from '@/Types/enums';
import { formatDate } from '@/Utils/dateTime';
import { getFileIcon } from '@/Utils/fileIcons';
import { safeHref } from '@/Utils/safeHref';

import { documentFileActions } from './documentFileActions';
import DocumentFileActions from './DocumentFileActions.vue';
import DocumentFileStatus from './DocumentFileStatus.vue';
import { linkState } from './linkState';
import type {
  DocumentFolderListing,
  DocumentFolderRow,
  DocumentProblem,
  DocumentStatusFilter,
} from './types';

const fileHref = (file: DocumentFolderRow) =>
  file.can.update && !file.removed_from_sharepoint_at
    ? route('documents.edit', file.id)
    : (file.public_url ?? undefined);

const props = defineProps<{
  eyebrow: string;
  title: string;
  lead?: string;
  /** Files waiting for a decision, and files gone from SharePoint, across everything the user manages. */
  pendingCount: number;
  removedCount: number;
  /** Changes when a SharePoint check finishes, so newly found files show up. */
  refreshKey?: string | null;
  /** Counts (`pending`, `removed`) a finished check just changed. */
  changedCounts?: ReadonlySet<string>;
  /** This environment may not write to the SharePoint archive, so no row offers the title pencil. */
  titlesReadOnly?: boolean;
}>();

defineSlots<{
  actions?: () => unknown;
}>();

defineExpose({ refresh: () => load({ refresh: true }) });

type Layout = 'list' | 'folders';
const STATUSES: DocumentStatusFilter[] = ['all', 'pending', 'published', 'hidden', 'removed'];
const ALL_TYPES = '__all';
/** Files per answer; a refresh asks again for everything shown, up to the API's cap. */
const PAGE_SIZE = 100;
const REFRESH_LIMIT = 500;

const initialParams = new URLSearchParams(window.location.search);
// Absent until the first answer: the server opens the folder holding the user's files.
const path = ref<string | null>(initialParams.get('path'));
const status = ref<DocumentStatusFilter>(
  STATUSES.find((value) => value === initialParams.get('status')) ?? 'all',
);
const contentType = ref<string | null>(initialParams.get('type'));
const contentTypes = ref<string[]>([]);

const storedLayout = useStorage<Layout>('documents-layout', 'list');
const urlLayout = initialParams.get('layout');
if (urlLayout === 'list' || urlLayout === 'folders') storedLayout.value = urlLayout;
// Files gone from SharePoint have no folder worth browsing.
const effectiveLayout = computed<Layout>(() =>
  status.value === 'removed' ? 'list' : storedLayout.value,
);

const layoutSpotlight = useFeatureSpotlight('documents-layout-v1');
const layoutOptions = computed(() => [
  { value: 'list' as const, label: $t('Sąrašas'), icon: List },
  { value: 'folders' as const, label: $t('Aplankai'), icon: FolderTree },
]);

const MIN_TABLE_WIDTH = 992;
const { width } = useElementSize(useTemplateRef<HTMLElement>('browser'), undefined, {
  box: 'border-box',
});
const showTable = computed(() => width.value >= MIN_TABLE_WIDTH);
/** The other columns at their narrowest, with 16rem for the title. */
const TABLE_COLUMNS_REM = 53.5;
const tableFrame = useTemplateRef<InstanceType<typeof TableFrame>>('tableFrame');
const tableShown = computed(() => tableFrame.value !== null);
const { actionGroups, actionsWidth, headClass, cellClass } = useActionsColumn(
  computed(() => tableFrame.value?.scroller ?? null),
);
const search = ref('');
const debouncedSearch = refDebounced(search, 300);
/**
 * Where a file lives, relative to the open folder (whose path the breadcrumb already shows): nothing
 * for its own files, the subfolder for one level down, "first / … / last" deeper. The full path is on hover.
 */
function folderOf(file: DocumentFolderRow): string | null {
  const base = listing.value?.path ?? '';
  const full = file.sharepoint_path ?? '';
  const relative =
    base === ''
      ? full
      : full.startsWith(`${base}/`)
        ? full.slice(base.length + 1)
        : full === base
          ? ''
          : full;
  const segments = relative.split('/').filter(Boolean);

  if (segments.length === 0) return null;

  return segments.length <= 2 ? segments.join(' / ') : `${segments[0]} / … / ${segments.at(-1)}`;
}

const listing = ref<DocumentFolderListing | null>(null);
const folderRows = computed(() => [
  ...(listing.value?.folders ?? []).map((folder) => ({
    kind: 'folder' as const,
    key: `folder-${folder.path}`,
    folder,
  })),
  ...(listing.value?.files ?? []).map((file) => ({
    kind: 'file' as const,
    key: `file-${file.id}`,
    file,
  })),
]);
const loading = ref(false);
const error = ref<string | null>(null);
let latestRequest = 0;

/**
 * `offset` appends the next files. `refresh` re-reads everything shown, without the loading bar,
 * so files found or changed meanwhile appear and the scroll position stays.
 */
async function load(options: { offset?: number; refresh?: boolean } = {}): Promise<void> {
  // A refresh never cancels, nor outlives, a load the user asked for.
  if (options.refresh && loading.value) return;
  const current = options.refresh ? latestRequest : ++latestRequest;
  const url = new URL(route('api.v1.admin.documents.folder'), window.location.origin);

  if (path.value !== null) url.searchParams.set('path', path.value);
  if (effectiveLayout.value === 'list') url.searchParams.set('flat', '1');
  if (status.value !== 'all') url.searchParams.set('show', status.value);
  if (contentType.value) url.searchParams.set('content_type', contentType.value);
  if (debouncedSearch.value.trim()) url.searchParams.set('search', debouncedSearch.value.trim());
  if (options.offset) url.searchParams.set('offset', String(options.offset));
  if (options.refresh && listing.value) {
    url.searchParams.set(
      'limit',
      String(Math.min(REFRESH_LIMIT, Math.max(PAGE_SIZE, listing.value.files.length))),
    );
  }

  if (!options.refresh) {
    loading.value = true;
    error.value = null;
  }

  try {
    const { ok, data, message, body, status } = await apiRequest<DocumentFolderListing>(
      url.toString(),
    );
    if (status === 0) throw new TypeError(message ?? 'Network error');
    if (body === null) throw new SyntaxError('Unexpected end of JSON input');
    if (!ok || !data) {
      throw new Error(message ?? $t('Nepavyko įkelti aplanko.'));
    }

    if (current !== latestRequest) return;

    if (options.offset && listing.value) {
      listing.value = {
        ...listing.value,
        files: [...listing.value.files, ...data.files],
        next_offset: data.next_offset,
      };
      return;
    }

    listing.value = data;
    path.value = data.path;
    // Search answers carry no type list; keep the folder's.
    if (!debouncedSearch.value.trim()) contentTypes.value = data.content_types;
    // Files no longer listed cannot stay selected.
    const listed = new Set(data.files.map((file) => file.id));
    selectedIds.value = new Set([...selectedIds.value].filter((id) => listed.has(id)));
    if (!options.refresh) syncUrl();
  } catch (cause) {
    // A failed background refresh keeps what is shown; the next one may succeed.
    if (current === latestRequest && !options.refresh)
      error.value = cause instanceof Error ? cause.message : $t('Nepavyko įkelti aplanko.');
  } finally {
    if (current === latestRequest && !options.refresh) loading.value = false;
  }
}

function syncUrl(): void {
  const url = new URL(window.location.href);
  url.searchParams.set('path', path.value ?? '');
  url.searchParams.set('layout', effectiveLayout.value);
  if (status.value !== 'all') url.searchParams.set('status', status.value);
  else url.searchParams.delete('status');
  if (contentType.value) url.searchParams.set('type', contentType.value);
  else url.searchParams.delete('type');
  window.history.replaceState(window.history.state, '', url.toString());
}

/** A new view of the files: nothing selected carries over. */
function reset(): void {
  selectedIds.value = new Set();
  void load();
}

function openFolder(next: string): void {
  search.value = '';
  path.value = next;
  reset();
}

function setLayout(next: Layout): void {
  storedLayout.value = next;
  void layoutSpotlight.dismiss();
  reset();
}

/** Choosing the active status again goes back to every file. */
function toggleStatus(id: string): void {
  status.value = status.value === id ? 'all' : (STATUSES.find((value) => value === id) ?? 'all');
  reset();
}

function setContentType(next: unknown): void {
  contentType.value = typeof next === 'string' && next !== ALL_TYPES ? next : null;
  reset();
}

const statusFilters = computed<CollectionQuickFilter[]>(() => [
  {
    id: 'pending',
    label: quickFilterLabel($t('Laukia'), props.pendingCount),
    active: status.value === 'pending',
    changed: props.changedCounts?.has('pending'),
  },
  { id: 'published', label: $t('Paskelbti'), active: status.value === 'published' },
  { id: 'hidden', label: $t('Paslėpti'), active: status.value === 'hidden' },
  // Offered only while there is something to clear up.
  ...(props.removedCount > 0 || status.value === 'removed'
    ? [
        {
          id: 'removed',
          label: quickFilterLabel($t('Pašalinti iš SharePoint'), props.removedCount),
          active: status.value === 'removed',
          changed: props.changedCounts?.has('removed'),
        },
      ]
    : []),
]);

const emptyTitle = computed(() => {
  if (search.value) return $t('common.nothing_found');

  return {
    all: effectiveLayout.value === 'folders' ? $t('Aplankas tuščias') : $t('Failų čia nėra'),
    pending: $t('Laukiančių failų čia nėra'),
    published: $t('Paskelbtų failų čia nėra'),
    hidden: $t('Paslėptų failų čia nėra'),
    removed: $t('Iš SharePoint pašalintų failų nėra'),
  }[status.value];
});

function loadMore(): void {
  if (listing.value?.next_offset) void load({ offset: listing.value.next_offset });
}

watch(debouncedSearch, () => reset());
watch(
  () => props.refreshKey,
  () => void load({ refresh: true }),
);
onMounted(() => void load());

function folderSummary(counts: Record<'published' | 'pending' | 'hidden', number>): string {
  return [
    counts.pending > 0 ? $t(':count laukia', { count: counts.pending }) : null,
    counts.published > 0 ? $t(':count paskelbta', { count: counts.published }) : null,
    counts.hidden > 0 ? $t(':count paslėpta', { count: counts.hidden }) : null,
  ]
    .filter(Boolean)
    .join(' · ');
}

const problemLabels: Record<DocumentProblem, string> = {
  institution: 'padalinys',
  unknown_institution: 'padalinys',
  content_type: 'turinio rūšis',
  document_date: 'data',
  language: 'kalba',
};

function problemSummary(file: DocumentFolderRow): string {
  return `${$t('Trūksta')}: ${[...new Set(file.problems.map((problem) => $t(problemLabels[problem])))].join(', ')}`;
}

// Selection
const selectedIds = ref(new Set<number>());
const isSelectable = (file: DocumentFolderRow): boolean =>
  file.can.update && (status.value === 'removed') === Boolean(file.removed_from_sharepoint_at);
const selectableFiles = computed(() => listing.value?.files.filter(isSelectable) ?? []);
const selectedFiles = computed(() =>
  selectableFiles.value.filter((file) => selectedIds.value.has(file.id)),
);
const allSelected = computed(
  () =>
    selectableFiles.value.length > 0 && selectedFiles.value.length === selectableFiles.value.length,
);
/** Offer only a change that does something: a waiting file can go either way. */
const bulkChoices = computed(() => ({
  publish: selectedFiles.value.some((file) => file.status !== DocumentStatus.Published),
  hide: selectedFiles.value.some((file) => file.status !== DocumentStatus.Hidden),
}));

function toggleSelected(id: number): void {
  const next = new Set(selectedIds.value);
  if (!next.delete(id)) next.add(id);
  selectedIds.value = next;
}

function toggleAll(): void {
  selectedIds.value = allSelected.value
    ? new Set()
    : new Set(selectableFiles.value.map((file) => file.id));
}

// Mutations
/** Files with a request in flight; their controls wait, so a double click sends nothing twice. */
const busyIds = ref(new Set<number>());
let mutations: Promise<unknown> = Promise.resolve();

/**
 * One request at a time, each read before the next starts: concurrent requests on a shared
 * fetch would abort one another.
 */
function mutate<T>(
  ids: number[],
  url: string,
  method: 'POST' | 'DELETE',
  body?: unknown,
): Promise<T | null> {
  if (ids.some((id) => busyIds.value.has(id))) return Promise.resolve(null);
  busyIds.value = new Set([...busyIds.value, ...ids]);

  const run = async (): Promise<T | null> => {
    try {
      const request = useApiMutation<T>(url, method, body);
      await request.execute();

      return request.data.value ?? null;
    } finally {
      busyIds.value = new Set([...busyIds.value].filter((id) => !ids.includes(id)));
    }
  };
  const result = mutations.then(run, run);
  mutations = result.catch(() => null);

  return result;
}

function replaceRows(rows: DocumentFolderRow[]): void {
  if (!listing.value) return;

  const byId = new Map(rows.map((row) => [row.id, row]));
  listing.value = {
    ...listing.value,
    files: listing.value.files.map((file) => byId.get(file.id) ?? file),
  };
}

/** Folder counts, filters and the waiting count follow; the changed rows are already shown. */
async function afterChange(): Promise<void> {
  await load({ refresh: true });
  router.reload({ only: ['discovery'] });
  pollLinks();
}

const titleFile = ref<DocumentFolderRow | null>(null);
const documentTitle = ref('');
const initialTitle = ref('');
const titleVersion = ref<string>();
const loadingTitle = ref(false);
const titleError = ref<string>();
const savingTitle = ref(false);

function selectFileAction(file: DocumentFolderRow, key: string): void {
  if (key === 'delete') requestDelete([file]);
  if (key === 'title') editTitle(file);
}

async function editTitle(file: DocumentFolderRow): Promise<void> {
  if (!file.can.edit_title || loadingTitle.value || savingTitle.value) return;

  titleFile.value = file;
  initialTitle.value = file.title || file.name;
  documentTitle.value = initialTitle.value;
  titleVersion.value = undefined;
  titleError.value = undefined;
  loadingTitle.value = true;

  try {
    const result = await apiRequest<{ title: string; version: string }>(
      route('api.v1.admin.documents.editTitle', file.id),
    );
    if (titleFile.value?.id !== file.id) return;
    if (!result.ok || !result.data) {
      titleError.value = (result.status > 0 ? result.message : null) ?? $t('common.request_failed');
      return;
    }

    initialTitle.value = result.data.title;
    documentTitle.value = result.data.title;
    titleVersion.value = result.data.version;
  } finally {
    loadingTitle.value = false;
    await nextTick();
    if (titleFile.value?.id === file.id) document.getElementById('document-title')?.focus();
  }
}

async function saveTitle(): Promise<void> {
  const file = titleFile.value;
  const title = documentTitle.value.trim();
  if (!file || !titleVersion.value || !title || title === initialTitle.value || savingTitle.value)
    return;

  savingTitle.value = true;
  titleError.value = undefined;
  try {
    const result = await apiRequest<DocumentFolderRow>(
      route('api.v1.admin.documents.title', file.id),
      {
        method: 'PATCH',
        body: { title, version: titleVersion.value },
      },
    );
    if (!result.ok || !result.data) {
      titleError.value =
        result.errors?.title?.[0] ??
        (result.status > 0 ? result.message : null) ??
        $t('common.request_failed');
      return;
    }

    replaceRows([result.data]);
    if (result.message) toast.success(result.message);
    titleFile.value = null;
    await load({ refresh: true });
  } finally {
    savingTitle.value = false;
  }
}

const publishCandidates = ref<DocumentFolderRow[]>([]);

const publishWarning = computed(() => {
  const incomplete = publishCandidates.value.filter((file) => file.problems.length > 0);

  return $t(
    'Trūksta SharePoint duomenų: :titles. Be jų dokumentą sunkiau rasti, o be padalinio jį tvarkyti galės tik visų padalinių dokumentų valdytojai.',
    {
      titles:
        incomplete
          .slice(0, 3)
          .map((file) => `„${file.title || file.name}“ (${problemSummary(file).toLowerCase()})`)
          .join(', ') + (incomplete.length > 3 ? '…' : ''),
    },
  );
});

/** Missing metadata never blocks publishing, but it is said out loud first. */
function requestStatus(files: DocumentFolderRow | DocumentFolderRow[], next: DocumentStatus): void {
  const list = Array.isArray(files) ? files : [files];

  if (next === DocumentStatus.Published && list.some((file) => file.problems.length > 0)) {
    publishCandidates.value = list;
    return;
  }

  void updateStatus(list, next);
}

/** A plain request, not a page visit, so the folder and scroll position stay put. */
async function updateStatus(files: DocumentFolderRow[], next: DocumentStatus): Promise<void> {
  publishCandidates.value = [];
  const ids = files.map((file) => file.id);
  const rows = await mutate<DocumentFolderRow[]>(
    ids,
    route('api.v1.admin.documents.status'),
    'POST',
    { document_ids: ids, status: next },
  );

  if (!rows) return;
  replaceRows(rows);
  selectedIds.value = new Set();
  await afterChange();
}

const deleteCandidates = ref<DocumentFolderRow[]>([]);

function requestDelete(files: DocumentFolderRow[]): void {
  deleteCandidates.value = files;
}

async function deleteFiles(files: DocumentFolderRow[]): Promise<void> {
  deleteCandidates.value = [];
  const ids = files.map((file) => file.id);
  const result = await mutate<{ ids: number[] }>(
    ids,
    route('api.v1.admin.documents.destroyRemoved'),
    'DELETE',
    { document_ids: ids },
  );

  if (!result) return;
  selectedIds.value = new Set();
  await afterChange();
}

// The link is created by a queued job, usually within seconds. Poll briefly rather than forever.
const LINK_POLL_MS = 3000;
const LINK_POLL_LIMIT = 20;
let linkPoll: ReturnType<typeof setTimeout> | null = null;

function stopLinkPolling(): void {
  if (linkPoll) clearTimeout(linkPoll);
  linkPoll = null;
}

function pollLinks(attempt = 1): void {
  stopLinkPolling();
  if (
    attempt > LINK_POLL_LIMIT ||
    !listing.value?.files.some((file) => linkState(file) === 'pending')
  )
    return;

  linkPoll = setTimeout(async () => {
    await load({ refresh: true });
    pollLinks(attempt + 1);
  }, LINK_POLL_MS);
}

onBeforeUnmount(stopLinkPolling);

async function retryLink(file: DocumentFolderRow): Promise<void> {
  const row = await mutate<DocumentFolderRow>(
    [file.id],
    route('api.v1.admin.documents.refresh', file.id),
    'POST',
  );

  if (row) replaceRows([row]);
  pollLinks();
}
</script>
