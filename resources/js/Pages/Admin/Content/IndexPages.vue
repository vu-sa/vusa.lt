<template>
  <CollectionPage
    :create-action="
      canCreate && !isTrash
        ? { label: entityText('new', 'page'), href: route('pages.create') }
        : undefined
    "
    :row-actions="(item) => actionsFor(item)"
    :source
    collection="pages"
    :eyebrow
    :title="$t('Puslapiai')"
    default-view="table"
    :item-key="pageKey"
    :columns
    record-dates
    table-fixed
    :selectable="canBulkEdit && !isTrash"
    :can-select="
      (item) => rowAbilities.can(item.id, 'update') || rowAbilities.can(item.id, 'delete')
    "
    :is-selection-pending="(item) => !rowAbilities.isResolved(item.id)"
    :trash="{ resource: 'pages', count: deletedCount, active: isTrash }"
    :search-placeholder="$t('Ieškoti pagal pavadinimą ar adresą')"
    @row-action="(item, key) => actions.select(key, item.force_delete_blocked_reason)"
  >
    <template #actions>
      <DropdownMenu v-if="homepageTenants.length > 0 && !isTrash">
        <DropdownMenuTrigger as-child>
          <Button variant="outline">
            <House aria-hidden="true" />
            {{ $t('Pagrindinis puslapis') }}
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          <DropdownMenuItem v-for="tenant in homepageTenants" :key="tenant.id" as-child>
            <Link :href="route('tenants.editMainPage', { tenant: tenant.id })">
              {{ tenant.shortname }}
            </Link>
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </template>

    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow
        :actions="view === 'preview' ? [] : recordActions"
        class="px-3 py-2.5 sm:px-4"
        @select="
          (key) =>
            !publishing.isPending([String(item.id)]) &&
            actions.select(key, item.force_delete_blocked_reason)
        "
      >
        <template v-if="view !== 'preview'" #lead>
          <CollectionStatusIcon :status="pageStatus(item)" />
        </template>
        <div class="flex items-start justify-between gap-3">
          <CollectionPrimaryCell
            :match="item._searchMatch"
            :title-matches="item._searchTitleMatches"
            :title="item.title"
            :href="
              isTrash || !rowAbilities.can(item.id, 'update')
                ? undefined
                : route('pages.edit', item.id)
            "
            :clickable="view === 'preview'"
          />
        </div>
        <p class="mt-0.5 text-xs text-muted-foreground">
          {{
            [isTrash ? null : dateOf(item), item.tenant_shortname, languageLabel(item.lang)]
              .filter(Boolean)
              .join(' · ')
          }}
        </p>
      </CollectionRow>
    </template>

    <template #preview="{ item, actions: recordActions }">
      <PagePreview
        :key="item.id"
        :page="item"
        :trashed="isTrash"
        :date="dateOf(item)"
        :date-label="isTrash ? $t('Ištrinta') : $t('Sukurta')"
      >
        <template #status>
          <CollectionStatusMenu
            :status="pageStatus(item)"
            :model-value="publishing.statusValue(item)"
            :options="publishing.statusOptions"
            :pending="publishing.isPending([String(item.id)])"
            :editable="!isTrash && rowAbilities.can(item.id, 'update')"
            @update:model-value="
              (value) => publishing.setPublished([String(item.id)], value === 'published')
            "
          />
        </template>
        <template #actions>
          <CollectionRowActions
            :actions="
              recordActions.map((action) => ({
                ...action,
                loading: publishing.isPending([String(item.id)]),
              }))
            "
            layout="preview"
            full-labels
            @select="
              (key) =>
                !publishing.isPending([String(item.id)]) &&
                actions.select(key, item.force_delete_blocked_reason)
            "
          />
        </template>
      </PagePreview>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'title'"
        :match="item._searchMatch"
        :title-matches="item._searchTitleMatches"
        :title="item.title"
        title-lines="wrap"
        :href="
          isTrash || !rowAbilities.can(item.id, 'update') ? undefined : route('pages.edit', item.id)
        "
      />
      <span
        v-else-if="column.key === 'tenant'"
        class="block truncate text-muted-foreground"
        :title="item.tenant_shortname"
        >{{ item.tenant_shortname ?? '—' }}</span
      >
      <span v-else-if="column.key === 'lang'" class="text-muted-foreground">{{
        languageLabel(item.lang)
      }}</span>
      <div v-else-if="column.key === 'status'">
        <CollectionStatusMenu
          :status="pageStatus(item)"
          :model-value="publishing.statusValue(item)"
          :options="publishing.statusOptions"
          :pending="publishing.isPending([String(item.id)])"
          :editable="!isTrash && rowAbilities.can(item.id, 'update')"
          @update:model-value="
            (value) => publishing.setPublished([String(item.id)], value === 'published')
          "
        />
      </div>
      <ContentViewsCell v-else-if="column.key === 'views'" :state="contentViews.stateOf(item.id)" />
    </template>

    <template #bulk-actions="{ selected, clear }">
      <CollectionPublishActions
        :pending="publishing.isPending(publishing.idsOf(selected))"
        :can-publish="canBulk(selected, 'update') && publishing.bulkChoices(selected).publish"
        :can-draft="canBulk(selected, 'update') && publishing.bulkChoices(selected).draft"
        :can-delete="canBulk(selected, 'delete')"
        @publish="publishing.setPublished(publishing.idsOf(selected), true, clear)"
        @draft="publishing.setPublished(publishing.idsOf(selected), false, clear)"
        @delete="publishing.pendingDelete.value = { ids: publishing.idsOf(selected), clear }"
      />
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="PageIcon"
        :title="isTrash ? entityText('empty_trash', 'page') : entityText('empty', 'page')"
        :description="
          isTrash
            ? undefined
            : $t(
                'Puslapis – tai ilgesnis, rečiau keičiamas turinys: apie mus, kontaktai, taisyklės.',
              )
        "
        :action-label="canCreate && !isTrash ? entityText('new', 'page') : undefined"
        :action-href="canCreate && !isTrash ? route('pages.create') : undefined"
      />
    </template>
  </CollectionPage>

  <CollectionConfirmAction
    :dialog="actions.dialog.value"
    @confirm="actions.confirm"
    @cancel="actions.pending.value = null"
  />
  <CollectionConfirmAction
    :dialog="publishing.deleteDialog.value"
    @confirm="publishing.confirmDelete"
    @cancel="publishing.pendingDelete.value = null"
  />
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Eye, House } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import ContentViewsCell from '@/Components/Analytics/ContentViewsCell.vue';
import { useContentViews } from '@/Components/Analytics/useContentViews';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionPublishActions from '@/Components/Collection/CollectionPublishActions.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import CollectionStatusIcon from '@/Components/Collection/CollectionStatusIcon.vue';
import CollectionStatusMenu from '@/Components/Collection/CollectionStatusMenu.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import { useCollectionPublishing } from '@/Components/Collection/useCollectionPublishing';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import PagePreview from '@/Components/ContentPages/PagePreview.vue';
import { pageStatus } from '@/Components/ContentPages/pageStatus';
import { PageIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import {
  isTrashView,
  useTrashAwareSource,
  useTrashCollectionSource,
  useTypesenseCollectionSource,
} from '@/Composables/useCollectionSource';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { resolveTenantSubdomain } from '@/Composables/useTenantSubdomain';
import type { PageSearchResult } from '@/Search/core/types';
import { formatDate, formatRecordDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

type PageRow = PageSearchResult & {
  deleted_at?: string | null;
  force_delete_blocked_reason?: string | null;
  abilities?: { restore: boolean; forceDelete: boolean };
};

defineProps<{
  canBulkEdit: boolean;
  /** Soft-deleted pages the viewer could restore. */
  deletedCount: number;
  /** Units whose homepage the viewer may edit. */
  homepageTenants: { id: number; shortname: string }[];
}>();

const page = usePage();
const isTrash = isTrashView();
const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.page));

const eyebrow = computed(() => $t('shell.workspaces.svetaine.title'));

const source = useTrashAwareSource<PageRow>(
  () =>
    useTypesenseCollectionSource<PageRow>({
      collection: 'pages',
      preserveUrlKeys: ['view', 'item'],
    }),
  () => useTrashCollectionSource<PageRow>('pages'),
);

const rowAbilities = useRowAbilities('pages', () =>
  isTrash ? [] : source.items.value.map((item) => item.id),
);

const actions = useCollectionRecordActions<PageRow>({
  source,
  canEdit: (item) => rowAbilities.can(item.id, 'update'),
  routePrefix: 'pages',
  canDelete: (item) => rowAbilities.can(item.id, 'delete'),
  canRestore: (item) => Boolean(item.abilities?.restore),
  canForceDelete: (item) => Boolean(item.abilities?.forceDelete),
  onMutated: (id) => rowAbilities.invalidate([id]),
});

const pageKey = (item: PageRow) => String(item.id);
function actionsFor(item: PageRow): CollectionRowAction[] {
  const rowActions = actions.rowActions(item, item.title, isTrash);
  const viewUrl =
    !isTrash && item.is_active && item.permalink && item.tenant_id
      ? route('page', {
          subdomain: resolveTenantSubdomain(item.tenant_id),
          lang: item.lang,
          permalink: item.permalink,
        })
      : undefined;

  return [
    ...rowActions.filter((action) => action.key.startsWith('edit:')),
    ...(viewUrl
      ? [
          {
            key: `view:${item.id}`,
            group: 'view' as const,
            label: $t('common.view'),
            icon: Eye,
            href: viewUrl,
            external: true,
          },
        ]
      : []),
    ...rowActions.filter((action) => !action.key.startsWith('edit:')),
  ];
}

// The server re-checks every selected record (BulkContentRequest); these only hide what it would refuse.
const canBulk = (items: readonly { id: string | number }[], ability: 'update' | 'delete') =>
  items.every((item) => rowAbilities.can(item.id, ability));

const publishing = useCollectionPublishing<PageRow>({
  routePrefix: 'pages',
  source,
  isPublished: (item) => Boolean(item.is_active),
  patchFor: (published) => ({ is_active: published }),
});

const languageLabel = (lang?: string) => (lang === 'en' ? 'English' : 'Lietuvių');

function dateOf(item: PageRow): string {
  if (isTrash && item.deleted_at) {
    return formatDate(item.deleted_at);
  }

  return formatRecordDate(item.created_at);
}

// Loads only for rendered cells (the column starts hidden); trash rows have no public page to count.
const contentViews = useContentViews('page', () => !isTrash);

const columns = computed<CollectionColumn[]>(() => [
  { key: 'title', label: $t('Puslapis'), class: 'w-72', sortField: 'title' },
  { key: 'tenant', label: $t('forms.fields.tenant'), class: 'w-28' },
  { key: 'lang', label: $t('Kalba'), class: 'w-24' },
  { key: 'status', label: $t('Būsena'), class: 'w-36' },
  ...(isTrash
    ? []
    : [
        {
          key: 'views',
          label: $t('analytics.views_column'),
          class: 'w-24 text-right',
          defaultHidden: true,
        },
      ]),
]);
</script>
