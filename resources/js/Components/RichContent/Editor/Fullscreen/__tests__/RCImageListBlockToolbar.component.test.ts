import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import RCImageListBlockToolbar from '../RCImageListBlockToolbar.vue';

const stubs = {
  RCBlockToolbarShell: { template: '<div><slot /><slot name="dialogs" /></div>' },
  RCSectionToolbarOptions: { template: '<div data-test="section-options" />' },
  RCWidthPicker: {
    props: ['modelValue', 'allowedWidths'],
    template:
      '<button data-test="width-picker" @click="$emit(\'update:modelValue\', \'full\')">{{ modelValue }}</button>',
  },
  Select: {
    props: ['modelValue'],
    template:
      '<button data-test="select" @click="$emit(\'update:modelValue\', \'2\')">{{ modelValue }}</button>',
  },
  Switch: {
    props: ['modelValue'],
    template:
      '<button data-test="switch" @click="$emit(\'update:modelValue\', false)">{{ modelValue }}</button>',
  },
  ImageSelector: true,
};

describe('RCImageListBlockToolbar', () => {
  it('moves an image from the block options menu', async () => {
    const wrapper = mount(RCImageListBlockToolbar, {
      props: {
        content: {
          type: 'image-grid',
          json_content: [
            { colspan: 'col-span-2', image: '/first.webp', alt: 'First' },
            { colspan: 'col-span-2', image: '/second.webp', alt: 'Second' },
          ],
          options: null,
        },
        blockKey: 'image-grid-1',
        canMoveUp: true,
        canMoveDown: true,
        canDelete: true,
      },
      global: { stubs },
    });

    const moveDown = wrapper.findAll('button[title="common.move_down"]')[0]!;
    await moveDown.trigger('click');

    const updated = wrapper.emitted('update:content')?.at(-1)?.[0] as {
      json_content: { image: string }[];
    };
    expect(updated.json_content.map((image) => image.image)).toEqual([
      '/second.webp',
      '/first.webp',
    ]);
  });

  it('exposes gallery layout, section, and width settings in the block options menu', async () => {
    const wrapper = mount(RCImageListBlockToolbar, {
      props: {
        content: {
          type: 'photo-gallery',
          json_content: [],
          options: { columns: '4', gap: 'medium', showLightbox: true },
        },
        blockKey: 'gallery-1',
        canMoveUp: true,
        canMoveDown: true,
        canDelete: true,
      },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('rich-content.columns');
    expect(wrapper.text()).toContain('rich-content.gap_size');
    expect(wrapper.text()).toContain('rich-content.enable_lightbox');
    expect(wrapper.find('[data-test="section-options"]').exists()).toBe(true);

    await wrapper.find('[data-test="width-picker"]').trigger('click');

    const updated = wrapper.emitted('update:content')?.at(-1)?.[0];
    expect(updated?.options?.width).toBe('full');

    await wrapper.findAll('[data-test="select"]')[0]!.trigger('click');
    const columnsUpdate = wrapper.emitted('update:content')?.at(-1)?.[0];
    expect(columnsUpdate?.options?.columns).toBe('2');

    await wrapper.find('[data-test="switch"]').trigger('click');

    const galleryUpdate = wrapper.emitted('update:content')?.at(-1)?.[0];
    expect(galleryUpdate?.options?.showLightbox).toBe(false);
  });

  it.each([
    {
      type: 'image-grid',
      item: {
        colspan: 'col-span-full',
        image: '/old.webp',
        alt: 'Old',
        title: '',
        objectPosition: '20% 30%',
      },
      expected: {
        colspan: 'col-span-full',
        image: '/new.webp',
        alt: 'New',
        title: 'New title',
        objectPosition: '20% 30%',
      },
    },
    {
      type: 'photo-gallery',
      item: { src: '/old.webp', alt: 'Old', heightClass: 'h-80', decorations: [{ type: 'tape' }] },
      expected: {
        src: '/new.webp',
        alt: 'New',
        title: 'New title',
        heightClass: 'h-80',
        decorations: [{ type: 'tape' }],
      },
    },
  ])(
    'keeps the tile settings when an image in $type is replaced',
    async ({ type, item, expected }) => {
      const wrapper = mount(RCImageListBlockToolbar, {
        props: {
          content: { type, json_content: [item], options: null } as never,
          blockKey: 'images-1',
          canMoveUp: true,
          canMoveDown: true,
          canDelete: true,
        },
        global: { stubs },
      });

      await wrapper.get('button[title="rich-content.select_image"]').trigger('click');
      wrapper
        .findComponent({ name: 'ImageSelector' })
        .vm.$emit('submit', { src: '/new.webp', alt: 'New', title: 'New title' });

      const updated = wrapper.emitted('update:content')?.at(-1)?.[0] as { json_content: unknown[] };
      expect(updated.json_content).toEqual([expected]);
    },
  );

  it.each([
    {
      type: 'image-grid',
      expected: { colspan: 'col-span-2', image: '/new.webp', alt: 'New', title: '' },
    },
    {
      type: 'photo-gallery',
      expected: { src: '/new.webp', alt: 'New', title: '', heightClass: 'h-52', decorations: [] },
    },
  ])('adds an image to $type with the default tile settings', async ({ type, expected }) => {
    const wrapper = mount(RCImageListBlockToolbar, {
      props: {
        content: { type, json_content: [], options: null } as never,
        blockKey: 'images-1',
        canMoveUp: true,
        canMoveDown: true,
        canDelete: true,
      },
      global: { stubs },
    });

    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('rich-content.add_image'))!
      .trigger('click');
    wrapper
      .findComponent({ name: 'ImageSelector' })
      .vm.$emit('submit', { src: '/new.webp', alt: 'New', title: '' });

    const updated = wrapper.emitted('update:content')?.at(-1)?.[0] as { json_content: unknown[] };
    expect(updated.json_content).toEqual([expected]);
  });

  it('disables deleting an image when only one image is left', async () => {
    const wrapper = mount(RCImageListBlockToolbar, {
      props: {
        content: {
          type: 'image-grid',
          json_content: [{ colspan: 'col-span-2', image: '/only.webp', alt: 'Only' }],
          options: null,
        },
        blockKey: 'image-grid-1',
        canMoveUp: true,
        canMoveDown: true,
        canDelete: true,
      },
      global: { stubs },
    });

    const deleteBtn = wrapper.find('button[title="rich-content.delete_image"]');
    expect(deleteBtn.attributes('disabled')).toBeDefined();
    await deleteBtn.trigger('click');

    expect(wrapper.emitted('update:content')).toBeUndefined();
  });
});
