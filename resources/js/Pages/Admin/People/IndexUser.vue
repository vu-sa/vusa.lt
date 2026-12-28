<template>
  <CollectionPage
    :create-action="
      canCreate && !isTrash
        ? { label: $t('Naujas narys (-ė)'), href: route('users.create') }
        : undefined
    "
    :row-actions="(item) => actionsFor(item)"
    :source
    collection="users"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="$t('Nariai')"
    default-view="table"
    :item-key="userKey"
    :columns
    record-dates
    table-fixed
    :selectable="mergeMode"
    :trash="{ resource: 'users', count: deletedCount, active: isTrash }"
    :search-placeholder="entityText('search', 'user')"
    :quick-filters
    @row-action="(item, key) => actions.select(key, item.force_delete_blocked_reason)"
    @quick-filter="toggleQuickFilter"
  >
    <template #actions>
      <Button
        v-if="canMerge && !isTrash"
        variant="outline"
        :aria-pressed="mergeMode"
        @click="mergeMode = !mergeMode"
      >
        <Merge aria-hidden="true" />
        {{ mergeMode ? $t('Atšaukti sujungimą') : $t('Sujungti narius') }}
      </Button>
    </template>

    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow
        :actions="view === 'preview' ? [] : recordActions"
        class="px-3 py-2.5 sm:px-4"
        @select="(key) => actions.select(key, item.force_delete_blocked_reason)"
      >
        <template #lead>
          <UserAvatar :user="item" :size="40" />
        </template>
        <CollectionPrimaryCell
          :title="item.name"
          :href="isTrash ? undefined : route('users.show', item.id)"
        />
        <p class="mt-0.5 text-xs text-muted-foreground">
          {{ [item.email, !isTrash ? yearSpan(item) : null].filter(Boolean).join(' · ') }}
        </p>
        <StatusBadge
          v-if="view !== 'preview' && !isTrash && noUnit(item)"
          :status="withoutUnit"
          class="mt-1"
        />
        <MemberTermsSummary
          v-if="view !== 'preview' && !isTrash && !noUnit(item)"
          :duties="item.duties ?? []"
          :current-count="Number(item.current_duties_count ?? 0)"
          :total-count="Number(item.duties_count ?? 0)"
          class="mt-1"
        />
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <div v-if="column.key === 'name'" class="flex items-center gap-3">
        <UserAvatar :user="item" :size="32" class="shrink-0" />
        <CollectionPrimaryCell
          :title="item.name"
          :href="isTrash ? undefined : route('users.show', item.id)"
        />
      </div>
      <a
        v-else-if="column.key === 'email' && item.email"
        :href="`mailto:${item.email}`"
        class="text-muted-foreground hover:text-brand"
        >{{ item.email }}</a
      >
      <template v-else-if="column.key === 'years'">
        <StatusBadge v-if="noUnit(item)" :status="withoutUnit" />
        <span
          v-else
          :class="['tabular-nums', item.is_former ? 'text-muted-foreground' : 'text-foreground']"
          >{{ yearSpan(item) ?? '—' }}</span
        >
      </template>
      <template v-else-if="column.key === 'duties'">
        <MemberTermsSummary
          v-if="!noUnit(item)"
          :duties="item.duties ?? []"
          :current-count="Number(item.current_duties_count ?? 0)"
          :total-count="Number(item.duties_count ?? 0)"
        />
        <span v-else class="text-muted-foreground">—</span>
      </template>
      <template v-else-if="column.key === 'last_action'">
        <span
          v-if="lastActionFact(item.last_action)"
          :title="lastActionFact(item.last_action)?.absolute"
          class="text-muted-foreground tabular-nums"
        >
          {{ lastActionFact(item.last_action)?.relative }}
        </span>
        <span v-else class="text-muted-foreground">{{ $t('users.last_action.never') }}</span>
      </template>
    </template>

    <template #preview="{ item, actions: recordActions }">
      <UserPreview :key="item.id" :user="userPreviewFromRecord(item, isTrash)">
        <template #media>
          <UserAvatar :user="item" :size="56" />
        </template>
        <template #actions>
          <CollectionRowActions
            :actions="recordActions"
            layout="preview"
            full-labels
            @select="(key) => actions.select(key, item.force_delete_blocked_reason)"
          />
        </template>
        <StatusBadge v-if="!isTrash && noUnit(item)" :status="withoutUnit" />
        <PreviewSection v-if="!isTrash && !noUnit(item)" :title="$t('Pareigos')">
          <MemberTermsSummary
            :duties="item.duties ?? []"
            :current-count="Number(item.current_duties_count ?? 0)"
            :total-count="Number(item.duties_count ?? 0)"
          />
        </PreviewSection>
      </UserPreview>
    </template>

    <template #bulk-actions="{ selected }">
      <Button
        variant="brand"
        size="sm"
        :disabled="selected.length < 2"
        @click="mergeRecords = toMergeRecords(selected)"
      >
        <Merge aria-hidden="true" />
        {{ $t('common.merge') }}
      </Button>
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="UserIcon"
        :title="isTrash ? entityText('empty_trash', 'user') : entityText('empty', 'user')"
        :description="isTrash ? undefined : $t('users.index.empty_description')"
        :action-label="canCreate && !isTrash ? $t('Naujas narys (-ė)') : undefined"
        :action-href="canCreate && !isTrash ? route('users.create') : undefined"
      />
    </template>
  </CollectionPage>

  <MergeRecordsDialog
    :open="mergeRecords.length > 0"
    type="users"
    :records="mergeRecords"
    :submit-url="route('users.mergeUsers')"
    target-field="kept_user_id"
    source-field="source_user_ids"
    :extra-payload="{ login_email: loginEmail, dutiable_email_ids: dutiableEmailIds }"
    :submit-disabled="mergeDetailsLoading"
    @close="mergeRecords = []"
    @merged="merged"
  >
    <template #details="{ targetId }">
      <UserMergeDetails
        v-model="loginEmail"
        v-model:dutiable-email-ids="dutiableEmailIds"
        :records="mergeRecords"
        :target-id
        @loading="mergeDetailsLoading = $event"
      />
    </template>
  </MergeRecordsDialog>
  <CollectionConfirmAction
    :dialog="actions.dialog.value"
    @confirm="actions.confirm"
    @cancel="actions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Trash2, Pencil, CircleSlash, Merge } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions, {
  type CollectionRowAction,
} from '@/Components/Collection/CollectionRowActions.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { UserIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import MergeRecordsDialog, { type MergeRecord } from '@/Components/Merge/MergeRecordsDialog.vue';
import UserMergeDetails from '@/Components/Merge/UserMergeDetails.vue';
import { EmptyState, PreviewSection, StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { userPreviewFromRecord } from '@/Components/Users/userPreview';
import UserPreview from '@/Components/Users/UserPreview.vue';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import { isTrashView, useDatabaseCollectionSource } from '@/Composables/useCollectionSource';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import type { StatusPresentation } from '@/Constants/statusIcons';
import { MemberTermsSummary, termYearSpan } from '@/Features/Admin/Occupancy';
import { formatDateFact } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

type UserRow = App.Entities.User & {
  duties_count?: number;
  current_duties_count?: number;
  is_current?: boolean;
  /** Had a term, and none is current or upcoming; role-only accounts are neither. */
  is_former?: boolean;
  last_term_end?: string | null;
  last_action?: string | null;
  force_delete_blocked_reason?: string | null;
  can_update_identity: boolean;
};

const props = defineProps<{
  users: {
    data: UserRow[];
    meta: { total: number; per_page: number; current_page: number; last_page: number };
  };
  deletedCount: number;
}>();

const page = usePage();
const isTrash = isTrashView();
const { hasCollectionAction } = useAdminNavigation();
const isSuperAdmin = computed(() => Boolean(page.props.auth?.user?.isSuperAdmin));
const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.user));
const canForceDelete = computed(() => Boolean(page.props.auth?.can?.forceDelete?.user));
const canMerge = computed(() => hasCollectionAction('users.index', 'merge'));

const mergeMode = ref(false);
const mergeRecords = ref<(MergeRecord & { email: string | null; can_update_identity: boolean })[]>(
  [],
);
const loginEmail = ref<string | null>(null);
const dutiableEmailIds = ref<string[]>([]);
const mergeDetailsLoading = ref(false);

const source = useDatabaseCollectionSource<UserRow>({
  endpoint: route('api.v1.admin.users.index'),
  initial: {
    items: props.users.data,
    total: props.users.meta.total,
    perPage: props.users.meta.per_page,
    currentPage: props.users.meta.current_page,
    lastPage: props.users.meta.last_page,
  },
  defaultSort: 'name:asc',
  defaultFilters: { membership: 'current' },
  facets: [
    {
      field: 'membership',
      get label() {
        return $t('Narystė');
      },
      single: true,
      values: [
        {
          value: 'current',
          get label() {
            return $t('Dabartiniai');
          },
        },
        {
          value: 'former',
          get label() {
            return $t('Buvę');
          },
        },
      ],
    },
    ...(!isTrash
      ? [
          {
            field: 'duplicates',
            get label() {
              return $t('users.filters.duplicates_group');
            },
            single: true,
            values: [
              {
                value: 'possible',
                get label() {
                  return $t('users.filters.possible');
                },
              },
            ],
          },
        ]
      : []),
    {
      field: 'future_duty',
      get label() {
        return $t('users.filters.duty_timing');
      },
      single: true,
      values: [
        {
          value: 'scheduled',
          get label() {
            return $t('users.filters.scheduled');
          },
        },
      ],
    },
  ],
  sortOptions: () => [
    { value: 'name:asc', label: $t('Pagal vardą (A–Z)') },
    { value: 'name:desc', label: $t('Pagal vardą (Z–A)') },
    { value: 'email:asc', label: $t('Pagal el. paštą (A–Z)') },
    { value: 'email:desc', label: $t('Pagal el. paštą (Z–A)') },
    { value: 'last_action:desc', label: $t('Neseniai prisijungę') },
    { value: 'last_action:asc', label: $t('Seniausiai prisijungę') },
    { value: 'created_at:desc', label: $t('Naujausi pirmiausia') },
    { value: 'created_at:asc', label: $t('Seniausi pirmiausia') },
    { value: 'updated_at:asc', label: `${$t('Atnaujinta')} · ↑` },
    { value: 'updated_at:desc', label: `${$t('Atnaujinta')} · ↓` },
  ],
  preserveUrlKeys: ['showDeleted'],
});

const rowAbilities = useRowAbilities('users', () =>
  isTrash ? [] : source.items.value.map((item) => item.id),
);

const actions = useCollectionRecordActions({
  source,
  routePrefix: 'users',
  deleteNote: () => $t('forms.delete_notes.user'),
  onMutated: (id) => rowAbilities.invalidate([id]),
  canRestore: () => canCreate.value,
  canForceDelete: () => canForceDelete.value,
});
const actionsFor = (user: UserRow): CollectionRowAction[] =>
  isTrash
    ? actions.rowActions(user, user.name, true)
    : [
        {
          key: 'open',
          label: $t('common.open'),
          role: 'open' as const,
          primary: true,
          href: route('users.show', user.id),
        },
        ...(rowAbilities.can(user.id, 'update')
          ? [
              {
                key: 'edit',
                label: $t('common.edit'),
                icon: Pencil,
                role: 'edit' as const,
                href: route('users.edit', user.id),
              },
            ]
          : []),
        ...(rowAbilities.can(user.id, 'delete')
          ? [
              {
                key: `delete:${user.id}:${user.name}`,
                label: $t('common.delete'),
                icon: Trash2,
                destructive: true,
              },
            ]
          : []),
      ];

/** A member with no duties belongs to no unit, so no other tenant admin sees them until one is assigned. */
const withoutUnit: StatusPresentation = {
  label: 'Be padalinio',
  role: 'attention',
  icon: CircleSlash,
};
const noUnit = (user: UserRow) => Number(user.duties_count ?? 0) === 0;

const yearSpan = (user: UserRow) =>
  termYearSpan(
    (user.duties ?? []).map(
      (duty) =>
        (duty as { pivot?: { start_date?: string | null; end_date?: string | null } }).pivot ?? {},
    ),
    $t('dabar'),
  );

const quickFilters = computed<CollectionQuickFilter[]>(() => [
  {
    id: 'current',
    label: quickFilterLabel($t('Dabartiniai'), 0),
    active: source.filters.value.membership === 'current',
  },
  {
    id: 'former',
    label: quickFilterLabel($t('Buvę'), 0),
    active: source.filters.value.membership === 'former',
  },
  ...(!isTrash
    ? [
        {
          id: 'duplicates',
          label: quickFilterLabel($t('users.filters.duplicates'), 0),
          active: duplicatesActive.value,
          spotlight: {
            id: 'user-duplicates-v1',
            title: $t('users.filters.duplicates'),
            description: $t('users.filters.duplicates_spotlight'),
          },
        },
      ]
    : []),
]);

const duplicatesActive = computed(() => !isTrash && source.filters.value.duplicates === 'possible');

// Trash navigation remounts the page; remove the live-only filter restored from its URL.
if (isTrash && new URLSearchParams(window.location.search).has('duplicates')) {
  source.setFilter('duplicates', undefined);
}

function toggleQuickFilter(id: string): void {
  if (id === 'duplicates') {
    source.setFilter('duplicates', duplicatesActive.value ? undefined : 'possible');
    return;
  }
  source.setFilter('membership', source.filters.value.membership === id ? undefined : id);
}

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Vardas'), sortField: 'name' },
  { key: 'email', label: $t('El. paštas'), class: 'w-56', sortField: 'email' },
  { key: 'years', label: $t('Metai'), class: 'w-40' },
  { key: 'duties', label: $t('Pareigos'), class: 'w-44' },
  ...(isSuperAdmin.value
    ? [
        {
          key: 'last_action',
          label: $t('users.last_action.column'),
          class: 'w-40',
          sortField: 'last_action',
          defaultHidden: true,
        },
      ]
    : []),
]);

const lastActionFact = (value?: string | null) => {
  if (!value) {
    return null;
  }

  const fact = formatDateFact(value, { locale: getActiveLanguage() });

  return fact.relative ? fact : null;
};

const userKey = (user: UserRow) => String(user.id);

const toMergeRecords = (users: UserRow[]) =>
  users.map((user) => ({
    id: user.id,
    label: user.name,
    context: user.email,
    email: user.email ?? null,
    can_update_identity: user.can_update_identity,
  }));

function merged(): void {
  rowAbilities.invalidate();
  mergeRecords.value = [];
  mergeMode.value = false;
  source.refresh();
}
</script>
