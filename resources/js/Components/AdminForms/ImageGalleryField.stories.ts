import { expect, userEvent, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import ImageGalleryField from './ImageGalleryField.vue';

const photos = [
  { id: 1, url: '/images/placeholders/foto1.jpg', name: 'Pirma nuotrauka' },
  { id: 2, url: '/images/placeholders/foto2.jpg', name: 'Antra nuotrauka' },
  { id: 3, url: '/images/placeholders/foto3.jpg', name: 'Trečia nuotrauka' },
];

/**
 * Editors add, crop and remove gallery photos of an event or a resource. Readers see the photos only.
 */
const meta = preview.meta({
  title: 'Admin UI/Form fields/Image gallery',
  component: ImageGalleryField,
  globals: { surface: 'admin' },
  args: { id: 'photos', label: 'Galerijos nuotraukos', max: 10, existing: photos, files: [] },
});

export default meta;

export const Editable = meta.story({
  render: (args) => ({
    components: { ImageGalleryField },
    setup() {
      const existing = ref([...args.existing]);
      const remove = (photo: { id: string | number }) => {
        existing.value = existing.value.filter(({ id }) => id !== photo.id);
      };

      return { args, existing, files: ref<File[]>([]), remove };
    },
    template:
      '<div class="max-w-2xl"><ImageGalleryField v-bind="args" v-model:files="files" :existing="existing" @remove:existing="remove" /></div>',
  }),
});

export const Empty = Editable.extend({ args: { existing: [] } });

export const AddAndRemove = Editable.extend({
  tags: ['variant'],
  args: { compress: false },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click((await canvas.findAllByRole('button', { name: 'Ištrinti' }))[0]!);
    await expect(canvas.queryByRole('img', { name: 'Pirma nuotrauka' })).not.toBeInTheDocument();

    const photo = await (await fetch('/images/placeholders/foto4.jpg')).blob();
    await userEvent.upload(
      canvasElement.querySelector<HTMLInputElement>('input[type="file"]')!,
      new File([photo], 'nauja.jpg', { type: 'image/jpeg' }),
    );
    await expect(await canvas.findByRole('img', { name: 'nauja.jpg' })).toBeVisible();
    await expect(canvas.getByText('Neišsaugota')).toBeVisible();
    await expect(canvas.queryByRole('img', { name: 'Pirma nuotrauka' })).not.toBeInTheDocument();
  },
});

export const ReadOnly = meta.story({ args: { readOnly: true } });
