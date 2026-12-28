import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import CreateFolderDialog from '../CreateFolderDialog.vue';

const mountInline = () =>
  mount(CreateFolderDialog, {
    props: {
      open: true,
      inline: true,
      path: 'public/files/vusa',
      folderLabel: 'vusa',
      'onUpdate:open': () => {},
    },
  });

describe('CreateFolderDialog', () => {
  beforeEach(() => vi.mocked(router.post).mockClear());

  it('creates the trimmed folder in the open path and reports it', async () => {
    vi.mocked(router.post).mockImplementation((_url, _data, options) => {
      (options as { onSuccess?: () => void; onFinish?: () => void })?.onSuccess?.();
      (options as { onFinish?: () => void })?.onFinish?.();
    });
    const wrapper = mountInline();

    await wrapper.get('input').setValue('  Ataskaitos ');
    await wrapper.get('form').trigger('submit');

    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('files.createDirectory'),
      { path: 'public/files/vusa', name: 'Ataskaitos' },
      expect.any(Object),
    );
    expect(wrapper.emitted('created')).toHaveLength(1);
    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false]);
  });

  it('does not submit a blank name', async () => {
    const wrapper = mountInline();

    await wrapper.get('input').setValue('   ');
    await wrapper.get('form').trigger('submit');

    expect(router.post).not.toHaveBeenCalled();
  });

  it('sends one request when submitted twice before the parent re-renders', async () => {
    vi.mocked(router.post).mockImplementation(() => {});
    // Controlled `busy` that the parent has not re-rendered yet.
    const wrapper = mount(CreateFolderDialog, {
      props: {
        open: true,
        inline: true,
        path: 'public/files/vusa',
        folderLabel: 'vusa',
        busy: false,
        'onUpdate:open': () => {},
        'onUpdate:busy': () => {},
      },
    });

    await wrapper.get('input').setValue('Ataskaitos');
    const form = wrapper.get('form').element as HTMLFormElement;
    form.dispatchEvent(new Event('submit'));
    form.dispatchEvent(new Event('submit'));

    expect(router.post).toHaveBeenCalledTimes(1);
  });
});
