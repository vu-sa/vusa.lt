<template>
  <CollectionPage
    :create-action="
      can.create && !isDeleted
        ? { label: entityText('new', 'form'), href: route('forms.create') }
        : undefined
    "
    :row-actions="(item) => rowActions(item)"
    :source
    collection="forms"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="$t('Formos')"
    default-view="table"
    :available-views="['table', 'rows']"
    :item-key="formKey"
    :trash="{ resource: 'forms', count: deletedCount ?? 0, active: isDeleted }"
    :columns
    record-dates
    table-fixed
    :search-placeholder="entityText('search', 'form')"
    @row-action="(item, key) => selectRowAction(key, item)"
  >
    <template #row="{ item, actions: recordActions }">
      <CollectionRow
        :actions="recordActions"
        class="px-3 py-2.5 sm:px-4"
        @select="(key) => selectRowAction(key, item)"
      >
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2">
            <Link
              v-if="!isDeleted"
              :href="route('forms.show', item.id)"
              data-collection-open
              class="truncate font-medium hover:text-brand"
            >
              {{ localizedName(item) }}
            </Link>
            <span v-else class="truncate font-medium text-muted-foreground">{{
              localizedName(item)
            }}</span>
            <span
              v-if="localizedPath(item)"
              class="bg-muted px-1.5 py-0.5 font-mono text-xs text-muted-foreground"
            >
              /{{ localizedPath(item) }}
            </span>
          </div>
          <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
            <span v-if="item.tenant?.shortname" class="font-medium">{{
              item.tenant.shortname
            }}</span>
            <span v-if="item.tenant?.shortname">·</span>
            <span>{{ $t('Registracijos') }}: {{ item.registrations_count ?? 0 }}</span>
            <span>·</span>
            <span>{{ $t('Atnaujinta') }}: {{ formatRecordDate(item.updated_at) }}</span>
            <template v-if="item.usages.length">
              <span>·</span>
              <span class="min-w-0 truncate"
                >{{ $t('forms.fields.usages') }}: {{ usageSummary(item) }}</span
              >
            </template>
          </div>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <div v-if="column.key === 'name'" class="min-w-0">
        <Link
          v-if="!isDeleted"
          :href="route('forms.show', item.id)"
          data-collection-open
          class="block truncate font-medium hover:text-brand"
        >
          {{ localizedName(item) }}
        </Link>
        <span v-else class="block truncate font-medium text-muted-foreground">{{
          localizedName(item)
        }}</span>
      </div>

      <div v-else-if="column.key === 'path'" class="truncate">
        <span
          v-if="localizedPath(item)"
          class="bg-muted px-1.5 py-0.5 font-mono text-xs text-muted-foreground"
        >
          /{{ localizedPath(item) }}
        </span>
        <span v-else class="text-muted-foreground">—</span>
      </div>

      <span v-else-if="column.key === 'tenant'" class="truncate text-xs">
        {{ item.tenant?.shortname ?? '—' }}
      </span>

      <span v-else-if="column.key === 'registrations_count'" class="tabular-nums">
        {{ item.registrations_count ?? 0 }}
      </span>

      <span
        v-else-if="column.key === 'usages'"
        :class="['block truncate', !item.usages.length && 'text-muted-foreground']"
        :title="item.usages.map((usage) => usage.title).join(', ') || undefined"
      >
        {{ usageSummary(item) }}
      </span>
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
        :icon="FormIcon"
        :title="isDeleted ? entityText('empty_trash', 'form') : entityText('empty', 'form')"
        :description="
          isDeleted ? undefined : $t('Kurk naujas registracijos formas studentams ir nariams.')
        "
        :action-label="can.create && !isDeleted ? entityText('new', 'form') : undefined"
        @action="router.visit(route('forms.create'))"
      />
    </template>
  </CollectionPage>
  <CollectionConfirmAction
    :dialog="deleteActions.dialog.value"
    @confirm="deleteActions.confirm"
    @cancel="deleteActions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ExternalLink, Pencil, Trash2 } from '@lucide/vue';
import { getActiveLanguage, trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import { collectionCopyLinkAction } from '@/Components/Collection/collectionCopyLinkAction';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { FormIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState } from '@/Components/Patterns';
import {
  useDatabaseCollectionSource,
  type DatabaseFacetDefinition,
} from '@/Composables/useCollectionSource';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { formatRecordDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

import type { FormUsage } from './formUsages';

interface FormTranslation {
  lt: string;
  en: string;
}

interface FormRow {
  id: string;
  name: FormTranslation;
  description: FormTranslation;
  tenant_id: number;
  path: FormTranslation;
  publish_time: string | null;
  public_url: string | null;
  created_at: string;
  updated_at: string;
  deleted_at: string | null;
  registrations_count: number;
  usages: FormUsage[];
  force_delete_blocked_reason: string | null;
  tenant: { id: number; shortname: string };
  can: { view: boolean; update: boolean; delete: boolean };
}

const props = defineProps<{
  forms: {
    data: FormRow[];
    meta: {
      total: number;
      current_page: number;
      per_page: number;
      last_page: number;
      from: number | null;
      to: number | null;
    };
  };
  filters?: Record<string, unknown>;
  sorting?: { id: string; desc: boolean }[];
  showDeleted?: boolean;
  deletedCount?: number;
  can: {
    create: boolean;
  };
}>();

const isDeleted = computed(() => Boolean(props.showDeleted));
const canForceDelete = computed(() => Boolean(usePage().props.auth?.can?.forceDelete?.form));

const rowActions = (item: FormRow): CollectionRowAction[] =>
  isDeleted.value
    ? deleteActions.rowActions(item, localizedName(item), true)
    : [
        {
          key: 'open',
          label: $t('common.open'),
          role: 'open' as const,
          primary: true,
          href: route('forms.show', item.id),
        },
        ...(item.can?.update
          ? [
              {
                key: 'edit',
                role: 'edit' as const,
                label: $t('common.edit'),
                icon: Pencil,
                href: route('forms.edit', item.id),
              },
            ]
          : []),
        ...(item.public_url
          ? [
              {
                key: 'public',
                group: 'view' as const,
                label: $t('Atidaryti viešą formą'),
                icon: ExternalLink,
                href: item.public_url,
                external: true,
              },
            ]
          : []),
        collectionCopyLinkAction(route('forms.show', item.id)),
        ...(item.can?.delete
          ? [
              {
                key: `delete:${item.id}:${localizedName(item)}`,
                label: $t('common.delete'),
                icon: Trash2,
                destructive: true,
              },
            ]
          : []),
      ];

const selectRowAction = (key: string, item: FormRow) =>
  deleteActions.select(key, item.force_delete_blocked_reason);

const formKey = (item: FormRow) => String(item.id);

const localizedName = (form: FormRow): string =>
  getTranslatedValue(form.name, getActiveLanguage() as 'lt' | 'en');

const localizedPath = (form: FormRow): string =>
  getTranslatedValue(form.path, getActiveLanguage() as 'lt' | 'en');

const usageSummary = ({ usages: [first, ...rest] }: FormRow): string =>
  first ? first.title + (rest.length ? ` +${rest.length}` : '') : '—';

const tenants = computed(() => usePage().props.tenants || []);

const facets = computed<DatabaseFacetDefinition[]>(() => [
  ...(tenants.value.length > 0
    ? [
        {
          field: 'tenant.id',
          label: $tChoice('entities.tenant.model', 1),
          values: tenants.value.map((tenant) => ({
            value: String(tenant.id),
            label: $t(tenant.shortname),
          })),
        },
      ]
    : []),
]);

const source = useDatabaseCollectionSource<FormRow>({
  endpoint: route('api.v1.admin.forms.index'),
  initial: {
    items: props.forms.data,
    total: props.forms.meta.total,
    perPage: props.forms.meta.per_page,
    currentPage: props.forms.meta.current_page,
    lastPage: props.forms.meta.last_page,
  },
  defaultSort: 'updated_at:desc',
  sortOptions: () => [
    { value: 'updated_at:desc', label: $t('Naujausios atnaujintos') },
    { value: 'updated_at:asc', label: $t('Seniausios atnaujintos') },
    { value: 'created_at:desc', label: $t('Naujausios sukurtos') },
    { value: 'created_at:asc', label: $t('Seniausios sukurtos') },
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)') },
    { value: 'registrations_count:desc', label: $t('Daugiausia registracijų') },
    { value: 'registrations_count:asc', label: $t('Mažiausiai registracijų') },
  ],
  preserveUrlKeys: ['showDeleted'],
  facets,
});

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('forms.fields.name'), sortField: 'name' },
  { key: 'path', label: $t('forms.fields.link'), class: 'w-48' },
  { key: 'usages', label: $t('forms.fields.usages'), class: 'w-48' },
  { key: 'tenant', label: $tChoice('entities.tenant.model', 1), class: 'w-28' },
  {
    key: 'registrations_count',
    label: $t('Registracijos'),
    class: 'w-32',
    sortField: 'registrations_count',
  },
]);

const isFiltered = computed(
  () => source.query.value.trim() !== '' || source.activeFilterCount.value > 0,
);

const deleteActions = useCollectionRecordActions<FormRow>({
  source,
  routePrefix: 'forms',
  canForceDelete: () => canForceDelete.value,
  forceDeleteNote: () => $t('forms.delete_notes.form_forever'),
});
</script>
