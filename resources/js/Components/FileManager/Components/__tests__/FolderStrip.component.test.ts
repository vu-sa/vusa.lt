import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import FolderStrip from '../FolderStrip.vue';

const wrappers: ReturnType<typeof mount>[] = [];

afterEach(() => {
  wrappers.splice(0).forEach((wrapper) => wrapper.unmount());
});

function makeDirectories(count: number) {
  return Array.from({ length: count }, (_, i) => ({
    path: `public/files/folder-${i}`,
    name: `folder-${i}`,
  }));
}

function mountStrip(count: number) {
  const wrapper = mount(FolderStrip, {
    props: { directories: makeDirectories(count) },
    attachTo: document.body,
    global: { stubs: { ...commonStubs } },
  });
  wrappers.push(wrapper);
  return wrapper;
}

const folderNames = (wrapper: ReturnType<typeof mountStrip>) =>
  wrapper.findAll('li').map((item) => item.text());

const showAll = (wrapper: ReturnType<typeof mountStrip>) =>
  wrapper.findAll('button').find((button) => button.text().includes('files.ui.show_all_folders'));

describe('FolderStrip', () => {
  it('shows a few of a long folder list, so it cannot bury the files below it', async () => {
    const wrapper = mountStrip(49);
    expect(folderNames(wrapper)).toHaveLength(6);

    await showAll(wrapper)!.trigger('click');

    expect(folderNames(wrapper)).toHaveLength(49);
    expect(showAll(wrapper)).toBeUndefined();
  });

  it('shows a short list whole', () => {
    const wrapper = mountStrip(6);

    expect(folderNames(wrapper)).toHaveLength(6);
    expect(showAll(wrapper)).toBeUndefined();
  });

  it('starts short again in the next folder', async () => {
    const wrapper = mountStrip(49);
    await showAll(wrapper)!.trigger('click');

    await wrapper.setProps({ directories: makeDirectories(30) });

    expect(folderNames(wrapper)).toHaveLength(6);
  });

  it('opens a folder on a single click', async () => {
    const wrapper = mountStrip(5);

    await wrapper
      .findAll('li button')
      .find((button) => button.text().includes('folder-2'))!
      .trigger('click');

    expect(wrapper.emitted('open')?.[0]?.[0]).toMatchObject({ name: 'folder-2' });
  });

  it('renders nothing at all when the directory holds no folders', () => {
    expect(mountStrip(0).find('[data-slot="folder-strip"]').exists()).toBe(false);
  });
});
