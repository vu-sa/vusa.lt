import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick, ref } from 'vue';

import { apiRequest, type ApiResult } from '@/Composables/useApi';

import DonutShareChart from '../DonutShareChart.vue';
import MeetingFormatsPanel from '../MeetingFormatsPanel.vue';
import type { StatisticsMeetings } from '../types';
import { useStatisticsDataset, type StatisticsQuery } from '../useStatisticsDataset';

vi.mock('@/Composables/useApi', () => ({ apiRequest: vi.fn() }));

function response(data: StatisticsMeetings | null): ApiResult<StatisticsMeetings> {
  return { ok: data !== null, status: data ? 200 : 503, headers: null, data, body: null, message: null, errors: null, meta: null };
}

function meetings(total: number): StatisticsMeetings {
  return {
    period: { cadence_id: null, label: '', from: '2026-01-01', to: '2026-10-01' },
    total_meetings: total,
    meetings_by_type: [],
    formats_by_tenant: [{ tenant_id: 1, shortname: 'VU SA IF', in_person: total, remote: 0, email: 0, unset: 0, total }],
    outcomes: { totals: { aligned: 0, misaligned: 0, mixed: 0, neutral: 0, unknown: 0, discussed: 0, deferred: 0 }, by_tenant: [], by_type: [] },
    timeliness: { totals: { within_week: 0, late: 0, total: 0 }, by_tenant: [] },
    activity_requests: { totals: { answered: 0, resolved: 0, pending: 0, expired: 0, total: 0 }, by_tenant: [] },
    benchmark: { timeliness: null, representatives: null },
  };
}

function mountPanel() {
  const enabled = ref(false);
  const filters = ref<StatisticsQuery>({ tenant_ids: [1] });
  const host = defineComponent({
    setup() {
      const { data, failed, retry } = useStatisticsDataset('meetings', filters, enabled);
      return () => [
        ...(data.value ? [h(MeetingFormatsPanel, { statistics: data.value }), h(MeetingFormatsPanel, { statistics: data.value })] : []),
        ...(failed.value ? [h('button', { onClick: retry }, 'Retry')] : []),
      ];
    },
  });
  return { wrapper: mount(host, { global: { stubs: { DonutShareChart: true } } }), enabled, filters };
}

describe('standalone meeting formats', () => {
  beforeEach(() => vi.mocked(apiRequest).mockReset());

  it('fetches just the meetings group on demand and shares it between panels', async () => {
    vi.mocked(apiRequest).mockResolvedValue(response(meetings(4)));
    const { wrapper, enabled } = mountPanel();
    expect(apiRequest).not.toHaveBeenCalled();

    enabled.value = true;
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledExactlyOnceWith(
      expect.stringContaining('/mocked-route/api.v1.admin.visak.statistics?group=meetings'),
      { signal: expect.any(AbortSignal) },
    );
    expect(wrapper.findAllComponents(DonutShareChart)).toHaveLength(2);
    expect(wrapper.getComponent(DonutShareChart).props('segments')[0]?.value).toBe(4);
    wrapper.unmount();
  });

  it('discards an old scope response and retries the active scope after a failure', async () => {
    let finishOld!: (result: ApiResult<StatisticsMeetings>) => void;
    vi.mocked(apiRequest)
      .mockImplementationOnce(() => new Promise((resolve) => {
        finishOld = resolve;
      }))
      .mockResolvedValueOnce(response(null))
      .mockResolvedValueOnce(response(meetings(2)));

    const { wrapper, enabled, filters } = mountPanel();
    enabled.value = true;
    await nextTick();
    filters.value = { tenant_ids: [2] };
    await flushPromises();
    expect(vi.mocked(apiRequest).mock.calls[0]?.[1]?.signal?.aborted).toBe(true);

    finishOld(response(meetings(9)));
    await flushPromises();
    expect(wrapper.findComponent(DonutShareChart).exists()).toBe(false);

    await wrapper.get('button').trigger('click');
    await flushPromises();
    expect(wrapper.getComponent(DonutShareChart).props('segments')[0]?.value).toBe(2);
    wrapper.unmount();
  });
});
