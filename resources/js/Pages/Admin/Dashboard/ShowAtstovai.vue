<template>
  <OverviewPage
    eyebrow="ViSAK"
    :title="$t('representatives.title')"
    :head-title="`ViSAK · ${$t('representatives.title')}`"
    :lead="$t('representatives.lead')"
  >
    <template v-if="tenants.length > 1" #actions>
      <TenantScopeSelector
        compact
        :description="$t('representatives.tenant_scope_description')"
        :tenants
        :selected-tenants
        @update:selected-tenants="selectTenants"
      />
    </template>

    <Deferred data="overview">
      <template #fallback>
        <OverviewNumbersSkeleton :count="3" />
      </template>

      <template v-if="overview">
        <ul class="grid grid-cols-2 gap-x-6 gap-y-4 border-t border-border pt-4 sm:grid-cols-3" data-slot="representative-numbers">
          <li v-for="number in numbers" :key="number.key" class="flex flex-col gap-1">
            <span :class="['text-3xl font-semibold leading-none tabular-nums', number.danger && number.value > 0 && 'text-status-danger']">
              {{ number.value }}
            </span>
            <span class="text-sm text-muted-foreground">{{ number.label }}</span>
          </li>
        </ul>
        <div class="grid gap-8 lg:grid-cols-2 lg:gap-10">
          <OverviewSection :title="$t('representatives.activity.title')" :icon="Activity" variant="home" data-slot="representative-activity">
            <RepresentativeShareBar :segments="activitySegments" />
            <p class="text-sm text-muted-foreground" data-slot="representative-own-work">
              {{ $t('representatives.activity.own_work', { count: String(overview.summary.recordedOwn), total: String(inOffice) }) }}
            </p>
            <p class="text-xs text-muted-foreground">
              {{ $t('representatives.activity.caption') }}
            </p>
          </OverviewSection>
          <section v-if="hasMetrics" ref="metricsAnchor" class="min-h-48 min-w-0" data-slot="representative-metrics">
            <OverviewSection :title="$t('representatives.metrics.title')" :icon="ChartNoAxesCombined" variant="home">
              <p v-if="repMetrics.error.value" class="text-sm text-status-danger" role="alert">
                {{ $t('metrics.history.error') }}
              </p>
              <TenantRepMetrics :data="scopedRepMetrics" :loading="!metricsVisible || repMetrics.isFetching.value" />
            </OverviewSection>
          </section>
        </div>
      </template>
    </Deferred>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Deferred, router } from '@inertiajs/vue3';
import { Activity, ChartNoAxesCombined } from '@lucide/vue';
import { useIntersectionObserver } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { OverviewSection } from '@/Components/Patterns';
import { useApi } from '@/Composables/useApi';
import RepresentativeShareBar, { type ShareSegment } from '@/Features/Admin/Representatives/RepresentativeShareBar.vue';
import type { RepresentativesOverview } from '@/Features/Admin/Representatives/types';

import OverviewNumbersSkeleton from './Components/OverviewNumbersSkeleton.vue';
import TenantRepMetrics from './Components/TenantRepMetrics.vue';
import TenantScopeSelector from './Components/TenantScopeSelector.vue';
import type { AtstovavimasTenant, TenantRepMetrics as TenantRepMetricsData } from './types';

const props = defineProps<{
  /** The padaliniai the viewer manages; empty for a coordinator who only coordinates. */
  tenants: AtstovavimasTenant[];
  selectedTenantIds: string[];
  overview?: RepresentativesOverview;
}>();

const selectedTenants = ref<string[]>([...props.selectedTenantIds]);
watch(() => props.selectedTenantIds, (ids) => {
  selectedTenants.value = [...ids];
});

function selectTenants(ids: string[]): void {
  selectedTenants.value = ids;
  router.reload({ data: { tenants: ids }, only: ['selectedTenantIds', 'overview'] });
}

const inOffice = computed(() => (props.overview?.summary.total ?? 0) - (props.overview?.summary.incoming ?? 0));

const numbers = computed(() => {
  const summary = props.overview?.summary;
  if (!summary) return [];

  return [
    { key: 'total', label: $t('representatives.numbers.total'), value: summary.total },
    { key: 'attention', label: $t('representatives.attention.title'), value: summary.attention, danger: true },
    { key: 'incoming', label: $t('representatives.numbers.incoming'), value: summary.incoming },
  ];
});

const activitySegments = computed<ShareSegment[]>(() => {
  const activity = props.overview?.summary.activity;

  return [
    { key: 'week', label: $t('representatives.activity.week'), value: activity?.week ?? 0, tone: 'success' },
    { key: 'month', label: $t('representatives.activity.month'), value: activity?.month ?? 0, tone: 'info' },
    { key: 'stale', label: $t('representatives.activity.stale'), value: activity?.stale ?? 0, tone: 'attention' },
    { key: 'never', label: $t('representatives.activity.never'), value: activity?.never ?? 0, tone: 'danger' },
  ];
});

// --- Padalinys metrics: the heaviest request, loaded once the panel nears the viewport. ---------

const hasMetrics = computed(() => selectedTenants.value.length > 0);
const repMetrics = useApi<TenantRepMetricsData>(
  computed(() => route('api.v1.admin.visak.repMetrics', { tenant_ids: selectedTenants.value })),
  { immediate: false, refetch: false, showErrorToast: false },
);
const metricsAnchor = ref<HTMLElement | null>(null);
const metricsVisible = ref(false);
const metricsLoadedScope = ref('');
const metricsScope = computed(() => selectedTenants.value.join(','));
const scopedRepMetrics = computed(() => metricsLoadedScope.value === metricsScope.value ? repMetrics.data.value : null);

useIntersectionObserver(metricsAnchor, ([entry]) => {
  if (entry?.isIntersecting) metricsVisible.value = true;
}, { rootMargin: '200px' });

watch([metricsVisible, metricsScope], async ([visible, scope]) => {
  if (!visible || !hasMetrics.value) return;
  metricsLoadedScope.value = '';
  repMetrics.abort();
  await repMetrics.execute();
  if (metricsScope.value === scope) metricsLoadedScope.value = scope;
});
</script>
