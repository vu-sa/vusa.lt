import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import FacetOptionList from '../FacetOptionList.vue';
import FacetPopover from '../FacetPopover.vue';

const options = (count: number) =>
  Array.from({ length: count }, (_, index) => ({
    value: String(index),
    label: `Padalinys ${index}`,
    count: index,
  }));

afterEach(() => {
  document.body.innerHTML = '';
});

describe('FacetOptionList', () => {
  it('offers search only for long lists and filters locally while keeping selected options', async () => {
    expect(
      mount(FacetOptionList, { props: { options: options(8), selected: [] } })
        .find('input')
        .exists(),
    ).toBe(false);

    const wrapper = mount(FacetOptionList, { props: { options: options(9), selected: ['0'] } });
    await wrapper.get('input').setValue('8');

    expect(
      wrapper.findAll('button[role="checkbox"]').map((button) => button.attributes('data-value')),
    ).toEqual(['0', '8']);
  });

  it('emits the toggled value and marks selections with counts beside them', async () => {
    const wrapper = mount(FacetOptionList, { props: { options: options(3), selected: ['1'] } });

    expect(
      wrapper.findAll('[data-slot="facet-option-count"]').map((count) => count.text()),
    ).toEqual(['0', '1', '2']);
    expect(wrapper.get('[data-value="1"]').attributes('aria-checked')).toBe('true');

    await wrapper.get('[data-value="2"]').trigger('click');
    expect(wrapper.emitted('toggle')?.[0]).toEqual(['2']);
  });

  // A tick that inherits the row's dark text flashes dark while the box fades in.
  it('gives the checkbox its tick colour before it is ticked', () => {
    const wrapper = mount(FacetOptionList, { props: { options: options(1), selected: [] } });

    expect(wrapper.get('button[role="checkbox"] [aria-hidden="true"]').classes()).toContain(
      'text-brand-foreground',
    );
  });

  it('renders single-choice rows in radio mode', () => {
    const wrapper = mount(FacetOptionList, {
      props: { options: options(2), selected: ['0'], mode: 'radio', label: 'Kadencija' },
    });

    expect(wrapper.get('[role="radiogroup"]').attributes('aria-label')).toBe('Kadencija');
    expect(wrapper.findAll('button[role="radio"]')).toHaveLength(2);
  });
});

describe('FacetPopover', () => {
  async function open(props: Record<string, unknown>) {
    const wrapper = mount(FacetPopover, {
      props: { label: 'Padaliniai', options: options(3), selected: ['1'], ...props },
      attachTo: document.body,
    });
    await wrapper.get('[data-slot="facet-popover-trigger"]').trigger('click');
    await flushPromises();
    return wrapper;
  }

  it('shows Išvalyti only when the caller can clear', async () => {
    const plain = await open({});
    expect(
      document.querySelector('[data-slot="facet-popover-content"]')?.textContent,
    ).not.toContain('common.clear');
    plain.unmount();

    const clearable = await open({ clearable: true });
    const clear = [
      ...document.querySelectorAll<HTMLButtonElement>('[data-slot="facet-popover-content"] button'),
    ].find((button) => button.textContent?.includes('common.clear'));
    clear?.click();
    expect(clearable.emitted('clear')).toHaveLength(1);
    clearable.unmount();
  });

  it('offers Žymėti visus while something is unticked and hands back every value at once', async () => {
    const wrapper = await open({ selectAll: true });
    document.querySelector<HTMLButtonElement>('[data-slot="facet-popover-select-all"]')?.click();
    expect(wrapper.emitted('selectAll')?.[0]).toEqual([['0', '1', '2']]);

    await wrapper.setProps({ selected: ['0', '1', '2'] });
    expect(document.querySelector('[data-slot="facet-popover-select-all"]')).toBeNull();
    wrapper.unmount();
  });

  it('collects a draft and hands it over once, on closing', async () => {
    const wrapper = await open({ draft: true, selected: ['0', '1', '2'] });
    const content = () => document.querySelector('[data-slot="facet-popover-content"]')!;
    content().querySelector<HTMLButtonElement>('[data-slot="facet-popover-clear"]')?.click();
    await flushPromises();
    expect(content().textContent).toContain('search.facet_none_is_all');
    content().querySelector<HTMLButtonElement>('[data-value="1"]')?.click();
    await flushPromises();
    expect(wrapper.emitted('apply')).toBeUndefined();

    await wrapper.get('[data-slot="facet-popover-trigger"]').trigger('click');
    expect(wrapper.emitted('apply')).toEqual([[['1']]]);
    expect(wrapper.emitted('toggle')).toBeUndefined();
    wrapper.unmount();
  });

  it('picks only one row and closes, and says nothing when a draft did not change', async () => {
    const wrapper = await open({ draft: true, selected: ['0', '1', '2'] });
    document.querySelector<HTMLButtonElement>('[data-only="2"]')?.click();
    await flushPromises();
    expect(wrapper.emitted('apply')).toEqual([[['2']]]);

    await wrapper.setProps({ selected: ['2'] });
    await wrapper.get('[data-slot="facet-popover-trigger"]').trigger('click');
    await wrapper.get('[data-slot="facet-popover-trigger"]').trigger('click');
    expect(wrapper.emitted('apply')).toHaveLength(1);
    wrapper.unmount();
  });

  it('closes after a radio pick', async () => {
    const wrapper = await open({ mode: 'radio' });
    document
      .querySelector<HTMLButtonElement>('[data-slot="facet-popover-content"] [data-value="2"]')
      ?.click();
    await flushPromises();

    expect(wrapper.emitted('toggle')?.[0]).toEqual(['2']);
    expect(document.querySelector('[data-slot="facet-popover-content"]')).toBeNull();
    wrapper.unmount();
  });
});
