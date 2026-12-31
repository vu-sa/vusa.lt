import { enableAutoUnmount, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import PersonPhotoField from '@/Components/AdminForms/PersonPhotoField.vue';
import { deletedPersonPhoto } from '@/Composables/usePersonPhotos';
import type { ImageData } from '@/Types/media';

vi.mock('@/Composables/apiRequest', () => ({ apiRequest: vi.fn() }));

const photo = { id: 7, url: '/a.jpg', thumb: '/a.jpg', focal_point: null } as ImageData;
const PersonPhotoPicker = {
  name: 'PersonPhotoPicker',
  props: ['open'],
  emits: ['select', 'update:open'],
  template: '<div />',
};

const mountField = () =>
  mount(PersonPhotoField, {
    props: { userId: '01person', image: photo },
    global: { stubs: { PersonPhotoPicker } },
  });

enableAutoUnmount(afterEach);

describe('PersonPhotoField', () => {
  it('takes the chosen photo and closes the window', async () => {
    const wrapper = mountField();
    const picker = wrapper.findComponent(PersonPhotoPicker);
    await wrapper.get('button').trigger('click');
    expect(picker.props('open')).toBe(true);

    picker.vm.$emit('select', { ...photo, id: 8 });
    await nextTick();

    expect(wrapper.emitted('update:image')).toEqual([[{ ...photo, id: 8 }]]);
    expect(picker.props('open')).toBe(false);
  });

  it('lets go of a photo deleted elsewhere on the page, and only of that one', async () => {
    const wrapper = mountField();
    deletedPersonPhoto.value = 9;
    await nextTick();
    expect(wrapper.emitted('update:image')).toBeUndefined();

    deletedPersonPhoto.value = 7;
    await nextTick();
    expect(wrapper.emitted('update:image')).toEqual([[null]]);
  });
});
