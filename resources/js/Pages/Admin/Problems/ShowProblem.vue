<template>
  <RecordPage
    v-model:section="currentSection"
    section-query-key="tab"
    :history-subject="{ type: 'problem', id: problem.id }"
    :title="localizedTitle"
    :entity-type="ModelEnum.PROBLEM"
    :status="problemStatuses[problem.status as ProblemStatus]"
    :status-detail="durationText"
    :facts="recordFacts"
    :sections="tabs"
    :primary-action
    :overflow-actions
    @action="handleRecordAction"
  >
    <template #status>
      <RecordStatusMenu
        :label="$t('problems.show.status')"
        :value="problem.status"
        :options="statusOptions"
        :editable="canUpdate"
        :pending="statusChanging"
        @change="handleStatusChange"
      />
    </template>

    <template #aprasymas>
      <div class="max-w-3xl space-y-4">
        <!-- v-html: sanitized on write (Problem::sanitizedHtmlTranslations) -->
        <div
          v-if="localizedDescription"
          class="prose prose-zinc dark:prose-invert max-w-none text-sm"
          v-html="localizedDescription"
        />
        <p v-else class="text-sm text-muted-foreground italic">
          {{ $t('problems.show.no_description') }}
        </p>
      </div>
    </template>

    <template #veiksmai>
      <!-- Goals pilot: steps are the record of what was done; the older free text stays above as a summary. -->
      <div v-if="goalsExperiment" class="space-y-8">
        <!-- v-html: sanitized on write (Problem::sanitizedHtmlTranslations) -->
        <div
          v-if="hasStepsTaken"
          class="prose prose-zinc dark:prose-invert max-w-3xl text-sm"
          v-html="localizedStepsTaken"
        />
        <Deferred data="goalLinks">
          <template #fallback>
            <div class="space-y-2">
              <Skeleton class="h-11" />
              <Skeleton class="h-11" />
            </div>
          </template>
          <ProblemStepsPanel
            v-if="goalLinks"
            :problem-id="problem.id"
            :steps="goalLinks.steps"
            :goals="goalLinks.goals"
            :can-update
          />
        </Deferred>
      </div>
      <div v-else class="max-w-3xl space-y-4">
        <!-- v-html: sanitized on write (Problem::sanitizedHtmlTranslations) -->
        <div
          v-if="hasStepsTaken"
          class="prose prose-zinc dark:prose-invert max-w-none text-sm"
          v-html="localizedStepsTaken"
        />
        <EmptyState
          v-else
          :title="$t('problems.show.no_steps_title')"
          :description="$t('problems.show.no_steps_description')"
          :action-icon="Edit"
          :action-label="canUpdate ? $t('problems.show.add_steps') : undefined"
          @action="router.visit(route('problems.edit', problem.id))"
        />
      </div>
    </template>

    <template #sprendimas>
      <div class="max-w-3xl space-y-4">
        <!-- v-html: sanitized on write (Problem::sanitizedHtmlTranslations) -->
        <div
          v-if="hasSolution"
          class="border border-status-success-border bg-status-success-surface p-4 text-sm text-foreground"
          v-html="localizedSolution"
        />
        <EmptyState
          v-else
          :icon="Lightbulb"
          :title="$t('problems.show.unresolved_title')"
          :description="$t('problems.show.unresolved_description')"
          :action-icon="Edit"
          :action-label="canUpdate ? $t('problems.show.add_solution') : undefined"
          @action="router.visit(route('problems.edit', problem.id))"
        />
      </div>
    </template>

    <template #institucijos>
      <div class="max-w-3xl">
        <div v-if="problem.institutions?.length" class="-mx-2">
          <Link
            v-for="inst in problem.institutions"
            :key="inst.id"
            :href="route('institutions.show', inst.id)"
            class="flex min-h-11 items-center justify-between gap-3 px-2 py-2 transition-colors hover:bg-accent"
          >
            <InstitutionName
              :name="getTranslatedValue(inst.name, getActiveLanguage())"
              :archived="inst.is_active === false"
              native-title
              class="text-sm font-medium"
            />
            <ChevronRight class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
          </Link>
        </div>
        <EmptyState
          v-else
          :icon="Building2"
          :title="$t('problems.show.no_institutions_title')"
          :description="$t('problems.show.no_institutions_description')"
        />
      </div>
    </template>

    <template #posedziai>
      <ul class="max-w-3xl divide-y divide-border" data-testid="problem-agenda-items">
        <li v-for="item in agendaItems" :key="item.id">
          <Link
            :href="route('agendaItems.show', item.id)"
            class="flex min-h-11 items-center gap-4 px-2 py-3 transition-colors hover:bg-accent sm:px-3"
          >
            <span class="w-24 shrink-0 text-sm text-muted-foreground tabular-nums">
              {{ item.start_time ? formatDate(new Date(item.start_time)) : '—' }}
            </span>
            <span class="min-w-0 flex-1">
              <span class="block truncate text-sm font-medium text-foreground">{{
                item.title
              }}</span>
              <span
                v-if="item.institutions.length"
                class="block truncate text-xs text-muted-foreground"
                >{{ item.institutions.join(', ') }}</span
              >
            </span>
            <ChevronRight class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
          </Link>
        </li>
      </ul>
    </template>

    <template v-if="goalsExperiment" #tikslai>
      <Deferred data="goalLinks">
        <template #fallback>
          <Skeleton class="h-11" />
        </template>
        <LinkedGoalList v-if="goalLinks?.goals.length" :goals="goalLinks.goals" />
        <p v-else class="text-sm text-muted-foreground">
          {{ $t('goals.problem_panel.no_goals') }}
        </p>
      </Deferred>
    </template>

    <template #activity>
      <RecordActivity
        v-if="showComments"
        commentable-type="problem"
        :commentable-id="problem.id"
        @cancel-empty="hideComments"
      />
      <FillActionButton v-else :label="entityText('add', 'comment')" @click="revealComments" />
    </template>
  </RecordPage>

  <ConfirmDialog
    v-model:open="showDeleteDialog"
    v-bind="deleteDialog(localizedTitle)"
    @confirm="handleDelete"
  />
</template>

<script setup lang="ts">
import { Deferred, Link, router } from '@inertiajs/vue3';
import { Building2, ChevronRight, Edit, Lightbulb, Trash2 } from '@lucide/vue';
import { getActiveLanguage, trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import RecordPage, {
  type RecordAction,
  type RecordFact,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import { ConfirmDialog, EmptyState, RecordStatusMenu } from '@/Components/Patterns';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import { useRevealedComments } from '@/Composables/useRevealedComments';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { problemStatuses, type ProblemStatus } from '@/Constants/statusIcons';
import LinkedGoalList from '@/Features/Admin/Goals/LinkedGoalList.vue';
import ProblemStepsPanel from '@/Features/Admin/Goals/ProblemStepsPanel.vue';
import type { ProblemGoalLinks } from '@/Features/Admin/Goals/types';
import { ModelEnum } from '@/Types/enums';
import { formatDate } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  commentsCount?: number;
  problem: App.Entities.Problem;
  /** Where representatives raised the problem, limited to meetings the reader may open. */
  agendaItems?: {
    id: string;
    title: string;
    meeting_id: string;
    start_time: string | null;
    institutions: string[];
  }[];
  canUpdate: boolean;
  canDelete: boolean;
  /** Goals pilot: set only inside it, with `goalLinks` deferred. */
  goalsExperiment?: boolean;
  goalLinks?: ProblemGoalLinks;
}>();
const { showComments, revealComments, hideComments } = useRevealedComments(
  () => props.commentsCount ?? 0,
);

const agendaItems = computed(() => props.agendaItems ?? []);
const showDeleteDialog = ref(false);
const statusChanging = ref(false);
const currentSection = ref('aprasymas');

const getLocalized = (field: string[] | Record<string, string> | null | undefined): string => {
  if (!field) return '';
  const locale = getActiveLanguage() as 'lt' | 'en';
  if (typeof field === 'object') {
    return getTranslatedValue(field as Record<string, string>, locale);
  }
  return String(field);
};

const localizedTitle = computed(
  () => getLocalized(props.problem.title as Record<string, string>) || '—',
);
const localizedDescription = computed(() =>
  getLocalized(props.problem.description as Record<string, string>),
);
const localizedStepsTaken = computed(() =>
  getLocalized(props.problem.steps_taken as Record<string, string>),
);
const localizedSolution = computed(() =>
  getLocalized(props.problem.solution as Record<string, string>),
);

const stripHtml = (html: string): string => html.replace(/<[^>]*>/g, '').trim();

const hasStepsTaken = computed(() => stripHtml(localizedStepsTaken.value).length > 0);
const hasSolution = computed(() => stripHtml(localizedSolution.value).length > 0);

const createdByUser = computed(() => {
  const val = props.problem.created_by;
  return val && typeof val === 'object' ? (val as unknown as App.Entities.User) : null;
});

const durationText = computed(() => {
  const occurredAt = new Date(props.problem.occurred_at);
  const endDate = props.problem.resolved_at ? new Date(props.problem.resolved_at) : new Date();
  const diffDays = Math.round((endDate.getTime() - occurredAt.getTime()) / (1000 * 60 * 60 * 24));

  if (props.problem.status === 'resolved' && props.problem.resolved_at) {
    return $t('problems.show.duration_resolved', { count: String(diffDays) });
  }
  return $t('problems.show.duration_open', { count: String(diffDays) });
});

const recordFacts = computed<RecordFact[]>(() => [
  {
    key: 'occurred_at',
    size: 'short',
    label: $t('entities.problem.occurred_at'),
    value: formatDate(new Date(props.problem.occurred_at)),
  },
  ...(props.problem.resolved_at
    ? [
        {
          key: 'resolved_at',
          size: 'short' as const,
          label: $t('entities.problem.resolved_at'),
          value: formatDate(new Date(props.problem.resolved_at)),
        },
      ]
    : []),
  ...(props.problem.tenant
    ? [
        {
          key: 'tenant',
          size: 'short' as const,
          label: $tChoice('entities.tenant.model', 1),
          value: props.problem.tenant.shortname,
        },
      ]
    : []),
  {
    key: 'responsible',
    label: $t('entities.problem.responsible_user'),
    value: props.problem.responsible_user?.name ?? '—',
  },
  ...(createdByUser.value
    ? [
        {
          key: 'creator',
          label: $t('problems.show.created_by_label'),
          value: createdByUser.value.name,
        },
      ]
    : []),
  ...(props.problem.categories?.length
    ? [
        {
          key: 'categories',
          size: 'long' as const,
          label: $t('Kategorijos'),
          value: props.problem.categories.map((category) => category.name).join(', '),
        },
      ]
    : []),
]);

const tabs = computed<RecordPageSection[]>(() => [
  { value: 'aprasymas', label: $t('problems.show.tab_description') },
  {
    value: 'veiksmai',
    label: $t('problems.show.tab_steps'),
    count: props.goalLinks ? props.goalLinks.steps.length : hasStepsTaken.value ? 1 : 0,
  },
  {
    value: 'sprendimas',
    label: $t('problems.show.tab_solution'),
    count: hasSolution.value ? 1 : 0,
  },
  ...(agendaItems.value.length
    ? [
        {
          value: 'posedziai',
          label: $t('problems.show.tab_meetings'),
          count: agendaItems.value.length,
        },
      ]
    : []),
  ...(props.problem.institutions?.length
    ? [
        {
          value: 'institucijos',
          label: $tChoice('entities.institution.model', 2),
          count: props.problem.institutions.length,
        },
      ]
    : []),
  ...(props.goalsExperiment
    ? [
        {
          value: 'tikslai',
          label: $t('goals.problem_panel.goals'),
          count: props.goalLinks?.goals.length,
        },
      ]
    : []),
]);

const statusOptions = (['open', 'in_progress', 'resolved'] as const).map((value) => ({
  value,
  status: problemStatuses[value],
}));

const primaryAction = computed<RecordAction | undefined>(() => {
  if (props.canUpdate) {
    return {
      key: 'edit',
      label: $t('common.edit'),
      icon: Edit,
      href: route('problems.edit', props.problem.id),
    };
  }
  return undefined;
});

const overflowActions = computed<RecordAction[]>(() => {
  const actions: RecordAction[] = [];

  if (props.canDelete) {
    actions.push({
      key: 'delete',
      group: 'delete',
      role: 'delete',
      label: entityText('delete', 'problem'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

function handleRecordAction(key: string): void {
  if (key === 'delete') {
    showDeleteDialog.value = true;
  }
}

const handleStatusChange = (status: string) => {
  statusChanging.value = true;
  router.patch(
    route('problems.updateStatus', props.problem.id),
    { status },
    {
      preserveScroll: true,
      except: ['goalLinks'],
      onFinish: () => {
        statusChanging.value = false;
      },
    },
  );
};

const handleDelete = () => {
  router.delete(route('problems.destroy', props.problem.id), {
    onSuccess: () => {
      showDeleteDialog.value = false;
    },
  });
};
</script>
