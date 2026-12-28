import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import RCBlockItemList from '../RCBlockItemList.vue';

interface TestItem {
  title: string;
  subtitle?: string;
}

function mountList(items: TestItem[], addButtonAttr?: string) {
  return mount(RCBlockItemList, {
    props: {
      items,
      heading: 'Items',
      addLabel: 'Add item',
      addButtonAttr,
      removeLabel: 'Remove item',
      actionTitle: 'Edit media',
      createItem: () => ({ title: 'New' }),
      getTitle: (item: unknown, index: number) => (item as TestItem).title || `Item ${index + 1}`,
      getSubtitle: (item: unknown) => (item as TestItem).subtitle,
    },
    slots: {
      thumbnail: '<span class="thumb" />',
      'action-icon': '<span class="action" />',
    },
  });
}

describe('RCBlockItemList', () => {
  it('hides the remove button when only one item remains', () => {
    const wrapper = mountList([{ title: 'Only' }]);

    expect(wrapper.find('button[title="Remove item"]').exists()).toBe(false);
    expect(wrapper.get('button[title="common.move_up"]').attributes('disabled')).toBeDefined();
    expect(wrapper.get('button[title="common.move_down"]').attributes('disabled')).toBeDefined();
  });

  it('disables move buttons at list boundaries and moves items within bounds', async () => {
    const wrapper = mountList([{ title: 'First' }, { title: 'Second' }]);

    const upButtons = wrapper.findAll('button[title="common.move_up"]');
    const downButtons = wrapper.findAll('button[title="common.move_down"]');

    expect(upButtons[0]!.attributes('disabled')).toBeDefined();
    expect(upButtons[1]!.attributes('disabled')).toBeUndefined();
    expect(downButtons[0]!.attributes('disabled')).toBeUndefined();
    expect(downButtons[1]!.attributes('disabled')).toBeDefined();

    await upButtons[1]!.trigger('click');

    expect(wrapper.emitted('update:items')?.at(-1)?.[0]).toEqual([
      { title: 'Second' },
      { title: 'First' },
    ]);
  });

  it('emits select from both the thumbnail and action button', async () => {
    const wrapper = mountList([{ title: 'First' }, { title: 'Second' }]);

    const triggers = wrapper.findAll('button[title="Edit media"]');
    expect(triggers).toHaveLength(4);

    await triggers[2]!.trigger('click');
    await triggers[3]!.trigger('click');

    expect(wrapper.emitted('select')).toEqual([[1], [1]]);
  });

  it('removes an item when more than one item exists', async () => {
    const wrapper = mountList([{ title: 'First' }, { title: 'Second' }]);

    await wrapper.findAll('button[title="Remove item"]')[0]!.trigger('click');

    expect(wrapper.emitted('update:items')?.at(-1)?.[0]).toEqual([{ title: 'Second' }]);
  });

  it('binds an optional add-button data attribute and hides the list when empty', async () => {
    const wrapper = mountList([], 'data-rc-toolbar-add-item');

    const addButton = wrapper.get('[data-rc-toolbar-add-item]');
    expect(wrapper.findAll('button[title="Edit media"]')).toHaveLength(0);

    await addButton.trigger('click');
    expect(wrapper.emitted('update:items')?.at(-1)?.[0]).toEqual([{ title: 'New' }]);
  });
});
