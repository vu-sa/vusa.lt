import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import PersonPhotoChooser from '@/Components/AdminForms/PersonPhotoChooser.vue';
import { deletedPersonPhoto } from '@/Composables/usePersonPhotos';
import { personPhotos } from '@/mocks/personPhotoFixtures';
import type { ImageData } from '@/Types/media';

const { apiRequest } = vi.hoisted(() => ({ apiRequest: vi.fn() }));
vi.mock('@/Composables/apiRequest', () => ({ apiRequest }));
vi.stubGlobal('route', (name: string) => name);

const upload = { id: 50, url: '/new.jpg', thumb: '/new.jpg', focal_point: null } as ImageData;
const ConfirmDialog = {
  name: 'ConfirmDialog',
  props: ['open', 'description'],
  emits: ['confirm', 'update:open'],
  template: '<div />',
};

const mountChooser = async (props: Record<string, unknown> = {}) => {
  const wrapper = mount(PersonPhotoChooser, {
    props: { userId: '01person', image: null, clearLabel: 'Be nuotraukos', ...props },
    global: { stubs: { ConfirmDialog } },
  });
  await flushPromises();

  return wrapper;
};

const pickFile = async (wrapper: Awaited<ReturnType<typeof mountChooser>>, type = 'image/png') => {
  const input = wrapper.get('[data-testid="person-photo-file"]');
  Object.defineProperty(input.element, 'files', {
    configurable: true,
    value: [new File(['x'], 'a.png', { type })],
  });
  await input.trigger('change');
  await flushPromises();
};

const requests = () => apiRequest.mock.calls.map(([url]) => url as string);

enableAutoUnmount(afterEach);

describe('PersonPhotoChooser', () => {
  beforeEach(() => {
    apiRequest.mockReset().mockImplementation((url: string) =>
      Promise.resolve({
        ok: true,
        data:
          url === 'api.v1.admin.users.photos.index'
            ? personPhotos
            : url === 'api.v1.admin.users.photos.store'
              ? { ...personPhotos[2], id: 50 }
              : upload,
      }),
    );
  });

  it('hands back plain image data for the chosen photo', async () => {
    const wrapper = await mountChooser();
    expect(wrapper.get('[data-testid="person-photo-select"]').attributes('disabled')).toBeDefined();

    await wrapper.findAll('[aria-pressed]')[1]!.trigger('click');
    await wrapper.get('[data-testid="person-photo-select"]').trigger('click');

    const image = wrapper.emitted('select')?.[0]?.[0] as ImageData;
    expect(image.id).toBe(personPhotos[1]!.id);
    expect(image).not.toHaveProperty('uses');
    expect(image).not.toHaveProperty('uploaded_by');
  });

  it('selects an upload at once and leaves it for the form to save', async () => {
    const wrapper = await mountChooser();
    await pickFile(wrapper);
    await wrapper.get('[data-testid="person-photo-select"]').trigger('click');

    expect(wrapper.emitted('select')![0]).toEqual([upload]);
    expect(requests()).not.toContain('api.v1.admin.users.photos.store');
  });

  it('keeps the upload in the library where there is no form to save it', async () => {
    const wrapper = await mountChooser({ storeUploads: true });
    await pickFile(wrapper);

    expect(requests()).toContain('api.v1.admin.users.photos.store');
    expect(wrapper.findAll('[aria-pressed="true"]')).toHaveLength(1);
  });

  it('drops an upload when the window closes before it finishes', async () => {
    const wrapper = await mountChooser({ storeUploads: true });
    let finish!: (result: unknown) => void;
    apiRequest.mockReturnValueOnce(new Promise((resolve) => (finish = resolve)));
    await pickFile(wrapper);
    wrapper.unmount();
    finish({ ok: true, data: upload });
    await flushPromises();

    expect(requests()).not.toContain('api.v1.admin.users.photos.store');
  });

  it('refuses a file that is not a photo', async () => {
    const wrapper = await mountChooser();
    await pickFile(wrapper, 'application/pdf');

    expect(requests()).toEqual(['api.v1.admin.users.photos.index']);
  });

  it('offers no photo only where one is set', async () => {
    const empty = await mountChooser();
    expect(empty.text()).not.toContain('Be nuotraukos');

    const filled = await mountChooser({ image: personPhotos[0] });
    const clear = filled.findAll('button').find((button) => button.text() === 'Be nuotraukos');
    await clear!.trigger('click');
    expect(filled.emitted('select')).toEqual([[null]]);
  });

  it('names what a deletion affects and tells the other fields', async () => {
    apiRequest.mockResolvedValue({ ok: true, data: [{ ...personPhotos[0], quotes: 2 }] });
    const wrapper = await mountChooser({ image: personPhotos[0] });
    const dialog = wrapper.findComponent(ConfirmDialog);
    expect(dialog.props('description')).toContain('person_photos.delete_quotes');

    dialog.vm.$emit('confirm');
    await flushPromises();
    expect(deletedPersonPhoto.value).toBe(personPhotos[0]!.id);
    expect(requests()).toContain('api.v1.admin.users.photos.destroy');
  });
});
