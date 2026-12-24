import { UploadCloud } from '@lucide/vue';
import { useArgs } from 'storybook/preview-api';
import { computed, onMounted, ref, watch } from 'vue';

import preview from '#storybook/preview';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import { withPageProps } from '@/mocks/withPageProps';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent } from '@/Components/ui/dialog';

import FocalPointPicker from './FocalPointPicker.vue';
import ImageCropper from './ImageCropper.vue';
import MediaUpload from './MediaUpload.vue';
import Upload from './Upload.vue';
import UploadDropzone from './UploadDropzone.vue';
import UploadPreview from './UploadPreview.vue';
import UploadProgress from './UploadProgress.vue';
import UploadTrigger from './UploadTrigger.vue';
import type { UploadFile, UploadVariants } from './variants';

/**
 * File upload primitives: dropzone, preview cards/rows with progress and errors, deferred
 * media upload, focal point picker, and image cropper dialog.
 */
const meta = preview.meta({
  title: 'Admin/Forms/Building blocks/Upload',
  component: Upload,
  subcomponents: {
    UploadDropzone,
    UploadTrigger,
    UploadPreview,
    UploadProgress,
    MediaUpload,
    ImageCropper,
    FocalPointPicker,
  },
  globals: { surface: 'admin' },
  decorators: [withPageProps(defaultPageProps()), () => ({ template: '<div class="max-w-xl p-6"><story /></div>' })],
});

export default meta;

export const Empty = meta.type<{
  args: {
    size: NonNullable<UploadVariants['size']>;
    variant: NonNullable<UploadVariants['variant']>;
    disabled: boolean;
  };
}>().story({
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
  render: args => ({
    components: { Button, Upload, UploadCloud, UploadDropzone, UploadTrigger },
    setup: () => ({ args }),
    template: `
      <Upload :key="String(args.disabled)" accept="image/*,.pdf" :disabled="args.disabled" class="space-y-3">
        <UploadDropzone :size="args.size" :variant="args.variant" :class="args.size === 'card' ? 'w-36' : 'w-full'">
          <UploadCloud class="mb-2 size-7" aria-hidden="true" />
          <p class="text-sm font-medium text-foreground">Vilk failus čia arba spustelėk</p>
          <p class="mt-1 text-xs text-muted-foreground">JPG, PNG, PDF · iki 10 MB</p>
        </UploadDropzone>
        <UploadTrigger as-child>
          <Button type="button" variant="outline" size="sm">Pasirinkti failus</Button>
        </UploadTrigger>
      </Upload>
    `,
  }),
});

/** Uploaded file, active upload progress, and a failed item side by side. */
export const ProgressAndPartialFailure = meta.type<{
  args: {
    listType: 'image-card' | 'text';
    showProgress: boolean;
    showRemove: boolean;
    progress: number;
  };
}>().story({
  argTypes: {
    listType: { control: 'inline-radio', options: ['image-card', 'text'] },
    showProgress: { control: 'boolean' },
    showRemove: { control: 'boolean' },
    progress: { control: { type: 'range', min: 0, max: 100, step: 5 } },
  },
  args: {
    listType: 'image-card',
    showProgress: true,
    showRemove: true,
    progress: 65,
  },
  parameters: {
    controls: { include: ['listType', 'showProgress', 'showRemove', 'progress'] },
  },
  render: args => ({
    components: { Upload, UploadPreview, UploadProgress },
    setup() {
      const uploadRef = ref<InstanceType<typeof Upload> | null>(null);

      const sampleFiles = (): UploadFile[] => [
        {
          id: 'file-1',
          name: 'pirmakursiu-stovykla.jpg',
          size: 1_840_000,
          type: 'image/jpeg',
          url: '/images/placeholders/foto1.jpg',
          status: 'success',
          progress: 100,
        },
        {
          id: 'file-2',
          name: 'senato-posedis.jpg',
          size: 3_420_000,
          type: 'image/jpeg',
          url: '/images/placeholders/foto2.jpg',
          status: 'uploading',
          progress: args.progress,
        },
        {
          id: 'file-3',
          name: 'plakatas-spaudai.png',
          size: 14_200_000,
          type: 'image/png',
          url: '/images/placeholders/foto3.jpg',
          status: 'error',
          progress: 0,
          error: 'Failas per didelis. Maksimalus dydis: 10MB',
        },
      ];

      const seed = () => {
        uploadRef.value?.setFiles(sampleFiles());
      };

      onMounted(seed);
      watch(() => [args.progress, args.listType], seed, { flush: 'post' });

      return { args, uploadRef };
    },
    template: `
      <div class="space-y-5">
        <Upload ref="uploadRef" :key="args.listType" :list-type="args.listType">
          <template #default="{ files }">
            <div :class="args.listType === 'image-card' ? 'flex flex-wrap gap-3' : 'flex flex-col gap-2'">
              <UploadPreview
                v-for="file in files"
                :key="file.id"
                :file="file"
                :show-progress="args.showProgress"
                :show-remove="args.showRemove"
              />
            </div>
          </template>
        </Upload>
        <div class="space-y-1.5">
          <p class="text-xs font-medium text-muted-foreground">Bendra įkėlimo eiga</p>
          <UploadProgress :progress="args.progress" show-label />
        </div>
      </div>
    `,
  }),
});

/** Deferred single- and multi-image uploader for forms. */
export const MediaUploadStates = meta.type<{
  args: { max: number; withExisting: boolean };
}>().story({
  argTypes: {
    max: { control: 'inline-radio', options: [1, 4] },
    withExisting: { control: 'boolean' },
  },
  args: { max: 1, withExisting: true },
  parameters: { controls: { include: ['max', 'withExisting'] } },
  render: args => ({
    components: { MediaUpload },
    setup: () => ({ args }),
    template: `
      <MediaUpload
        :key="args.max + '-' + args.withExisting"
        :max="args.max"
        :existing-url="args.withExisting ? '/images/placeholders/foto1.jpg' : null"
      />
    `,
  }),
});

/** Click, drag or use arrow keys to choose which area stays centred when the photo is cropped. */
export const FocalPoint = meta.type<{
  args: { modelValue: string; titled: boolean; image: string };
}>().story({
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
export const CropDialog = meta.type<{
  args: { aspectPreset: 'free' | '1:1' | '16:9' | '4:3' | '3:2' };
}>().story({
  argTypes: {
    aspectPreset: { control: 'inline-radio', options: ['free', '1:1', '16:9', '4:3', '3:2'] },
  },
  args: { aspectPreset: '16:9' },
  parameters: { controls: { include: ['aspectPreset'] } },
  play: openOverlay,
  render: args => ({
    components: { Dialog, DialogContent, ImageCropper, OverlayTrigger },
    setup() {
      const ratios: Record<string, number> = {
        'free': 0,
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
