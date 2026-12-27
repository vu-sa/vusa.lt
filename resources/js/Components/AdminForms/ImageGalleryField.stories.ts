import { expect, userEvent, within } from 'storybook/test';
import { ref } from 'vue';

import { inDocsFrame } from '@/mocks/overlayStory';
import preview from '#storybook/preview';

import ImageGalleryField from './ImageGalleryField.vue';

const image = { id: 1, url: '/images/placeholders/projector.webp', name: 'Projektorius' };

/**
 * Editors add, crop and remove gallery photos of an event or a resource. Readers see the photos only.
 */
const meta = preview.meta({
  title: 'Admin UI/Form fields/Image gallery',
  component: ImageGalleryField,
  globals: { surface: 'admin' },
  args: { id: 'photos', label: 'Galerijos nuotraukos', max: 10, existing: [image], files: [] },
});

export default meta;

export const Editable = meta.story({
  render: args => ({
    components: { ImageGalleryField },
    setup() {
      const existing = ref([...args.existing]);
      return { args, existing, files: ref<File[]>([]) };
    },
    template: '<ImageGalleryField v-bind="args" v-model:files="files" :existing="existing" @remove:existing="existing = []" />',
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: /pašalinti|ištrinti/i }));
    await expect(canvas.queryByRole('img', { name: image.name })).not.toBeInTheDocument();
  },
});

export const ReadOnly = meta.story({ args: { readOnly: true } });
