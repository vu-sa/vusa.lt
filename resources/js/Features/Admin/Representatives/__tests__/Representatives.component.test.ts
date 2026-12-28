import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import RepresentativeShareBar from '../RepresentativeShareBar.vue';

describe('RepresentativeShareBar', () => {
  it('draws only non-empty segments and labels each count without interactive controls', () => {
    const wrapper = mount(RepresentativeShareBar, {
      props: {
        segments: [
          { key: 'week', label: 'Week', value: 3, tone: 'success' },
          { key: 'never', label: 'Never', value: 0, tone: 'danger' },
        ],
      },
    });

    expect(
      wrapper.findAll('[data-segment]').map((segment) => segment.attributes('data-segment')),
    ).toEqual(['week']);
    expect(wrapper.get('[data-legend="week"]').text()).toContain('3');
    expect(wrapper.find('button').exists()).toBe(false);
  });
});
