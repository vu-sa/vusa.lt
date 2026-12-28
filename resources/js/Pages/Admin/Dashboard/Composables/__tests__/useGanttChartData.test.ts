import { describe, expect, it } from 'vite-plus/test';
import { computed, ref } from 'vue';

import type { AtstovavimasInstitution } from '../../types';
import { useGanttChartData } from '../useGanttChartData';

describe('useGanttChartData', () => {
  it('keeps is_internal on formatted tenant institutions', () => {
    const institutions = ref([
      { id: 'a', name: 'VU SA Parlamentas', tenant_id: '1', is_internal: true },
      { id: 'b', name: 'VU Senatas', tenant_id: '1', is_internal: false },
    ] as unknown as AtstovavimasInstitution[]);

    const { formattedTenantInstitutions } = useGanttChartData(
      institutions,
      [],
      computed(() => []),
    );

    expect(formattedTenantInstitutions.value.map((i) => i.is_internal)).toEqual([true, false]);
  });

  it('counts a past check-in as activity', () => {
    const institutions = ref([
      { id: 'a', name: 'A', check_ins: [{ id: 'c1' }] },
      { id: 'b', name: 'B', check_ins: [] },
    ] as unknown as AtstovavimasInstitution[]);

    const { tenantInstitutionHasActivity } = useGanttChartData(
      institutions,
      [],
      computed(() => []),
    );

    expect(tenantInstitutionHasActivity.value).toEqual({ a: true, b: false });
  });
});
