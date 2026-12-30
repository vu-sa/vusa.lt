<template>
  <div :class="cn('flex flex-col', props.class)" data-slot="image-cropper">
    <p v-if="embedded" class="px-4 pt-5 text-sm text-muted-foreground sm:px-6">
      {{ $t('Vilk nuotrauką arba kadro rėmelį. Mastelį keisk ratuku arba valdikliais.') }}
    </p>
    <DialogHeader v-else class="gap-1 px-4 pt-6 text-left sm:px-6">
      <DialogTitle>{{ $t('Redaguoti nuotrauką') }}</DialogTitle>
      <DialogDescription>{{
        $t('Vilk nuotrauką arba kadro rėmelį. Mastelį keisk ratuku arba valdikliais.')
      }}</DialogDescription>
    </DialogHeader>

    <div class="mx-4 mt-4 grid gap-4 sm:mx-6 sm:grid-cols-[minmax(0,1fr)_11rem]">
      <div class="relative min-w-0 overflow-hidden rounded-md bg-ink">
        <cropper-canvas
          ref="canvas"
          class="h-[clamp(180px,30dvh,480px)] w-full sm:h-[clamp(220px,40dvh,480px)]"
          background
          scale-step="0.1"
        >
          <cropper-image
            ref="image"
            :src
            :alt="$t('Apkerpama nuotrauka')"
            rotatable
            scalable
            translatable
          />
          <cropper-shade />
          <cropper-handle action="select" plain hidden />
          <cropper-selection
            ref="selection"
            :id="selectionId"
            initial-coverage="0.8"
            movable
            resizable
            zoomable
          >
            <cropper-grid role="grid" covered />
            <cropper-crosshair centered />
            <cropper-handle action="move" plain />
            <cropper-handle action="n-resize" />
            <cropper-handle action="e-resize" />
            <cropper-handle action="s-resize" />
            <cropper-handle action="w-resize" />
            <cropper-handle action="ne-resize" />
            <cropper-handle action="nw-resize" />
            <cropper-handle action="se-resize" />
            <cropper-handle action="sw-resize" />
          </cropper-selection>
        </cropper-canvas>
        <div
          v-if="isProcessing"
          class="absolute inset-0 flex items-center justify-center bg-ink/70"
          role="status"
        >
          <div class="flex items-center gap-2 text-white">
            <LoaderCircle class="size-5 animate-spin" aria-hidden="true" />
            <span class="text-sm font-medium">{{ $t('Apdorojama...') }}</span>
          </div>
        </div>
      </div>
      <figure class="flex items-center gap-4 sm:flex-col sm:items-stretch sm:gap-2">
        <figcaption class="shrink-0 text-xs font-semibold text-muted-foreground">
          {{ $t('rich-content.preview') }}
        </figcaption>
        <div
          ref="previewBox"
          class="flex h-20 min-w-0 flex-1 items-center sm:h-44 sm:flex-none sm:items-start sm:justify-start"
          data-slot="crop-preview"
        >
          <cropper-viewer
            ref="preview"
            :selection="`#${selectionId}`"
            resize="vertical"
            class="overflow-hidden rounded-sm border border-border"
          />
        </div>
      </figure>
    </div>

    <div class="flex flex-col gap-3 px-4 py-4 sm:px-6">
      <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
        <NativeSelect
          v-model="selectedAspectRatio"
          size="sm"
          class="w-24"
          :options="aspectRatioOptions"
          :aria-label="$t('Proporcijos')"
        />
        <div class="flex min-w-50 flex-1 items-center gap-2">
          <Button
            type="button"
            variant="outline"
            size="icon-sm"
            :aria-label="$t('common.zoom_out')"
            @click="zoomOut"
          >
            <ZoomOut aria-hidden="true" />
          </Button>
          <Slider
            :model-value="zoomLevel"
            :min="0.5"
            :max="3"
            :step="0.1"
            :aria-label="$t('Mastelis')"
            class="min-w-24 flex-1"
            @update:model-value="handleZoom"
          />
          <Button
            type="button"
            variant="outline"
            size="icon-sm"
            :aria-label="$t('common.zoom_in')"
            @click="zoomIn"
          >
            <ZoomIn aria-hidden="true" />
          </Button>
        </div>
        <div class="flex items-center gap-2">
          <Button
            type="button"
            variant="outline"
            size="icon-sm"
            :aria-label="$t('Pasukti į kairę')"
            @click="rotate(-90)"
          >
            <RotateCcw aria-hidden="true" />
          </Button>
          <Button
            type="button"
            variant="outline"
            size="icon-sm"
            :aria-label="$t('Pasukti į dešinę')"
            @click="rotate(90)"
          >
            <RotateCw aria-hidden="true" />
          </Button>
          <Button type="button" variant="outline" size="xs" @click="resetEditor">
            <Undo2 aria-hidden="true" />{{ $t('Atstatyti') }}
          </Button>
        </div>
      </div>
      <p v-if="cropError" role="alert" class="text-sm text-destructive">
        {{ cropError }}
      </p>
    </div>

    <DialogFooter
      class="sticky bottom-0 flex-row gap-2 border-t border-border bg-popover px-4 py-4 max-sm:*:flex-1 sm:px-6"
    >
      <Button type="button" variant="outline" @click="emit('cancel')">
        {{ $t('common.cancel') }}
      </Button>
      <Button
        type="button"
        variant="brand"
        voice="sentence"
        :disabled="isProcessing || !isReady"
        @click="handleCrop"
      >
        <LoaderCircle v-if="isProcessing" class="animate-spin" aria-hidden="true" />
        <Crop v-else aria-hidden="true" />
        {{ isProcessing ? $t('Apdorojama...') : $t('Išsaugoti kadrą') }}
      </Button>
    </DialogFooter>
  </div>
</template>

<script setup lang="ts">
import 'cropperjs';
import { Crop, LoaderCircle, RotateCcw, RotateCw, Undo2, ZoomIn, ZoomOut } from '@lucide/vue';
import type { CropperCanvas, CropperImage, CropperSelection, CropperViewer } from 'cropperjs';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, onUnmounted, ref, useId, useTemplateRef, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import { DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { NativeSelect } from '@/Components/ui/native-select';
import { Slider } from '@/Components/ui/slider';
import { cn } from '@/Utils/Shadcn/utils';

interface Props {
  aspectRatio?: number;
  maxOutputWidth?: number;
  maxOutputHeight?: number;
  quality?: number;
  outputFormat?: 'image/jpeg' | 'image/png' | 'image/webp';
  /** The surrounding window already has a title. */
  embedded?: boolean;
  class?: string;
}

const props = withDefaults(defineProps<Props>(), {
  aspectRatio: 0,
  maxOutputWidth: 3840,
  maxOutputHeight: 3840,
  quality: 0.9,
  outputFormat: 'image/webp',
  class: undefined,
});

const emit = defineEmits<{
  crop: [data: { dataUrl: string; blob: Blob }];
  cancel: [];
}>();

const src = defineModel<string>('src', { required: true });
const canvas = useTemplateRef<CropperCanvas>('canvas');
const image = useTemplateRef<CropperImage>('image');
const selection = useTemplateRef<CropperSelection>('selection');
const preview = useTemplateRef<CropperViewer>('preview');
const previewBox = useTemplateRef<HTMLElement>('previewBox');
const selectionId = `crop-${useId().replace(/\W/g, '')}`;

const aspectRatioPresets = [
  { label: 'Laisvai', value: 'free', ratio: NaN },
  { label: '1:1', value: '1', ratio: 1 },
  { label: '16:9', value: '16/9', ratio: 16 / 9 },
  { label: '4:3', value: '4/3', ratio: 4 / 3 },
  { label: '3:2', value: '3/2', ratio: 3 / 2 },
] as const;

function ratioChoice(ratio: number): string {
  if (!Number.isFinite(ratio) || ratio <= 0) return 'free';
  return (
    aspectRatioPresets.find((preset) => Math.abs(preset.ratio - ratio) < 0.0001)?.value ??
    String(ratio)
  );
}

const aspectRatioOptions = computed(() =>
  aspectRatioPresets.map(({ value, label }) => ({ value, label: $t(label) })),
);

const selectedAspectRatio = ref(ratioChoice(props.aspectRatio));
const currentAspectRatio = computed(() => {
  if (selectedAspectRatio.value === 'free') return 0;
  return (
    aspectRatioPresets.find((preset) => preset.value === selectedAspectRatio.value)?.ratio ??
    Number(selectedAspectRatio.value)
  );
});
const isProcessing = ref(false);
const isReady = ref(false);
const cropError = ref('');
const zoomLevel = ref([1]);
const baseScale = ref(1);
let naturalImageSize = { width: 0, height: 0 };

function imageScale(): number {
  if (!image.value) return 1;
  const [a, b] = image.value.$getTransform();
  return Math.hypot(a, b);
}

function syncZoom() {
  const scale = imageScale() / baseScale.value;
  zoomLevel.value = [Math.max(0.5, Math.min(3, scale))];
}

function applyAspectRatio() {
  if (selection.value) selection.value.aspectRatio = currentAspectRatio.value;
}

watch(selectedAspectRatio, applyAspectRatio);
watch(
  () => props.aspectRatio,
  (ratio) => {
    selectedAspectRatio.value = ratioChoice(ratio);
  },
);

function fitImage() {
  if (!image.value || !canvas.value || !naturalImageSize.width || !naturalImageSize.height) return;
  const canvasWidth = canvas.value.clientWidth;
  const canvasHeight = canvas.value.clientHeight;
  if (!canvasWidth || !canvasHeight) return;

  const scale = Math.min(
    canvasWidth / naturalImageSize.width,
    canvasHeight / naturalImageSize.height,
  );
  image.value.$setTransform(
    scale,
    0,
    0,
    scale,
    (canvasWidth - naturalImageSize.width) / 2,
    (canvasHeight - naturalImageSize.height) / 2,
  );
  baseScale.value = scale;
  zoomLevel.value = [1];
}

function placeSelectionWithinImage() {
  if (!canvas.value || !selection.value || !naturalImageSize.width || !naturalImageSize.height)
    return;
  const canvasWidth = canvas.value.clientWidth;
  const canvasHeight = canvas.value.clientHeight;

  let width = naturalImageSize.width * baseScale.value * 0.9;
  let height = naturalImageSize.height * baseScale.value * 0.9;
  const ratio = currentAspectRatio.value;
  if (ratio > 0) {
    if (width / height > ratio) width = height * ratio;
    else height = width / ratio;
  }
  selection.value.$change(
    (canvasWidth - width) / 2,
    (canvasHeight - height) / 2,
    width,
    height,
    ratio,
  );
}

/** The viewer only follows its own width, so a tall crop is narrowed to fit the box. */
function sizePreview(event: Event) {
  const { width, height } = (event as CustomEvent<{ width: number; height: number }>).detail ?? {};
  if (!preview.value || !previewBox.value || !width || !height) return;
  preview.value.style.width = `${Math.min(previewBox.value.clientWidth, (previewBox.value.clientHeight * width) / height)}px`;
}

function handleCanvasTransform() {
  if (isReady.value) syncZoom();
}

onMounted(async () => {
  if (!image.value) return;
  // Captured, so the width is set before the viewer draws the same change.
  canvas.value?.addEventListener('change', sizePreview, true);
  try {
    const loadedImage = await image.value.$ready();
    naturalImageSize = { width: loadedImage.naturalWidth, height: loadedImage.naturalHeight };
    fitImage();
    applyAspectRatio();
    await new Promise<void>((resolve) => requestAnimationFrame(() => resolve()));
    placeSelectionWithinImage();
    canvas.value?.addEventListener('transform', handleCanvasTransform);
    isReady.value = true;
  } catch {
    cropError.value = $t('Nepavyko atverti nuotraukos. Bandyk dar kartą.');
  }
});

onUnmounted(() => {
  canvas.value?.removeEventListener('transform', handleCanvasTransform);
  canvas.value?.removeEventListener('change', sizePreview, true);
});

function handleZoom(value: number[]) {
  if (!image.value || !isReady.value || !value[0]) return;
  const relativeScale = value[0] / (imageScale() / baseScale.value);
  image.value.$zoom(relativeScale >= 1 ? relativeScale - 1 : 1 - 1 / relativeScale);
  syncZoom();
}

function zoomIn() {
  handleZoom([Math.min(zoomLevel.value[0] + 0.2, 3)]);
}

function zoomOut() {
  handleZoom([Math.max(zoomLevel.value[0] - 0.2, 0.5)]);
}

function rotate(degrees: number) {
  image.value?.$rotate(`${degrees}deg`);
}

function resetEditor() {
  selectedAspectRatio.value = ratioChoice(props.aspectRatio);
  fitImage();
  selection.value?.$reset();
  applyAspectRatio();
  requestAnimationFrame(placeSelectionWithinImage);
  cropError.value = '';
}

async function handleCrop() {
  if (!selection.value || !isReady.value || isProcessing.value) return;
  isProcessing.value = true;
  cropError.value = '';
  try {
    const scale = imageScale();
    const sourceWidth = selection.value.width / scale;
    const sourceHeight = selection.value.height / scale;
    if (
      !Number.isFinite(sourceWidth) ||
      !Number.isFinite(sourceHeight) ||
      sourceWidth <= 0 ||
      sourceHeight <= 0
    ) {
      throw new Error('Invalid crop area');
    }

    const outputScale = Math.min(
      1,
      props.maxOutputWidth / sourceWidth,
      props.maxOutputHeight / sourceHeight,
    );
    const outputWidth = Math.max(1, Math.round(sourceWidth * outputScale));
    const resultCanvas = await selection.value.$toCanvas({ width: outputWidth });
    const blob = await new Promise<Blob>((resolve, reject) => {
      resultCanvas.toBlob(
        (value) => (value ? resolve(value) : reject(new Error('Image encoding failed'))),
        props.outputFormat,
        props.quality,
      );
    });
    const dataUrl = await new Promise<string>((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(String(reader.result));
      reader.onerror = () => reject(reader.error);
      reader.readAsDataURL(blob);
    });
    emit('crop', { dataUrl, blob });
  } catch {
    cropError.value = $t('Nepavyko apkirpti nuotraukos. Bandyk dar kartą.');
  } finally {
    isProcessing.value = false;
  }
}
</script>

<style>
cropper-canvas {
  --cropper-backdrop-color: rgb(0 0 0 / 0.9);
  --cropper-overlay-color: rgb(0 0 0 / 0.5);
}

/* The app's base outline colour would otherwise tint the shade red. */
cropper-shade {
  outline-color: rgb(0 0 0 / 0.6);
}

cropper-selection {
  --cropper-selection-outline-color: white;
  --cropper-selection-outline-width: 2px;
}

cropper-grid {
  --cropper-grid-border-color: rgb(255 255 255 / 0.3);
}

cropper-crosshair {
  --cropper-crosshair-color: rgb(255 255 255 / 0.5);
}

cropper-handle {
  --cropper-handle-background-color: white;
  --cropper-handle-border-color: white;
}
</style>
