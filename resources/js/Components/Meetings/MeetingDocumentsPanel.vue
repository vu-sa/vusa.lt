<template>
  <OverviewSection
    variant="home"
    content-ruled
    :title="$t('Susieti dokumentai')"
    :icon="FileText"
    :count="documents.length || undefined"
    data-slot="meeting-documents-panel"
  >
    <template v-if="canLink || canPick" #actions>
      <MeetingPendingDocumentsDialog
        v-if="hasPending"
        :meeting-id
        :suggestions="pendingDocuments ?? []"
        @confirm="linkInTurn"
      />

      <FilePicker v-if="canPick && pickerAvailable" @pick="linkFromSharepoint">
        <template #trigger>
          <SectionHeaderAction
            tone="muted"
            :icon="FileUp"
            :label="$t('Pasirinkti iš SharePoint')"
            :disabled="picking"
            :data-loading="picking || undefined"
          />
        </template>
      </FilePicker>

      <CollectionSelectDialog
        v-if="canLink"
        v-model:open="pickerOpen"
        collection="documents"
        multiple
        :base-filter-by="documentFilter"
        :disabled-ids="linkedIds"
        :title="$t('Susieti dokumentą')"
        :description="$t('meetings.documents.picker_explainer')"
        :confirm-label="$t('Susieti')"
        :search-placeholder="$t('Ieškoti dokumento pagal pavadinimą...')"
        :empty-message="$t('meetings.documents.none_available')"
        @confirm="linkDocuments"
      >
        <template #trigger>
          <SectionHeaderAction :icon="Link2" :label="$t('Susieti dokumentą')" />
        </template>
      </CollectionSelectDialog>
    </template>

    <EmptyState
      v-if="documents.length === 0"
      :icon="FileText"
      :title="entityText('empty', 'document')"
      :description="$t('meetings.documents.empty_description')"
    />

    <CollectionRowList
      v-else
      :items="documents"
      frame="panel"
      :item-key="(document) => document.id"
    >
      <template #default="{ item: document }">
        <CollectionRow
          :actions="rowActions(document)"
          :class="ROW_PADDING_CLASS"
          data-slot="meeting-document-row"
          @select="(key) => selectRowAction(key, document)"
        >
          <template #lead>
            <component
              :is="getFileIcon(document.name || document.title || '')"
              class="size-4 shrink-0 text-muted-foreground"
              aria-hidden="true"
            />
          </template>
          <a
            v-if="document.anonymous_url"
            :href="safeHref(document.anonymous_url)"
            target="_blank"
            rel="noopener noreferrer"
            data-collection-open
            class="block truncate font-semibold text-foreground hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
            >{{ document.title || document.name }}</a
          >
          <span v-else class="block truncate font-semibold text-foreground">{{
            document.title || document.name
          }}</span>
          <span class="mt-0.5 flex items-center gap-1.5 text-xs text-muted-foreground">
            <!-- SharePoint records each file's language, and a body's paperwork is often
                 filed in both — so say which this one is. -->
            <span
              v-if="languageLabel(document)"
              class="rounded-sm border border-border px-1 py-px text-2xs font-semibold tracking-wide uppercase"
              >{{ languageLabel(document) }}</span
            >
            <span>
              {{ document.content_type }}
              <template v-if="document.document_date"> · {{ document.document_date }}</template>
            </span>
          </span>
        </CollectionRow>
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { FileText, FileUp, Link2, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import type { DocumentFolderRow } from '@/Components/Files';
import FilePicker from '@/Components/Files/Sharepoint/FilePicker.vue';
import {
  isPickerAvailable,
  pickedDocuments,
  type Item,
} from '@/Components/Files/Sharepoint/picker';
import { EmptyState, OverviewSection, SectionHeaderAction } from '@/Components/Patterns';
import { CollectionSelectDialog, type NormalizedSearchHit } from '@/Components/Pickers';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { entityText } from '@/Utils/entityText';
import { getFileIcon } from '@/Utils/fileIcons';
import { safeHref } from '@/Utils/safeHref';

import MeetingPendingDocumentsDialog from './MeetingPendingDocumentsDialog.vue';

export interface MeetingDocument {
  id: number;
  title: string | null;
  name: string | null;
  content_type: string | null;
  document_date: string | null;
  anonymous_url: string | null;
  /** Normalized `lt` / `en` / `unknown` — see Document::languageCode(). */
  language_code?: string | null;
  can_update?: boolean;
}

/** `unknown` earns no chip — an unlabelled file is not a claim about its language. */
const languageLabel = (document: MeetingDocument): string =>
  document.language_code && document.language_code !== 'unknown'
    ? document.language_code.toUpperCase()
    : '';

const props = defineProps<{
  meetingId: string;
  documents: MeetingDocument[];
  /** Institutions of the meeting; a document may only be linked from one of them… */
  institutionIds?: string[];
  /** …or from any institution of these tenants — internal bodies' paperwork is filed under
   *  the central institution of the same tenant, not under the body itself. */
  tenantShortnames?: string[];
  canLink?: boolean;
  canPick?: boolean;
  /** Whether the meeting may be edited; each document also needs its own `can_update`. */
  canUnlink?: boolean;
  /** Unpublished SharePoint files of the meeting's padaliniai, offered to publish and link. */
  pendingDocuments?: DocumentFolderRow[];
}>();

const hasPending = computed(() => Boolean(props.canLink && props.pendingDocuments?.length));

const pickerOpen = ref(false);

const documentFilter = computed(() => {
  const clauses: string[] = [];

  if (props.institutionIds?.length) {
    clauses.push(`institution_id:=[${props.institutionIds.map((id) => `\`${id}\``).join(',')}]`);
  }
  if (props.tenantShortnames?.length) {
    clauses.push(
      `tenant_shortname:=[${props.tenantShortnames.map((name) => `\`${name}\``).join(',')}]`,
    );
  }

  // The search joins this with the chosen facets by `&&`, which binds tighter than `||`.
  return clauses.length > 1 ? `(${clauses.join(' || ')})` : clauses[0];
});

/** Already-linked rows are shown as unselectable rather than silently failing on confirm. */
const linkedIds = computed(() => new Set(props.documents.map((document) => String(document.id))));

/** One at a time: a new Inertia visit cancels the one still in flight. */
const linkInTurn = ([documentId, ...rest]: number[]) => {
  if (documentId === undefined) {
    return;
  }
  router.post(
    route('meetings.documents.store', { meeting: props.meetingId }),
    { document_id: documentId },
    {
      preserveScroll: true,
      // A file already linked to another meeting is refused, not moved.
      onError: (errors) => errors.document_id && toast.error(errors.document_id),
      onFinish: () => linkInTurn(rest),
    },
  );
};

const linkDocuments = (hits: NormalizedSearchHit[]) => {
  linkInTurn(hits.map((hit) => Number(hit.recordId)));
  pickerOpen.value = false;
};

const pickerAvailable = computed(() => isPickerAvailable(usePage().props.app?.url));
const picking = ref(false);

/** The habit from before discovery: pick the protokolas in SharePoint; it is published and linked. */
const linkFromSharepoint = (items: Item[]) => {
  picking.value = true;
  router.post(
    route('meetings.documents.storeFromSharepoint', { meeting: props.meetingId }),
    { documents: pickedDocuments(items) },
    {
      preserveScroll: true,
      onError: (errors) => {
        const message = errors.documents ?? errors.document_id;
        if (message) toast.error(message);
      },
      onFinish: () => {
        picking.value = false;
      },
    },
  );
};

const rowActions = (document: MeetingDocument): AdminRecordAction[] => [
  ...(document.anonymous_url
    ? [
        {
          key: 'open',
          label: $t('common.open'),
          href: safeHref(document.anonymous_url),
          external: true,
          role: 'open' as const,
          primary: true,
        },
      ]
    : []),
  ...(props.canUnlink && document.can_update
    ? [{ key: 'unlink', label: $t('Atsieti dokumentą'), icon: X, destructive: true }]
    : []),
];

const selectRowAction = (key: string, document: MeetingDocument) => {
  if (key === 'unlink') unlink(document.id);
};

const unlink = (documentId: number) => {
  router.delete(
    route('meetings.documents.destroy', { meeting: props.meetingId, document: documentId }),
    { preserveScroll: true },
  );
};
</script>
