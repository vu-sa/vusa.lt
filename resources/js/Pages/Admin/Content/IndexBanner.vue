<template>
  <CollectionPage
    :row-actions="item => rowActions(item)"
    :source
    collection="banners"
    :eyebrow="isDeleted ? $t('Ištrinti baneriai') : $t('shell.workspaces.svetaine.title')"
    :title="isDeleted ? $t('Ištrinti baneriai') : $t('Baneriai')"
    :lead="isDeleted ? $t('Peržiūrėk ištrintus banerius arba atkurk juos.') : undefined"
    default-view="table"
    :available-views="['table', 'rows']"
    :item-key="bannerKey"
    :trash="{ resource: 'banners', count: deletedCount ?? 0, active: isDeleted }"
    :columns
    table-fixed
    :quick-filters
    :search-placeholder="entityText('search', 'banner')"
    @row-action="(item, key) => selectRowAction(key, item)"
    @quick-filter="id => source.toggleFilter(id, '1')"
  >
    <template #actions>
      <Button v-if="canCreate && !isDeleted" as-child variant="brand">
        <Link :href="route('banners.create')">
          <Plus aria-hidden="true" />
          {{ entityText('new', 'banner') }}
        </Link>
      </Button>
    </template>

    <template #row="{ item, actions: recordActions }">
      <CollectionRow :actions="recordActions" :spotlight="item === source?.items.value[0]" class="px-3 py-2.5 sm:px-4" @select="key => selectRowAction(key, item)">
        <div class="flex min-w-0 flex-1 items-center gap-3">
          <HoverCard v-if="item.image_url" :open-delay="150">
            <HoverCardTrigger as-child>
              <button
                type="button"
                class="size-10 shrink-0 overflow-hidden rounded-md border border-border bg-muted focus-visible:outline-2 focus-visible:outline-ring pointer-coarse:size-11"
                :aria-label="`${$t('common.view')} · ${item.title}`"
              >
                <img :src="item.image_url" :alt="item.title" class="size-full object-cover">
              </button>
            </HoverCardTrigger>
            <HoverCardContent class="w-80 overflow-hidden rounded-none p-2 shadow-none sm:w-96">
              <img :src="item.image_url" :alt="item.title" class="max-h-72 w-full object-contain">
            </HoverCardContent>
          </HoverCard>
          <div v-else class="flex size-10 shrink-0 items-center justify-center rounded-md border border-border bg-muted text-muted-foreground">
            <ImageIcon class="size-5" />
          </div>
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
              <Link
                v-if="!isDeleted && rowAbilities.can(item.id, 'update')"
                :href="route('banners.edit', item.id)"
                data-collection-open
                class="truncate font-semibold hover:text-brand"
              >
                {{ item.title }}
              </Link>
              <span v-else class="truncate font-semibold text-muted-foreground">{{ item.title }}</span>
            </div>
            <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
              <span v-if="item.tenant?.shortname" class="font-medium">{{ item.tenant.shortname }}</span>
              <span v-if="item.tenant?.shortname && item.link_url">·</span>
              <a
                v-if="item.link_url"
                :href="safeHref(item.link_url)"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex max-w-[16rem] items-center gap-1 truncate hover:underline"
              >
                <span class="truncate">{{ item.link_url }}</span>
                <ExternalLink class="size-3" />
              </a>
            </div>
          </div>
        </div>
        <template #lead>
          <CollectionStatusIcon :status="item.is_active ? bannerStatuses.active : bannerStatuses.inactive" />
        </template>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <div v-if="column.key === 'title'" class="flex min-w-0 items-center gap-3">
        <HoverCard v-if="item.image_url" :open-delay="150">
          <HoverCardTrigger as-child>
            <button
              type="button"
              class="size-8 shrink-0 overflow-hidden rounded-md border border-border bg-muted focus-visible:outline-2 focus-visible:outline-ring pointer-coarse:size-11"
              :aria-label="`${$t('common.view')} · ${item.title}`"
            >
              <img :src="item.image_url" :alt="item.title" class="size-full object-cover">
            </button>
          </HoverCardTrigger>
          <HoverCardContent class="w-80 overflow-hidden rounded-none p-2 shadow-none sm:w-96">
            <img :src="item.image_url" :alt="item.title" class="max-h-72 w-full object-contain">
          </HoverCardContent>
        </HoverCard>
        <div v-else class="flex size-8 shrink-0 items-center justify-center rounded-md border border-border bg-muted text-muted-foreground">
          <ImageIcon class="size-4" />
        </div>
        <Link
          v-if="!isDeleted && rowAbilities.can(item.id, 'update')"
          :href="route('banners.edit', item.id)"
          data-collection-open
          class="block min-w-0 whitespace-normal wrap-anywhere font-semibold hover:text-brand"
        >
          {{ item.title }}
        </Link>
        <span v-else class="block min-w-0 whitespace-normal wrap-anywhere font-semibold text-muted-foreground">{{ item.title }}</span>
      </div>

      <div v-else-if="column.key === 'link_url'" class="truncate">
        <a
          v-if="item.link_url"
          :href="safeHref(item.link_url)"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex max-w-[18rem] items-center gap-1 text-sm hover:underline"
        >
          <span class="truncate">{{ item.link_url }}</span>
          <ExternalLink class="size-3.5 text-muted-foreground" />
        </a>
        <span v-else class="text-muted-foreground">—</span>
      </div>

      <span v-else-if="column.key === 'tenant'" class="truncate text-xs">
        {{ item.tenant?.shortname ?? '—' }}
      </span>

      <CollectionStatusMenu
        v-else-if="column.key === 'is_active'"
        :status="item.is_active ? bannerStatuses.active : bannerStatuses.inactive"
        :model-value="item.is_active ? 'active' : 'inactive'"
        :options="statusOptions"
        :editable="rowAbilities.can(item.id, 'update') && !isDeleted"
        @update:model-value="value => updateStatus(item, value === 'active')"
      />
      <span v-else-if="column.key === 'created_at' || column.key === 'updated_at'" class="tabular-nums">{{ formatRecordDate(item[column.key]) }}</span>
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
        :icon="BannerIcon"
        :title="emptyTitle"
        :description="emptyDescription"
        :action-label="canCreate && !isDeleted && !isFiltered ? entityText('new', 'banner') : undefined"
        @action="router.visit(route('banners.create'))"
      />
    </template>
  </CollectionPage>

  <ConfirmDialog
    :open="targetBannerToForceDelete !== null"
    :title="$t('Ištrinti banerį visam laikui?')"
    :description="$t('Šis veiksmas negrįžtamas. Baneris bus visiškai pašalintas.')"
    :confirm-label="$t('Ištrinti visam laikui')"
    destructive
    @update:open="!$event && (targetBannerToForceDelete = null)"
    @confirm="forceDeleteBanner"
  />
</template>

<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ExternalLink, Image as ImageIcon, Pencil, Plus, RotateCcw, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

import { useRowAbilities } from '@/Composables/useRowAbilities';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import CollectionStatusIcon from '@/Components/Collection/CollectionStatusIcon.vue';
import CollectionStatusMenu from '@/Components/Collection/CollectionStatusMenu.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { ConfirmDialog, EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { HoverCard, HoverCardContent, HoverCardTrigger } from '@/Components/ui/hover-card';
import { bannerStatuses } from '@/Constants/statusIcons';
import { BannerIcon } from '@/Components/icons';
import { useDatabaseCollectionSource, type DatabaseFacetDefinition } from '@/Composables/useCollectionSource';
import { formatRecordDate } from '@/Utils/dateTime';
import { safeHref } from '@/Utils/safeHref';
import { entityText } from '@/Utils/entityText';

type BannerRow = App.Entities.Banner;

const props = defineProps<{
  banners: {
    data: BannerRow[];
    meta: {
      total: number;
      current_page: number;
      per_page: number;
      last_page: number;
      from: number;
      to: number;
    };
  };
  filters?: Record<string, unknown>;
  sorting?: { id: string; desc: boolean }[];
  showDeleted?: boolean;
  deletedCount?: number;
}>();

const isDeleted = computed(() => Boolean(props.showDeleted));
const canCreate = computed(() => Boolean(usePage().props.auth?.can?.create?.banner));
const canForceDelete = computed(() => Boolean(usePage().props.auth?.can?.forceDelete?.banner));

const rowActions = (item: BannerRow): CollectionRowAction[] => isDeleted.value
  ? [
      { key: 'restore', label: $t('common.restore'), icon: RotateCcw, primary: !canForceDelete.value },
      ...(canForceDelete.value ? [{ key: 'forceDelete', label: $t('Ištrinti visam laikui'), icon: Trash2, destructive: true }] : []),
    ]
  : rowAbilities.can(item.id, 'update')
    ? [{ key: 'edit', role: 'edit', label: $t('common.edit'), icon: Pencil, href: route('banners.edit', item.id) }]
    : [];

function selectRowAction(key: string, item: BannerRow): void {
  if (key === 'restore') restoreBanner(item);
  if (key === 'forceDelete') targetBannerToForceDelete.value = item;
}

const targetBannerToForceDelete = ref<BannerRow | null>(null);

const bannerKey = (item: BannerRow) => String(item.id);
const facets: DatabaseFacetDefinition[] = [{
  field: 'is_active',
  label: $t('Būsena'),
  single: true,
  values: [
    { value: '1', label: $t('Aktyvus') },
    { value: '0', label: $t('Neaktyvus') },
  ],
}];

const source = useDatabaseCollectionSource<BannerRow>({
  endpoint: route('api.v1.admin.banners.index'),
  initial: {
    items: props.banners.data,
    total: props.banners.meta.total,
    perPage: props.banners.meta.per_page,
    currentPage: props.banners.meta.current_page,
    lastPage: props.banners.meta.last_page,
  },
  defaultSort: 'is_active:desc',
  sortOptions: () => [
    { value: 'is_active:desc', label: $t('Aktyvūs pirmiausia') },
    { value: 'is_active:asc', label: $t('Neaktyvūs pirmiausia') },
    { value: 'updated_at:desc', label: `${$t('Atnaujinta')} ↓` },
    { value: 'updated_at:asc', label: `${$t('Atnaujinta')} ↑` },
    { value: 'created_at:desc', label: `${$t('Sukurta')} ↓` },
    { value: 'created_at:asc', label: `${$t('Sukurta')} ↑` },
    { value: 'title:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'title:desc', label: $t('Pagal pavadinimą (Z–A)') },
  ],
  preserveUrlKeys: ['showDeleted'],
  facets,
});

const rowAbilities = useRowAbilities('banners', () => isDeleted.value ? [] : source.items.value.map(item => item.id));

const statusOptions = [
  { value: 'active', status: bannerStatuses.active },
  { value: 'inactive', status: bannerStatuses.inactive },
];

function updateStatus(item: BannerRow, active: boolean): void {
  const undo = source.patchItems([String(item.id)], { is_active: active });
  router.patch(route('banners.updateStatus', item.id), { is_active: active }, {
    preserveScroll: true,
    preserveState: true,
    onError: undo,
  });
}

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  if (isDeleted.value) {
    return [];
  }

  return [{ id: 'is_active', label: quickFilterLabel($t('Aktyvus'), source.facets?.value.find(facet => facet.field === 'is_active')?.values.find(option => option.value === '1')?.count ?? 0), active: source.filters.value.is_active === '1' }];
});

const columns = computed<CollectionColumn[]>(() => [
  { key: 'title', label: $t('Pavadinimas'), class: 'w-56', sortField: 'title' },
  { key: 'link_url', label: $t('Nuoroda'), class: 'w-64' },
  { key: 'tenant', label: $t('forms.fields.tenant'), class: 'w-32' },
  { key: 'is_active', label: $t('Būsena'), class: 'w-28', sortField: 'is_active' },
  { key: 'created_at', label: $t('Sukurta'), class: 'w-36', sortField: 'created_at', defaultHidden: true },
  { key: 'updated_at', label: $t('Atnaujinta'), class: 'w-36', sortField: 'updated_at', defaultHidden: true },
]);

const isFiltered = computed(() => source.query.value.trim() !== '' || source.activeFilterCount.value > 0);
const emptyTitle = computed(() => {
  if (isFiltered.value) return undefined;
  return isDeleted.value ? entityText('empty_trash', 'banner') : entityText('empty', 'banner');
});
const emptyDescription = computed(() => {
  if (isFiltered.value) return undefined;
  return isDeleted.value
    ? $t('Šiukšliadėžėje nėra pašalintų banerių.')
    : $t('Sukurk pirmąjį banerį, kad jis būtų rodomas svetainėje.');
});

function restoreBanner(item: BannerRow): void {
  router.patch(route('banners.restore', item.id), {}, {
    preserveScroll: true,
    onSuccess: () => {
      source.refresh();
      toast.success($t('Baneris atkurtas.'));
    },
    onError: () => {
      toast.error($t('Nepavyko atkurti banerio.'));
    },
  });
}

function forceDeleteBanner(): void {
  if (!targetBannerToForceDelete.value) return;
  const { id } = targetBannerToForceDelete.value;
  targetBannerToForceDelete.value = null;

  router.delete(route('banners.forceDelete', id), {
    preserveScroll: true,
    onSuccess: () => {
      source.refresh();
      toast.success($t('Baneris ištrintas visam laikui.'));
    },
    onError: () => {
      toast.error($t('Nepavyko ištrinti banerio.'));
    },
  });
}
</script>
