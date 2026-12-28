<template>
  <OverviewPage
    eyebrow="ViSAK"
    :title="$t('visak.tenant_overview.title')"
    :head-title="`ViSAK · ${$t('visak.tenant_overview.title')}`"
    :lead="hasStats ? undefined : $t('visak.tenant_overview.lead_public')"
  >
    <template v-if="hasStats" #actions>
      <div class="flex flex-wrap items-center gap-3">
        <TenantScopeSelector
          compact
          :label="$t('visak.tenant_scope.stats_label')"
          :description="$t('visak.tenant_scope.stats_description')"
          :tenants="props.statsTenants"
          :selected-tenants="timelineFilters.selectedStatsTenants.value"
          @update:selected-tenants="timelineFilters.setSelectedStatsTenants"
        />
        <MultiSelect
          v-if="canScopeByInstitutionType"
          v-model="selectedTypes"
          :options="institutionTypes"
          :placeholder="entityText('all', 'institutionType')"
          :empty-text="$t('common.nothing_found')"
          :max-visible-tags="1"
          class="min-w-0 sm:min-w-72"
          data-testid="institution-type-scope"
        />
      </div>
    </template>

    <div
      v-if="hasStats"
      class="grid gap-8 lg:grid-cols-2 lg:gap-10"
      data-slot="atstovavimas-tenant-primary-section"
    >
      <div class="min-w-0">
        <InstitutionAttentionSkeleton v-if="!loadedStats" />
        <InstitutionsNeedingAttention
          v-else
          :institutions="attention"
          :title="$t('visak.institution_summary.needs_attention')"
          :limit="ATTENTION_LIMIT"
          :href="attentionHref"
          :href-label="$t('Rodyti visas')"
          :count="attention.length"
          :askable="canAskAboutActivity"
          @record="recordActivityFor"
          @ask="askAboutActivity"
        />
      </div>
      <OverviewSection
        :title="$t('visak.tenant_overview.representatives')"
        :icon="Activity"
        class="min-w-0"
        data-slot="representative-activity"
        :aria-busy="!loadedStats && !tenantTimelineData.error.value"
      >
        <RepresentativeShareBar v-if="loadedStats" :segments="activitySegments" />
        <p
          v-else-if="tenantTimelineData.error.value"
          class="text-sm text-status-danger"
          role="alert"
        >
          {{ $t('metrics.history.error') }}
        </p>
        <Skeleton v-else class="h-20 w-full" />
      </OverviewSection>
    </div>

    <!-- The timeline is a workbench: it renders only once it is near the viewport, and never on a phone. -->
    <section v-if="isAtLeastMd">
      <div ref="timelineAnchor">
        <TimelineGanttSkeleton v-if="!timelineVisible || !hasCurrentGanttRows" />
        <TenantTimelineSection
          v-else
          :available-tenants="props.ganttTenants"
          :tenant-institutions="ganttData.formattedTenantInstitutions.value"
          :meetings="ganttData.tenantMeetings.value"
          :gaps="ganttData.tenantGaps.value"
          :institution-names="tenantInstitutionNames"
          :tenant-names
          :institution-has-public-meetings="tenantInstitutionHasPublicMeetings"
          :institution-has-activity="ganttData.tenantInstitutionHasActivity.value"
          :institution-periodicity="tenantInstitutionPeriodicity"
          :duty-members="ganttData.tenantDutyMembers.value"
          :inactive-periods="ganttData.tenantInactivePeriods.value"
          :loading-segments="tenantMeetings.loadingSegments.value"
          :agenda-loader="tenantMeetings.loadAgenda"
          :members-pending
          :meetings-loading="meetingsLoadingVisible"
          :show-activity-status-option="hasStats"
          :activity-requests
          :show-activity-requests-option="canAskAboutActivity || activityRequests.length > 0"
          :timeline-bounds
          @create-meeting="onCreateMeeting"
          @create-check-in="actions.onGapCreateCheckIn"
          @range-changed="onTenantRangeChanged"
        />
        <div
          v-if="rowMembers.failed.value || tenantMeetings.lastError.value"
          class="flex flex-wrap items-center gap-2 text-sm"
          role="alert"
        >
          <span>{{
            $t(
              rowMembers.failed.value
                ? 'visak.gantt.members_load_failed'
                : 'visak.gantt.meetings_load_failed',
            )
          }}</span>
          <Button variant="outline" size="sm" voice="sentence" @click="retryGanttData">
            {{ $t('common.try_again') }}
          </Button>
        </div>
      </div>
    </section>
    <p v-else class="border-t border-border pt-3 text-sm text-muted-foreground">
      {{ $t('visak.overview.timeline.phone_note') }}
      <Link :href="route('meetings.index')" class="text-foreground underline underline-offset-4">
        {{ $t('visak.overview.timeline.phone_link') }}
      </Link>
    </p>

    <section
      v-if="hasStats"
      ref="metricsAnchor"
      class="min-h-48 min-w-0"
      data-slot="representative-metrics"
    >
      <OverviewSection :title="$t('representatives.metrics.title')" :icon="ChartNoAxesCombined">
        <p
          v-if="repMetrics.error.value && !repMetrics.isFetching.value"
          class="text-sm text-status-danger"
          role="alert"
        >
          {{ $t('metrics.history.error') }}
        </p>
        <TenantRepMetrics
          v-else
          :data="scopedRepMetrics"
          :loading="!metricsVisible || repMetrics.isFetching.value"
        />
      </OverviewSection>
    </section>

    <WorkspaceSectionTiles v-if="hasStats" workspace-key="atstovavimas" />

    <AddCheckInDialog
      v-if="actions.showCreateCheckIn.value"
      :open="!!actions.showCreateCheckIn.value"
      :institution-id="actions.showCreateCheckIn.value.institutionId!"
      :institution-name="checkInInstitutionName"
      :initial-start-date="actions.showCreateCheckIn.value.startDate"
      :initial-end-date="actions.showCreateCheckIn.value.endDate"
      @close="handleCheckInDialogClose"
    />
  </OverviewPage>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Activity, ChartNoAxesCombined } from '@lucide/vue';
import { useIntersectionObserver } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

import { provideGanttSettings } from '@/Components/Graphs/composables/useGanttSettings';
import type { GanttTimelineBounds } from '@/Components/Graphs/types';
import InstitutionsNeedingAttention from '@/Components/Home/InstitutionsNeedingAttention.vue';
import type { InstitutionActivityInsight } from '@/Components/Home/types';
import AddCheckInDialog from '@/Components/Institutions/AddCheckInDialog.vue';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import WorkspaceSectionTiles from '@/Components/Overview/WorkspaceSectionTiles.vue';
import { OverviewSection } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { MultiSelect } from '@/Components/ui/multi-select';
import { Skeleton } from '@/Components/ui/skeleton';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useAtLeast } from '@/Composables/useAtLeast';
import RepresentativeShareBar, {
  type ShareSegment,
} from '@/Features/Admin/Representatives/RepresentativeShareBar.vue';
import { InstitutionScope } from '@/Types/enums';
import { entityText } from '@/Utils/entityText';

import InstitutionAttentionSkeleton from './Components/InstitutionAttentionSkeleton.vue';
import TenantRepMetrics from './Components/TenantRepMetrics.vue';
import TenantScopeSelector from './Components/TenantScopeSelector.vue';
import TenantTimelineSection from './Components/TenantTimelineSection.vue';
import TimelineGanttSkeleton from './Components/TimelineGanttSkeleton.vue';
import { useAtstovavimasActions } from './Composables/useAtstovavimasActions';
import { useGanttChartData } from './Composables/useGanttChartData';
import { useRowMembers } from './Composables/useRowMembers';
import { useTenantMeetings } from './Composables/useTenantMeetings';
import { useTenantTimelineData } from './Composables/useTenantTimelineData';
import { provideTimelineFilters } from './Composables/useTimelineFilters';
import type {
  AtstovavimasInstitution,
  AtstovavimasTenant,
  GanttActivityRequest,
  TenantRepMetrics as TenantRepMetricsData,
} from './types';

const props = defineProps<{
  /** The padaliniai the user manages: the statistics are theirs alone. Empty for a rep. */
  statsTenants: AtstovavimasTenant[];
  canScopeByInstitutionType?: boolean;
  /** Every padalinys: the Gantt shows public meetings anywhere, plus the user's own bodies. */
  ganttTenants: AtstovavimasTenant[];
  defaultGanttTenantIds: string[];
  timelineBounds?: GanttTimelineBounds;
  /** May read ViSAK → Užduotys; the open-task number counts the selected padaliniai's tasks. */
  canViewTenantTasks: boolean;
  canAskAboutActivity?: boolean;
}>();

const ATTENTION_LIMIT = 4;

const actionWindow = useActionWindow();
const isAtLeastMd = useAtLeast('md');

const hasStats = computed(() => props.statsTenants.length > 0);

const timelineFilters = provideTimelineFilters([], props.ganttTenants, {
  statsTenants: props.statsTenants,
  defaultGanttTenantIds: props.defaultGanttTenantIds,
  ganttFollowsStats: hasStats.value,
});
const page = usePage();
const institutionTypes = computed(() =>
  (page.props.institutionTypes ?? [])
    .map((type) => ({ id: String(type.id), label: type.title ?? String(type.id) }))
    .sort((a, b) => a.label.localeCompare(b.label)),
);
const selectedTypes = ref<Array<{ id: string; label: string }>>([]);
const typeIds = computed(() =>
  props.canScopeByInstitutionType ? selectedTypes.value.map((type) => type.id).sort() : [],
);
const statsTenantIds = timelineFilters.selectedStatsTenants;
const statsTypeKey = computed(() => typeIds.value.join(','));

function matchesType(institution: AtstovavimasInstitution): boolean {
  return (
    typeIds.value.length === 0 ||
    (institution.types?.some((type) => typeIds.value.includes(String(type.id))) ?? false)
  );
}

const actions = useAtstovavimasActions([]);
const tenantTimelineData = useTenantTimelineData();
const ganttRows = useTenantTimelineData<AtstovavimasInstitution[]>('api.v1.admin.visak.gantt');
const ganttActivityRequests = useTenantTimelineData<GanttActivityRequest[]>(
  'api.v1.admin.visak.activityRequests',
);
const ganttTenantIds = computed(() =>
  [...new Set(timelineFilters.selectedTenantForGantt.value.map(String))].sort(),
);
const ganttTenantKey = computed(() => ganttTenantIds.value.join(','));
const hasCurrentGanttRows = computed(
  () => ganttRows.loadedResult.value?.tenantKey === ganttTenantKey.value,
);
const ganttInstitutionsData = computed(() =>
  hasCurrentGanttRows.value ? (ganttRows.loadedResult.value?.data ?? []).filter(matchesType) : [],
);
const activityRequests = computed(() => {
  const result = ganttActivityRequests.loadedResult.value;
  return result?.tenantKey === ganttTenantKey.value ? result.data : [];
});
const rowMembers = useRowMembers();
const memberRows = computed(() => rowMembers.withHistory(ganttInstitutionsData.value));
const membersPending = computed(() => rowMembers.pendingIds(ganttInstitutionsData.value));
const statsTenantKey = computed(() => [...new Set(statsTenantIds.value)].sort().join(','));
const loadedStats = computed(() => {
  const result = tenantTimelineData.loadedResult.value;
  return result?.tenantKey === statsTenantKey.value && result.typeKey === statsTypeKey.value
    ? result.data
    : null;
});

const activitySegments = computed<ShareSegment[]>(() => {
  const stats = loadedStats.value?.representative_activity.stats;
  if (!stats) return [];

  return [
    {
      key: 'week',
      label: $t('representatives.activity.week'),
      value: stats.activeLast7Days,
      tone: 'success',
    },
    {
      key: 'month',
      label: $t('representatives.activity.month'),
      value: stats.activeLast30Days - stats.activeLast7Days,
      tone: 'info',
    },
    {
      key: 'stale',
      label: $t('representatives.activity.stale'),
      value: stats.total - stats.activeLast30Days - stats.neverLoggedIn,
      tone: 'attention',
    },
    {
      key: 'never',
      label: $t('representatives.activity.never'),
      value: stats.neverLoggedIn,
      tone: 'danger',
    },
  ];
});

const repMetrics = useTenantTimelineData<TenantRepMetricsData>('api.v1.admin.visak.repMetrics');
const metricsAnchor = ref<HTMLElement | null>(null);
const metricsVisible = ref(false);
const scopedRepMetrics = computed(() => {
  const result = repMetrics.loadedResult.value;
  return result?.tenantKey === statsTenantKey.value && result.typeKey === statsTypeKey.value
    ? result.data
    : null;
});

useIntersectionObserver(
  metricsAnchor,
  ([entry]) => {
    if (entry?.isIntersecting) metricsVisible.value = true;
  },
  { rootMargin: '200px' },
);

watch([metricsVisible, statsTenantKey, statsTypeKey], ([visible]) => {
  if (visible) void repMetrics.load(statsTenantIds.value, false, typeIds.value);
});

provideGanttSettings();

const tenantNames = computed(() => ganttData.getTenantNames());

const attention = computed<InstitutionActivityInsight[]>(() => {
  // Name the padalinys only when the list mixes several.
  const showTenant = statsTenantIds.value.length > 1;

  return (loadedStats.value?.institutions ?? [])
    .filter(
      (institution: AtstovavimasInstitution) =>
        institution.in_summary !== false &&
        institution.activity_status?.requires_action &&
        matchesType(institution),
    )
    .sort((a, b) => (b.activity_status?.priority ?? 0) - (a.activity_status?.priority ?? 0))
    .map((institution) => ({
      id: String(institution.id),
      name: String(institution.name ?? ''),
      governance_scope: institution.governance_scope,
      tenant_name: showTenant
        ? (tenantNames.value[String(institution.tenant_id ?? institution.tenant?.id)] ?? null)
        : null,
      ...institution.activity_status,
    }));
});

const attentionHref = computed(() =>
  attention.value.length > ATTENTION_LIMIT
    ? route('institutions.index', {
        attention: 1,
        attention_tenants: statsTenantIds.value.join(','),
        ...(typeIds.value.length ? { attention_types: typeIds.value.join(',') } : {}),
      })
    : undefined,
);

function recordActivityFor(institution: InstitutionActivityInsight): void {
  actionWindow.open({
    flow: 'institution.report',
    institution: { id: institution.id, name: institution.name },
  });
}

function askAboutActivity(institutions: InstitutionActivityInsight[]): void {
  actionWindow.open({
    flow: 'activity.request',
    activityRequestFilters: {
      tenantIds: [...statsTenantIds.value],
      governanceScope: InstitutionScope.University,
    },
    institutions: institutions.map((institution) => ({
      id: institution.id,
      name: institution.name,
    })),
  });
}

// Tenant institutions are rarely the viewer's own, so the window needs the name handed to it.
function onCreateMeeting(payload: { institution_id: string | number; suggestedAt: Date }): void {
  actions.onGapCreateMeeting({
    ...payload,
    institutionName: tenantInstitutionNames.value[String(payload.institution_id)],
  });
}

// --- The timeline workbench -------------------------------------------------------------------

const timelineAnchor = ref<HTMLElement | null>(null);
const timelineVisible = ref(false);
useIntersectionObserver(
  timelineAnchor,
  ([entry]) => {
    if (entry?.isIntersecting) {
      timelineVisible.value = true;
    }
  },
  { rootMargin: '200px' },
);

const ganttActive = computed(() => isAtLeastMd.value && timelineVisible.value);
const readyTenantKey = computed(() => {
  const key = ganttTenantKey.value;
  return ganttActive.value &&
    key === ganttRows.loadedResult.value?.tenantKey &&
    ganttRows.loadedResult.value?.data.length
    ? key
    : '';
});
const tenantMeetings = useTenantMeetings(
  () => (readyTenantKey.value ? ganttTenantIds.value : []),
  () => props.timelineBounds,
);
const ganttData = useGanttChartData(
  ganttInstitutionsData,
  props.ganttTenants,
  tenantMeetings.meetings,
  memberRows,
);

function retryGanttData(): void {
  if (!readyTenantKey.value) return;
  rowMembers.retry(ganttTenantIds.value);
  if (tenantMeetings.lastError.value) tenantMeetings.retry();
}

// Only shown after 300ms so a fast cache hit never flashes it.
const meetingsLoadingVisible = ref(false);
let meetingsLoadingTimeout: ReturnType<typeof setTimeout> | null = null;
watch(tenantMeetings.isFetching, (loading) => {
  if (meetingsLoadingTimeout) {
    clearTimeout(meetingsLoadingTimeout);
  }

  if (loading) {
    meetingsLoadingTimeout = setTimeout(() => {
      meetingsLoadingVisible.value = true;
    }, 300);
  } else {
    meetingsLoadingVisible.value = false;
  }
});

onUnmounted(() => {
  if (meetingsLoadingTimeout) clearTimeout(meetingsLoadingTimeout);
});

watch(
  ganttRows.isFetching,
  (loading) => {
    timelineFilters.tenantInstitutionsLoading.value = loading;
  },
  { immediate: true },
);

watch(
  ganttRows.loadedResult,
  (result) => {
    timelineFilters.tenantInstitutionsLoaded.value = result !== null;
  },
  { immediate: true },
);

function onTenantRangeChanged(min: Date, max: Date): void {
  tenantMeetings.ensureRange(min, max);
}

onMounted(() => {
  tenantTimelineData.load(statsTenantIds.value, false, typeIds.value);
});

watch(
  [ganttActive, ganttTenantKey],
  ([active, key]) => {
    if (!active || !key) return;
    ganttRows.load(ganttTenantIds.value);
    ganttActivityRequests.load(ganttTenantIds.value);
  },
  { immediate: true },
);

watch(readyTenantKey, (key) => {
  tenantMeetings.reset({ reload: Boolean(key) });
  if (key) void rowMembers.load(ganttTenantIds.value);
  else rowMembers.reset();
});

watch([statsTenantKey, statsTypeKey], () => {
  tenantTimelineData.load(statsTenantIds.value, false, typeIds.value);
});

// --- Gantt lookup maps ------------------------------------------------------------------------

const tenantInstitutionNames = computed(() => {
  const result: Record<string, string> = {};
  for (const institution of ganttData.tenantInstitutions.value) {
    result[institution.id as string] = String(institution.name ?? '');
  }
  return result;
});

const tenantInstitutionHasPublicMeetings = computed(() => {
  const result: Record<string, boolean> = {};
  for (const institution of ganttData.tenantInstitutions.value) {
    result[institution.id as string] = Boolean(institution.has_public_meetings);
  }
  return result;
});

const tenantInstitutionPeriodicity = computed(() =>
  ganttData.getInstitutionPeriodicity(
    ganttData.tenantInstitutions.value as unknown as AtstovavimasInstitution[],
  ),
);

const checkInInstitutionName = computed(() => {
  const institutionId = actions.showCreateCheckIn.value?.institutionId;

  return institutionId ? tenantInstitutionNames.value[institutionId] : undefined;
});

function handleCheckInDialogClose(): void {
  actions.showCreateCheckIn.value = null;
  refreshDashboard();
}

watch(actionWindow.isOpen, (open, wasOpen) => {
  if (wasOpen && !open) refreshDashboard();
});

function refreshDashboard(): void {
  tenantTimelineData.load(statsTenantIds.value, true, typeIds.value);
  if (metricsVisible.value) void repMetrics.load(statsTenantIds.value, true, typeIds.value);
  if (ganttActive.value) {
    ganttRows.load(timelineFilters.selectedTenantForGantt.value, true);
    ganttActivityRequests.load(timelineFilters.selectedTenantForGantt.value, true);
  }
  if (readyTenantKey.value) {
    tenantMeetings.refresh();
    void rowMembers.load(ganttTenantIds.value, true);
  }
}
</script>
