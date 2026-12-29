import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import CadenceRowForm from '../CadenceRowForm.vue';

describe('CadenceRowForm', () => {
  it('submits only the dates for the shared cadence', async () => {
    const dates = { start_date: '2025-07-01', end_date: '2026-06-30' };
    const wrapper = mount(CadenceRowForm, {
      props: { modelValue: dates },
      global: { stubs: commonStubs },
    });

    await wrapper.findAll('button').at(-1)!.trigger('click');

    expect(wrapper.emitted('save')).toEqual([[dates]]);
  });

  it('keeps an inverted period from submitting', () => {
    const wrapper = mount(CadenceRowForm, {
      props: { modelValue: { start_date: '2026-07-01', end_date: '2026-06-30' } },
      global: { stubs: commonStubs },
    });

    expect(wrapper.findAll('button').at(-1)?.attributes('disabled')).toBeDefined();
  });
});
