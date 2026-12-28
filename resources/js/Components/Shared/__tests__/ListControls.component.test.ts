import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import ActiveFilterChips from '../ActiveFilterChips.vue';
import FilterToggle from '../FilterToggle.vue';
import LoadMoreButton from '../LoadMoreButton.vue';

describe('FilterToggle', () => {
  it('says whether the filters are open and how many are set', async () => {
    const wrapper = mount(FilterToggle, { props: { open: true, active: true, count: 2 } });

    expect(wrapper.attributes('aria-expanded')).toBe('true');
    expect(wrapper.text()).toContain('2');

    await wrapper.trigger('click');
    expect(wrapper.emitted('toggle')).toHaveLength(1);
  });

  it('shows no count when nothing is set', () => {
    const wrapper = mount(FilterToggle, { props: { open: false, active: false, count: 0 } });

    expect(wrapper.text()).toBe('Filtrai');
  });
});

describe('ActiveFilterChips', () => {
  const chips = [
    { id: 'a', label: 'Senatas' },
    { id: 'b', label: '2026' },
  ];

  it('removes one chip by its id and clears them all', async () => {
    const wrapper = mount(ActiveFilterChips, { props: { chips } });
    const buttons = wrapper.findAll('button');

    await buttons[1]!.trigger('click');
    await wrapper.get('[data-slot="active-filter-chips-clear"]').trigger('click');

    expect(wrapper.emitted('remove')).toEqual([['b']]);
    expect(wrapper.emitted('clear')).toHaveLength(1);
  });

  it('offers nothing to clear without chips', () => {
    expect(
      mount(ActiveFilterChips, { props: { chips: [], label: 'Aktyvūs filtrai' } }).text(),
    ).toBe('');
  });
});

describe('LoadMoreButton', () => {
  it('is gone when everything is loaded and locked while loading', async () => {
    const wrapper = mount(LoadMoreButton, { props: { hasMore: true, loading: true } });
    expect(wrapper.get('button').attributes('disabled')).toBeDefined();

    await wrapper.setProps({ hasMore: false });
    expect(wrapper.find('button').exists()).toBe(false);
  });
});
