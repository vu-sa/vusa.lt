import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import DocumentFileActions from '../DocumentFileActions.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const file = {
  id: 1,
  public_url: 'https://vusa.lt/d/test',
  sharepoint_web_url: 'https://vusa.sharepoint.com/test',
  removed_from_sharepoint_at: null as string | null,
  can: { update: true },
};

describe('DocumentFileActions', () => {
  const actionsOf = (overrides: object) => {
    const wrapper = mount(DocumentFileActions, {
      props: { file: { ...file, ...overrides } } as never,
    });
    const actions = wrapper.findComponent({ name: 'CollectionRowActions' }).props('actions');
    return { wrapper, find: (key: string) => actions.find((action) => action.key === key) };
  };

  it('leads managers to SharePoint and gives the title its own pencil', async () => {
    const { wrapper, find } = actionsOf({ can: { update: true, edit_title: true } });
    expect(find('sharepoint')).toMatchObject({
      role: 'open',
      primary: true,
      external: true,
      href: file.sharepoint_web_url,
    });
    expect(find('public')).toMatchObject({ role: undefined, primary: false });
    await wrapper.get('button[data-action="title"]').trigger('click');
    expect(wrapper.emitted('title')).toHaveLength(1);
    wrapper.unmount();
  });

  it('offers no pencil when the title cannot be changed', () => {
    const { wrapper, find } = actionsOf({ can: { update: true, edit_title: false } });
    expect(find('title')).toBeUndefined();
    expect(wrapper.find('[data-action="sharepoint"]').exists()).toBe(true);
    wrapper.unmount();
  });

  it('leads readers to the public link, or to SharePoint without one', () => {
    const reader = { can: { update: false } };
    const published = actionsOf(reader);
    expect(published.find('public')).toMatchObject({ role: 'open', primary: true });
    expect(published.find('sharepoint')).toMatchObject({ role: undefined, primary: false });
    published.wrapper.unmount();

    const unpublished = actionsOf({ ...reader, public_url: null });
    expect(unpublished.find('sharepoint')).toMatchObject({ role: 'open', primary: true });
    unpublished.wrapper.unmount();
  });

  it('labels cleanup deletion and emits the file', async () => {
    const removed = { ...file, removed_from_sharepoint_at: '2026-10-28' };
    const wrapper = mount(DocumentFileActions, { props: { file: removed } as never });
    const button = wrapper.get('button[data-action="delete"]');
    expect(button.text()).toBe('common.delete');
    expect(wrapper.find('a[href="https://vusa.sharepoint.com/test"]').exists()).toBe(false);
    await button.trigger('click');
    expect(wrapper.emitted('delete')?.[0]).toEqual([removed]);
  });
});
