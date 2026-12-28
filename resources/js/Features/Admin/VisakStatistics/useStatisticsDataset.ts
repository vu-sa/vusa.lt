import { shallowRef, ref, watch, type Ref } from 'vue';

import { apiRequest } from '@/Composables/useApi';

import type {
  StatisticsComparison,
  StatisticsCoverage,
  StatisticsMeetings,
  StatisticsRecords,
  StatisticsTemplates,
} from './types';

interface StatisticsDatasets {
  coverage: StatisticsCoverage;
  meetings: StatisticsMeetings;
  records: StatisticsRecords;
  comparison: StatisticsComparison;
  templates: StatisticsTemplates;
}

export interface StatisticsQuery {
  cadence_id?: string;
  from?: string;
  to?: string;
  tenant_ids?: number[];
  type_ids?: number[];
}

export function useStatisticsDataset<Group extends keyof StatisticsDatasets>(
  group: Group,
  filters: Ref<StatisticsQuery>,
  enabled: Ref<boolean>,
) {
  const data = shallowRef<StatisticsDatasets[Group]>();
  const failed = ref(false);
  const attempt = ref(0);

  let loaded: StatisticsQuery | undefined;

  watch(
    [filters, enabled, attempt],
    async ([query, active], _, onCleanup) => {
      // Leaving a tab and coming back needs no second request.
      if (loaded === query) {
        return;
      }
      loaded = undefined;
      data.value = undefined;
      failed.value = false;
      if (!active) {
        return;
      }

      const controller = new AbortController();
      onCleanup(() => controller.abort());
      try {
        const result = await apiRequest<StatisticsDatasets[Group]>(
          route('api.v1.admin.visak.statistics', { group, ...query }),
          { signal: controller.signal },
        );

        if (!controller.signal.aborted) {
          data.value = result.data ?? undefined;
          failed.value = !result.ok || result.data === null;
          loaded = failed.value ? undefined : query;
        }
      } catch {
        if (!controller.signal.aborted) {
          failed.value = true;
        }
      }
    },
    { immediate: true },
  );

  function retry(): void {
    attempt.value++;
  }

  return { data, failed, retry };
}
