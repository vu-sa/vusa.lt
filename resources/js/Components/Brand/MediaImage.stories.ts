import preview from '#storybook/preview';
import type { ImageData } from '@/Types/media';

import MediaFrame from './MediaFrame.vue';
import MediaImage from './MediaImage.vue';

const image: ImageData = {
  id: 1,
  url: '/images/placeholders/foto1.jpg',
  thumb: '/images/placeholders/foto1.jpg',
  srcset: '/images/placeholders/foto2.jpg 400w, /images/placeholders/foto1.jpg 1600w',
  width: 1600,
  height: 1000,
  focal_point: '50% 30%',
  alt: 'Studentai renginyje',
  author: null,
};

/**
 * A media library image: srcset from the shared conversions, focal point as object-position.
 * Inside `MediaFrame` it fills the frame's aspect ratio.
 */
const meta = preview.meta({
  title: 'Shared/Brand/MediaImage',
  component: MediaImage,
  subcomponents: { MediaFrame },
  parameters: { a11y: { test: 'error' } },
  args: {
    image,
    sizes: '(min-width: 768px) 50vw, 100vw',
  },
});

export default meta;

export const Default = meta.story();

export const InFrame = meta.story({
  render: args => ({
    components: { MediaFrame },
    setup: () => ({ args }),
    template: '<div class="max-w-md"><MediaFrame :image="args.image" :sizes="args.sizes" ratio="4/3" :grayscale="false" /></div>',
  }),
});

export const FocalPointAtTop = meta.story({
  args: {
    image: { ...image, focal_point: '50% 0%' },
  },
  render: args => ({
    components: { MediaFrame },
    setup: () => ({ args }),
    template: '<div class="max-w-md"><MediaFrame :image="args.image" :sizes="args.sizes" ratio="16/9" :grayscale="false" /></div>',
  }),
});
