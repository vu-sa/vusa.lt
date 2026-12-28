import { mount } from '@vue/test-utils';
import { describe, it, expect } from 'vite-plus/test';

import DataTableFilter from '@/Components/ui/data-table/DataTableFilter.vue';
import { commonStubs } from '@/tests/stubs';

const passThrough = { template: '<div><slot /></div>' };

function mountFilter(value: number[] = []) {
  return mount(DataTableFilter, {
    props: {
      value,
      options: [
        { label: 'Vilniaus universitetas', value: 1 },
        { label: 'Filosofijos fakultetas', value: 2 },
      ],
    },
    global: {
      stubs: {
        ...commonStubs,
        DropdownMenu: passThrough,
        DropdownMenuTrigger: passThrough,
        DropdownMenuContent: passThrough,
      },
    },
  });
}

const buttonNamed = (wrapper: ReturnType<typeof mountFilter>, name: string) =>
  wrapper.findAll('button').find((button) => button.text() === name)!;

describe('DataTableFilter', () => {
  it('sends ticked values only once they are applied', async () => {
    const wrapper = mountFilter([1]);

    await wrapper.get('[id="filter-2"]').trigger('click');
    expect(wrapper.emitted('update:value')).toBeUndefined();

    await buttonNamed(wrapper, 'tables.apply').trigger('click');
    expect(wrapper.emitted('update:value')).toEqual([[[1, 2]]]);
  });

  it('clears the applied values at once', async () => {
    const wrapper = mountFilter([1]);

    await buttonNamed(wrapper, 'common.clear').trigger('click');
    expect(wrapper.emitted('update:value')).toEqual([[[]]]);
  });

  it('has nothing to apply or clear without a selection', () => {
    const wrapper = mountFilter();

    expect(buttonNamed(wrapper, 'tables.apply').attributes('disabled')).toBeDefined();
    expect(buttonNamed(wrapper, 'common.clear').attributes('disabled')).toBeDefined();
  });
});
