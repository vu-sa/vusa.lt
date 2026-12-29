import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import CadenceList from '../CadenceList.vue';

describe('CadenceList', () => {
  it('shows the shared cadence label and dates', () => {
    const wrapper = mount(CadenceList, {
      props: {
        cadences: [
          { id: 'cadence-1', start_date: '2025-07-01', end_date: '2026-06-30', label: '2025–2026' },
        ],
        emptyMessage: 'empty',
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.text()).toContain('2025–2026');
    expect(wrapper.text()).toContain('2025-07-01 — 2026-06-30');
  });
});
