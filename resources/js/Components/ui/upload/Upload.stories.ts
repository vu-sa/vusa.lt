import { UploadCloud } from '@lucide/vue';
import { useArgs } from 'storybook/preview-api';
import { computed, ref } from 'vue';

import preview from '#storybook/preview';
import { Dialog, DialogContent } from '@/Components/ui/dialog';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import { withPageProps } from '@/mocks/withPageProps';

import FocalPointPicker from './FocalPointPicker.vue';
import ImageCropper from './ImageCropper.vue';
import Upload from './Upload.vue';
import UploadDropzone from './UploadDropzone.vue';
import type { UploadVariants } from './variants';

/**
 * Use the dropzone to add files and the image tools when editors need to crop a photo or choose what stays in view.
 * Use FileSelector to choose an existing file.
 */
const meta = preview.meta({
  title: 'Admin UI/Form fields/Upload',
  component: Upload,
  subcomponents: {
    UploadDropzone,
    ImageCropper,
    FocalPointPicker,
  },
  globals: { surface: 'admin' },
  decorators: [
    withPageProps(defaultPageProps()),
    () => ({ template: '<div class="max-w-xl p-6"><story /></div>' }),
  ],
});

export default meta;

export const Empty = meta
  .type<{
    args: {
      size: NonNullable<UploadVariants['size']>;
      variant: NonNullable<UploadVariants['variant']>;
      disabled: boolean;
    };
  }>()
  .story({
    argTypes: {
      size: { control: 'inline-radio', options: ['sm', 'default', 'lg', 'card'] },
      variant: { control: 'inline-radio', options: ['default', 'active', 'error', 'success'] },
      disabled: { control: 'boolean' },
    },
    args: {
      size: 'default',
      variant: 'default',
      disabled: false,
    },
    parameters: { controls: { include: ['size', 'variant', 'disabled'] } },
    render: (args) => ({
      components: { Upload, UploadCloud, UploadDropzone },
      setup: () => ({ args }),
      template: `
      <Upload :key="String(args.disabled)" accept="image/*,.pdf" :disabled="args.disabled" class="space-y-3">
        <UploadDropzone :size="args.size" :variant="args.variant" :class="args.size === 'card' ? 'w-36' : 'w-full'">
          <UploadCloud class="mb-2 size-7" aria-hidden="true" />
          <p class="text-sm font-medium text-foreground">Vilk failus čia arba spustelėk</p>
          <p class="mt-1 text-xs text-muted-foreground">JPG, PNG, PDF · iki 10 MB</p>
        </UploadDropzone>
      </Upload>
    `,
    }),
  });

/** Click, drag or use arrow keys to choose which area stays centred when the photo is cropped. */
export const FocalPoint = meta
  .type<{
    args: { modelValue: string; titled: boolean; image: string };
  }>()
  .story({
    argTypes: {
      modelValue: { control: 'text' },
      titled: { control: 'boolean' },
      image: {
        control: 'select',
        options: [
          '/images/placeholders/foto1.jpg',
          '/images/placeholders/foto2.jpg',
          '/images/placeholders/foto3.jpg',
        ],
      },
    },
    args: {
      modelValue: '50% 30%',
      titled: false,
      image: '/images/placeholders/foto1.jpg',
    },
    parameters: { controls: { include: ['modelValue', 'titled', 'image'] } },
    render: (args) => {
      const [, updateArgs] = useArgs();

      return {
        components: { FocalPointPicker },
        setup() {
          function update(modelValue: string): void {
            args.modelValue = modelValue;
            updateArgs({ modelValue });
          }

          return { args, update };
        },
        template: `
        <div class="max-w-md">
          <FocalPointPicker
            :image-url="args.image"
            :model-value="args.modelValue"
            :titled="args.titled"
            @update:model-value="update"
          />
        </div>
      `,
      };
    },
  });

/** Opens `ImageCropper` inside its dialog with selectable aspect-ratio presets. */
export const CropDialog = meta
  .type<{
    args: { aspectPreset: 'free' | '1:1' | '16:9' | '4:3' | '3:2' };
  }>()
  .story({
    argTypes: {
      aspectPreset: { control: 'inline-radio', options: ['free', '1:1', '16:9', '4:3', '3:2'] },
    },
    args: { aspectPreset: '16:9' },
    parameters: { controls: { include: ['aspectPreset'] } },
    play: openOverlay,
    render: (args) => ({
      components: { Dialog, DialogContent, ImageCropper, OverlayTrigger },
      setup() {
        const ratios: Record<string, number> = {
          free: 0,
          '1:1': 1,
          '16:9': 16 / 9,
          '4:3': 4 / 3,
          '3:2': 3 / 2,
        };
        const aspectRatio = computed(() => ratios[args.aspectPreset] ?? 0);
        const src = ref('/images/placeholders/foto2.jpg');

        return { aspectRatio, src };
      },
      template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Apkirpti nuotrauką">
        <Dialog :open="open" @update:open="setOpen">
          <DialogContent class="max-h-[90vh] overflow-y-auto p-0 sm:max-w-2xl" close-at="corner">
            <ImageCropper
              v-model:src="src"
              :aspect-ratio="aspectRatio"
              @cancel="setOpen(false)"
              @crop="setOpen(false)"
            />
          </DialogContent>
        </Dialog>
      </OverlayTrigger>
    `,
    }),
  });
