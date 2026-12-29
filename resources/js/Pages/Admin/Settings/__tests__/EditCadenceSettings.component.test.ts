import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import EditCadenceSettings from '@/Pages/Admin/Settings/EditCadenceSettings.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const cadence = {
  id: 'cad-1',
  label: '2025–2026',
  start_date: '2025-07-01',
  end_date: '2026-06-30',
};

describe('EditCadenceSettings', () => {
  it('continues the last shared cadence when adding the next one', async () => {
    const wrapper = mount(EditCadenceSettings, {
      props: { canEdit: true, cadences: [cadence] },
      global: { stubs: { CadenceList: true } },
    });

    await wrapper.get('button').trigger('click');

    expect(wrapper.findComponent({ name: 'CadenceList' }).props('prefill')).toEqual({
      start_date: '2026-07-01',
      end_date: '2027-06-30',
    });
  });
});
