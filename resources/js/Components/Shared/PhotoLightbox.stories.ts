import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import PhotoLightbox from './PhotoLightbox.vue';

const sampleImages = [
  {
    src: '/images/placeholders/foto1.jpg',
    title: 'Pirmakursių stovyklos atidarymas',
    alt: 'Pirmakursių stovykla',
  },
  {
    src: '/images/placeholders/foto2.jpg',
    title: 'VU SA konferencijos posėdis',
    alt: 'VU SA konferencija',
  },
  {
    src: '/images/placeholders/foto3.jpg',
    title: 'Studentų atstovų dirbtuvės',
    alt: 'Atstovų dirbtuvės',
  },
];

/**
 * Full-screen image gallery lightbox with keyboard navigation and focus restoration back to the triggering thumbnail.
 * Do not mount inside a modal dialog, which blocks pointer events on the body teleport target.
 */
const meta = preview.meta({
  title: 'Shared/Controls/Photo lightbox',
  component: PhotoLightbox,
  args: {
    images: sampleImages,
  },
  parameters: { controls: { disable: true } },
  render: (args) => ({
    components: { PhotoLightbox },
    setup() {
      const lightbox = ref<InstanceType<typeof PhotoLightbox> | null>(null);
      const openAt = (index: number, event: MouseEvent) => lightbox.value?.open(index, event);

      return { args, lightbox, openAt };
    },
    template: `
      <div class="bg-background p-6">
        <div class="grid max-w-xl grid-cols-3 gap-3">
          <button
            v-for="(image, index) in args.images"
            :key="image.src"
            type="button"
            class="group aspect-4/3 overflow-hidden border border-border focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
            :aria-label="\`Atverti nuotrauką: \${image.title}\`"
            @click="openAt(index, $event)"
          >
            <img :src="image.src" :alt="image.alt" class="size-full object-cover transition-transform group-hover:scale-105">
          </button>
        </div>
        <PhotoLightbox ref="lightbox" :images="args.images" />
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const canvas = within(canvasElement);
    const firstTrigger = canvas.getByRole('button', {
      name: 'Atverti nuotrauką: Pirmakursių stovyklos atidarymas',
    });
    await userEvent.click(firstTrigger);
    const closeButton = await screen.findByRole('button', { name: 'Uždaryti' });
    await waitFor(() => expect(closeButton).toBeVisible());
    await userEvent.click(closeButton);
    await waitFor(() => expect(firstTrigger).toHaveFocus());
  },
});
