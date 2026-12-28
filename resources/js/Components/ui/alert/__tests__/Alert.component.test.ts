import { CircleX, Clock, TriangleAlert } from '@lucide/vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import RecordAlert from '@/Components/Patterns/RecordAlert.vue';

import { Alert } from '..';

describe('message icons', () => {
  it('takes the icon of its tone', () => {
    expect(
      mount(Alert, { props: { variant: 'destructive' } })
        .findComponent(CircleX)
        .exists(),
    ).toBe(true);
    expect(mount(RecordAlert).findComponent(TriangleAlert).exists()).toBe(true);
  });

  it('has none when neutral or switched off', () => {
    expect(mount(Alert).find('svg').exists()).toBe(false);
    expect(
      mount(Alert, { props: { variant: 'attention', icon: false } })
        .find('svg')
        .exists(),
    ).toBe(false);
    expect(
      mount(RecordAlert, { props: { icon: false } })
        .find('svg')
        .exists(),
    ).toBe(false);
  });

  it('lets a caller name its own', () => {
    const wrapper = mount(RecordAlert, { props: { icon: Clock } });

    expect(wrapper.findComponent(Clock).exists()).toBe(true);
    expect(wrapper.findAll('svg')).toHaveLength(1);
  });
});
