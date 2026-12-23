<template>
  <CollectionPage
    :row-actions="item => actionsFor(item, rowActions)"
    :source
    collection="tags"
    :eyebrow="$t('shell.workspaces.svetaine.title')"
    :title="$t('Žymos')"
    :lead="isDeleted ? $t('Peržiūrėk ištrintas žymas arba atkurk jas.') : $t('Tvarkyk žymas, kurios susieja svetainės turinį.')"
    default-view="table"
    :item-key="tagKey"
    :trash="{ resource: 'tags', count: deletedCount ?? 0, active: isDeleted }"
    :columns
    table-fixed
    actions-width="w-44"
    table-min-width="min-w-[49rem]"
    :selectable="mergeMode"
    :search-placeholder="$t('Ieškoti žymų')"
    @row-action="(item, key) => selectRowAction(key, item)"
  >
    <template #actions>
      <Button v-if="canMerge && !isDeleted" variant="outline" size="lg" :aria-pressed="mergeMode" @click="mergeMode = !mergeMode">
        <Merge aria-hidden="true" />
        {{ mergeMode ? $t('Atšaukti sujungimą') : $t('Sujungti žymas') }}
      </Button>
      <Button v-if="canCreate && !isDeleted" variant="brand" size="lg" @click="openSheet()">
        <Plus aria-hidden="true" />
        {{ $t('Nauja žyma') }}
      </Button>
    </template>

    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow :actions="view === 'preview' ? [] : recordActions" :spotlight="item === source?.items.value[0]" class="px-3 py-2.5 sm:px-4" @select="key => selectRowAction(key, item)">
        <CollectionPrimaryCell class="flex-1" :title="title(item)" :clickable="!isDeleted && canUpdate" :sub="item.alias" mono @open="openSheet(item)" />
        <span v-if="item.is_topic && view !== 'preview'" class="text-xs text-muted-foreground">{{ $t('Teminė') }}</span>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell v-if="column.key === 'name'" :title="title(item)" :clickable="!isDeleted && canUpdate" @open="openSheet(item)" />
      <span v-else-if="column.key === 'alias'">{{ item.alias || '—' }}</span>
      <span v-else-if="column.key === 'topic'">{{ item.is_topic ? $t('Taip') : '—' }}</span>
      <span v-else-if="column.key === 'created_at' || column.key === 'updated_at'" class="tabular-nums">{{ formatRecordDate(item[column.key]) }}</span>
    </template>

    <template #preview="{ item, actions: recordActions }">
      <TagPreview :key="item.id" :tag="item">
        <template #actions>
          <CollectionRowActions :actions="actionsFor(item, recordActions)" layout="preview" full-labels @select="key => selectRowAction(key, item)" />
        </template>
      </TagPreview>
    </template>

    <template #bulk-actions="{ selected }">
      <Button variant="brand" size="sm" :disabled="selected.length < 2" @click="mergeRecords = toMergeRecords(selected)">
        <Merge aria-hidden="true" />
        {{ $t('Sujungti') }}
      </Button>
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="TagIcon"
        :title="isDeleted ? $t('Ištrintų žymų nėra') : $t('Žymų dar nėra')"
        :description="isDeleted ? $t('Šiukšliadėžėje nėra pašalintų žymų.') : $t('Sukurk žymą, kad panašų svetainės turinį būtų lengviau rasti.')"
        :action-label="canCreate && !isDeleted ? $t('Nauja žyma') : undefined"
        @action="openSheet()"
      />
    </template>
  </CollectionPage>

  <TagSheetForm v-model:open="sheetOpen" :tag="editingTag" @saved="refresh" />
  <MergeRecordsDialog
    :open="mergeRecords.length > 0"
    type="tags"
    :records="mergeRecords"
    :submit-url="route('tags.processMerge')"
    target-field="target_tag_id"
    source-field="source_tag_ids"
    @close="mergeRecords = []"
    @merged="merged"
  />
  <ConfirmDialog
    :open="targetTagToForceDelete !== null"
    :title="$t('Ištrinti žymą visam laikui?')"
    :description="$t('Šis veiksmas negrįžtamas. Žyma bus visiškai pašalinta.')"
    :confirm-label="$t('Ištrinti visam laikui')"
    destructive
    @update:open="!$event && (targetTagToForceDelete = null)"
    @confirm="forceDeleteTag"
  />
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { Merge, Pencil, Plus, RotateCcw, Trash2 } from '@lucide/vue';
import { computed, ref, reactive } from 'vue';
import { toast } from 'vue-sonner';

import { useCreateSheetLink, useSheetQueryLink } from '@/Composables/useCreateSheetLink';
import { withOptimisticRollback } from '@/Composables/useOptimisticVisit';
import type { CollectionColumn } from '@/Components/Collection/types';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { ConfirmDialog, EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import MergeRecordsDialog, { type MergeRecord } from '@/Components/Merge/MergeRecordsDialog.vue';
import TagPreview from '@/Features/Admin/Tags/TagPreview.vue';
import TagSheetForm from '@/Features/Admin/Tags/TagSheetForm.vue';
import { TagIcon } from '@/Components/icons';
import { useDatabaseCollectionSource } from '@/Composables/useCollectionSource';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import { formatRecordDate } from '@/Utils/dateTime';

interface Translation { lt?: string; en?: string }
type Tag = App.Entities.Tag & { name: Translation; description?: Translation | null };

const props = defineProps<{
  abilities: { update: boolean; delete: boolean };
  tags: { data: Tag[]; meta: { total: number; per_page: number; current_page: number; last_page: number } };
  deletedCount: number;
  showDeleted?: boolean;
  /** Opened in the sheet by a `?edit=` link, e.g. from a file's usages. */
  linkedTag?: Tag | null;
}>();

const isDeleted = computed(() => Boolean(props.showDeleted));
const { hasCollectionAction } = useAdminNavigation();
const canCreate = computed(() => Boolean(usePage().props.auth?.can?.create?.tag));
const canUpdate = computed(() => props.abilities.update);
const canDelete = computed(() => props.abilities.delete);
const canForceDelete = computed(() => Boolean(usePage().props.auth?.can?.forceDelete?.tag));
const canMerge = computed(() => hasCollectionAction('tags.index', 'merge'));
const rowActions = computed<CollectionRowAction[]>(() => isDeleted.value
  ? [
      ...(canDelete.value ? [{ key: 'restore', label: $t('Atkurti'), icon: RotateCcw, primary: !canForceDelete.value }] : []),
      ...(canForceDelete.value ? [{ key: 'forceDelete', label: $t('Ištrinti visam laikui'), icon: Trash2, destructive: true }] : []),
    ]
  : [
      ...(canUpdate.value ? [{ key: 'edit', role: 'edit' as const, label: $t('Redaguoti'), icon: Pencil }] : []),
      ...(canDelete.value ? [{ key: 'delete', label: $t('Ištrinti'), icon: Trash2, destructive: true }] : []),
    ]);

const pendingIds = reactive(new Set<string>());
const actionsFor = (item: Tag, actions: CollectionRowAction[]) => actions.map(action => ({
  ...action,
  loading: pendingIds.has(String(item.id)),
}));
function begin(id: string | number): boolean {
  const key = String(id);
  if (pendingIds.has(key)) return false;
  pendingIds.add(key);
  return true;
}
function selectRowAction(key: string, item: Tag): void {
  if (pendingIds.has(String(item.id))) return;
  if (key === 'edit') openSheet(item);
  if (key === 'delete') remove(item);
  if (key === 'restore') restoreTag(item);
  if (key === 'forceDelete') targetTagToForceDelete.value = item;
}
const createLinked = useCreateSheetLink(canCreate.value && !isDeleted.value);
const editLinked = useSheetQueryLink('edit', Boolean(props.linkedTag));
const sheetOpen = computed({
  get: () => createLinked.value || editLinked.value,
  set: (value: boolean) => {
    createLinked.value = value;
    editLinked.value = value;
  },
});
const editingTag = ref<Tag | null>(props.linkedTag ?? null);
const mergeMode = ref(false);
const mergeRecords = ref<MergeRecord[]>([]);
const targetTagToForceDelete = ref<Tag | null>(null);

const source = useDatabaseCollectionSource<Tag>({
  endpoint: route('api.v1.admin.tags.index'),
  initial: {
    items: props.tags.data,
    total: props.tags.meta.total,
    perPage: props.tags.meta.per_page,
    currentPage: props.tags.meta.current_page,
    lastPage: props.tags.meta.last_page,
  },
  defaultSort: 'created_at:desc',
  sortOptions: () => [
    { value: 'updated_at:desc', label: `${$t('Atnaujinta')} ↓` },
    { value: 'updated_at:asc', label: `${$t('Atnaujinta')} ↑` },
    { value: 'created_at:desc', label: $t('Naujausios pirmiausia') },
    { value: 'created_at:asc', label: $t('Seniausios pirmiausia') },
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)') },
    { value: 'alias:asc', label: $t('Pagal alias (A–Z)') },
    { value: 'alias:desc', label: $t('Pagal alias (Z–A)') },
  ],
  preserveUrlKeys: ['showDeleted'],
});

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Žyma'), sortField: 'name' },
  { key: 'alias', label: $t('Alias'), class: 'w-48', sortField: 'alias' },
  { key: 'topic', label: $t('Tema'), class: 'w-28' },
  { key: 'created_at', label: $t('Sukurta'), class: 'w-36', sortField: 'created_at', defaultHidden: true },
  { key: 'updated_at', label: $t('Atnaujinta'), class: 'w-36', sortField: 'updated_at', defaultHidden: true },
]);

const tagKey = (tag: Tag) => String(tag.id);
const title = (tag: Tag) => tag.name.lt || tag.name.en || '—';
const toMergeRecords = (tags: Tag[]): MergeRecord[] =>
  tags.map(tag => ({ id: tag.id, label: title(tag), context: tag.alias ?? undefined }));

function openSheet(tag: Tag | null = null): void {
  editingTag.value = tag;
  sheetOpen.value = true;
}

function refresh(): void {
  editingTag.value = null;
  source.refresh();
}

function merged(): void {
  mergeRecords.value = [];
  mergeMode.value = false;
  source.refresh();
}

function remove(tag: Tag): void {
  if (!begin(tag.id)) return;
  const undo = source.hideItems([String(tag.id)]);
  router.delete(route('tags.destroy', tag.id), withOptimisticRollback(() => {
    undo();
    toast.error($t('Nepavyko ištrinti žymos.'));
  }, {
    preserveScroll: true,
    onFinish: () => pendingIds.delete(String(tag.id)),
    onSuccess: () => {
      source.refresh();
      toast.success($t('Žyma ištrinta.'), {
        action: {
          label: $t('Atšaukti'),
          // The hide outlives a successful delete, so the restored row stays hidden until released.
          onClick: () => restoreTag(tag, undo),
        },
      });
    },
  }, () => source.refresh()));
}

function restoreTag(tag: Tag, restored?: () => void): void {
  if (!begin(tag.id)) return;
  router.patch(route('tags.restore', tag.id), {}, withOptimisticRollback(() => {
    toast.error($t('Nepavyko atkurti žymos.'));
  }, {
    preserveScroll: true,
    onFinish: () => pendingIds.delete(String(tag.id)),
    onSuccess: () => {
      source.refresh();
      restored?.();
      toast.success($t('Žyma atkurta.'));
    },
  }, () => source.refresh()));
}

function forceDeleteTag(): void {
  if (!targetTagToForceDelete.value) return;
  const { id } = targetTagToForceDelete.value;
  targetTagToForceDelete.value = null;

  if (!begin(id)) return;
  router.delete(route('tags.forceDelete', id), withOptimisticRollback(() => {
    toast.error($t('Nepavyko ištrinti žymos.'));
  }, {
    preserveScroll: true,
    onFinish: () => pendingIds.delete(String(id)),
    onSuccess: () => {
      source.refresh();
      toast.success($t('Žyma ištrinta visam laikui.'));
    },
  }, () => source.refresh()));
}
</script>
