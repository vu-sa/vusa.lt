<template>
  <CollectionPage
    :create-action="
      canCreateStep
        ? { label: $t('learning_library.library.new_step'), href: route('learningSteps.create') }
        : undefined
    "
    collection="learningSteps"
    :eyebrow="$t('shell.workspaces.wiki.title')"
    :title="$t('learning.pages.library')"
    :source
    :columns
    :item-key="stepKey"
    :row-actions
    :quick-filters
    default-view="table"
    table-fixed
    :search-placeholder="$t('learning_library.library.search_placeholder')"
    @quick-filter="toggleQuickFilter"
    @row-action="(item, key) => selectRowAction(key, item)"
  >
    <template v-if="canReorder" #actions>
      <Button
        type="button"
        variant="outline"
        voice="sentence"
        data-testid="reorder-steps"
        @click="orderOpen = true"
      >
        <ArrowDownUp class="size-4" aria-hidden="true" />{{ $t('Keisti tvarką') }}
      </Button>
    </template>

    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow
        :actions="view === 'preview' ? [] : recordActions"
        class="px-3 py-3 sm:px-4"
        @select="(key) => selectRowAction(key, item)"
      >
        <div class="min-w-0 flex-1 space-y-1.5">
          <div class="flex flex-wrap items-center gap-2">
            <Link
              :href="route('learningSteps.show', item.id)"
              class="font-medium text-foreground hover:text-brand"
            >
              {{ item.title }}
            </Link>
            <StatusBadge
              v-if="!item.isActive"
              :status="bannerStatuses.inactive"
              voice="sentence"
              data-testid="step-inactive-badge"
            />
          </div>
          <div class="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
            <StatusBadge :status="learningStepKinds[item.kind]" voice="sentence" />
            <span>· {{ audienceSummary(item) }}</span>
            <StatusBadge
              :status="learningStepImportances[highestImportance(item)]"
              voice="sentence"
            />
          </div>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <div v-if="column.key === 'title'" class="space-y-1">
        <div class="flex flex-wrap items-center gap-2">
          <Link
            :href="route('learningSteps.show', item.id)"
            class="font-medium text-foreground hover:text-brand"
          >
            {{ item.title }}
          </Link>
          <StatusBadge
            v-if="!item.isActive"
            :status="bannerStatuses.inactive"
            voice="sentence"
            data-testid="step-inactive-badge"
          />
        </div>
      </div>
      <StatusBadge
        v-else-if="column.key === 'kind'"
        :status="learningStepKinds[item.kind]"
        voice="sentence"
      />
      <span v-else-if="column.key === 'audience'" class="text-sm text-muted-foreground">{{
        audienceSummary(item) || '—'
      }}</span>
      <StatusBadge
        v-else-if="column.key === 'importance'"
        :status="learningStepImportances[highestImportance(item)]"
        voice="sentence"
      />
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="BookOpen"
        :title="$t('learning_library.library.empty_title')"
        :description="$t('learning_library.library.empty_description')"
        :action-label="canCreateStep ? $t('learning_library.library.new_step') : undefined"
        @action="router.visit(route('learningSteps.create'))"
      />
    </template>
  </CollectionPage>
  <LearningStepOrderSheet v-if="canReorder" v-model:open="orderOpen" :steps />
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ArrowDownUp, BookOpen, Pencil } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, toRef } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { useLocalCollectionSource } from '@/Composables/useCollectionSource';
import {
  bannerStatuses,
  learningStepImportances,
  learningStepKinds,
} from '@/Constants/statusIcons';
import LearningStepOrderSheet from '@/Features/Admin/Learning/LearningStepOrderSheet.vue';
import { LearningAudienceType, LearningImportance, LearningStepKind } from '@/Types/enums';
import type { LearningLibraryStep } from '@/Types/learning';

const props = withDefaults(
  defineProps<{
    steps: LearningLibraryStep[];
    audienceTypes?: LearningAudienceType[];
    canCreate?: boolean;
  }>(),
  { audienceTypes: () => Object.values(LearningAudienceType) },
);
function audienceSummary(step: LearningLibraryStep) {
  return (
    step.audiences
      .slice(0, 2)
      .map((audience) => audience.label)
      .join(', ') + (step.audiences.length > 2 ? ` +${step.audiences.length - 2}` : '')
  );
}
function highestImportance(step: LearningLibraryStep): LearningImportance {
  return (
    Object.values(LearningImportance).find((importance) =>
      step.audiences.some((audience) => audience.importance === importance),
    ) ?? LearningImportance.Optional
  );
}

const canCreateStep = computed(() => Boolean(props.canCreate));
// Positions are shared, so someone who may move only some of the steps gets no reordering.
const canReorder = computed(
  () => props.steps.length > 1 && props.steps.every((step) => step.canUpdate),
);
const orderOpen = ref(false);
const stepKey = (step: LearningLibraryStep) => step.id;

const source = useLocalCollectionSource<LearningLibraryStep>({
  items: toRef(props, 'steps'),
  searchText: (step) => [step.title, ...step.audiences.map((audience) => audience.label)],
  defaultSort: 'order:asc',
  sortOptions: () => [
    {
      value: 'order:asc',
      label: $t('learning_library.library.sort.order_asc'),
      by: (step) => step.order,
    },
    {
      value: 'title:asc',
      label: $t('learning_library.library.sort.title_asc'),
      by: (step) => step.title,
    },
    {
      value: 'title:desc',
      label: $t('learning_library.library.sort.title_desc'),
      by: (step) => step.title,
    },
  ],
  facets: [
    {
      field: 'audience',
      label: $t('learning_library.library.filters.audience'),
      get: (step) => step.audienceTypes.filter((type) => props.audienceTypes.includes(type)),
      valueLabel: (value) => $t(`learning.audience_types.${value}`),
    },
    {
      field: 'kind',
      label: $t('learning_library.library.filters.kind'),
      get: (step) => step.kind,
      valueLabel: (value) => $t(`learning.kinds.${value}`),
    },
    {
      field: 'importance',
      label: $t('learning_library.library.filters.importance'),
      get: (step) => highestImportance(step),
      valueLabel: (value) => $t(`learning.importance.${value}`),
    },
  ],
});

// Only the main splits sit above the table; audience, importance and the rest stay in the filter panel.
const QUICK_FILTERS = [
  {
    field: 'kind',
    value: LearningStepKind.Action,
    label: 'learning_library.library.quick.actions',
  },
  {
    field: 'kind',
    value: LearningStepKind.MeetingPrep,
    label: 'learning_library.library.quick.meeting_prep',
  },
];

const quickFilters = computed<CollectionQuickFilter[]>(() =>
  QUICK_FILTERS.flatMap(({ field, value, label }) => {
    const option = source.facets.value
      .find((facet) => facet.field === field)
      ?.values.find((candidate) => candidate.value === value);
    return option
      ? [
          {
            id: `${field}:${value}`,
            label: quickFilterLabel($t(label), option.count ?? 0),
            active: option.isSelected,
          },
        ]
      : [];
  }),
);

function toggleQuickFilter(id: string): void {
  const [field, value] = id.split(':');
  if (field && value) {
    source.toggleFilter(field, value);
  }
}

const columns = computed<CollectionColumn[]>(() => [
  { key: 'title', label: $t('learning_library.library.columns.title'), sortField: 'title' },
  { key: 'kind', label: $t('learning_library.library.columns.kind'), class: 'w-44' },
  { key: 'audience', label: $t('learning_library.library.columns.audience'), class: 'w-44' },
  { key: 'importance', label: $t('learning_library.library.columns.importance'), class: 'w-40' },
]);

const rowActions = (step: LearningLibraryStep): CollectionRowAction[] => [
  {
    key: 'open',
    role: 'open' as const,
    primary: true,
    label: $t('common.open'),
    href: route('learningSteps.show', step.id),
  },
  ...(step.canUpdate
    ? [
        {
          key: 'edit',
          role: 'edit' as const,
          label: $t('common.edit'),
          icon: Pencil,
          href: route('learningSteps.edit', step.id),
        },
      ]
    : []),
];

function selectRowAction(key: string, step: LearningLibraryStep): void {
  if (key === 'open') {
    router.visit(route('learningSteps.show', step.id));
  } else if (key === 'edit' && step.canUpdate) {
    router.visit(route('learningSteps.edit', step.id));
  }
}
</script>
