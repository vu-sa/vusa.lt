import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import PersonPhotoField from '@/Components/AdminForms/PersonPhotoField.vue';
import { refreshPersonPhotos } from '@/Composables/usePersonPhotos';
import type { ImageData } from '@/Types/media';

const { apiRequest } = vi.hoisted(() => ({ apiRequest: vi.fn() }));
vi.mock('@/Composables/apiRequest', () => ({ apiRequest }));
vi.stubGlobal('route', (name: string) => name);

const photo = { id: 7, url: '/a.jpg', thumb: '/a.jpg', focal_point: null } as ImageData;

const mounted = vi.fn();
const ImageUpload = {
  name: 'ImageUpload',
  props: ['image'],
  emits: ['update:image'],
  mounted,
  template: '<div><slot name="actions" /></div>',
};

const mountField = () =>
  mount(PersonPhotoField, {
    props: { userId: '01person', image: photo },
    global: { stubs: { ImageUpload } },
  });

enableAutoUnmount(afterEach);

describe('PersonPhotoField', () => {
  beforeEach(() => {
    mounted.mockClear();
    apiRequest.mockReset().mockResolvedValue({ ok: true, data: [] });
  });

  it('stops showing a photo that was cleared from outside', async () => {
    const wrapper = mountField();
    await wrapper.setProps({ image: null });
    await nextTick();

    expect(mounted).toHaveBeenCalledTimes(2);
  });

  it('keeps the upload in place when the person removes the photo there', async () => {
    const wrapper = mountField();
    wrapper.findComponent(ImageUpload).vm.$emit('update:image', null);
    await wrapper.setProps({ image: null });
    await nextTick();

    expect(mounted).toHaveBeenCalledTimes(1);
  });

  it('reloads its choices when the library changes elsewhere', async () => {
    mountField();
    await flushPromises();
    refreshPersonPhotos();
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledTimes(2);
  });
});
