<template>
  <Upload
    ref="uploadRef"
    :max
    :accept
    :max-size
    deferred
    :disabled="isBusy"
    :aria-busy="isBusy"
    list-type="image-card"
    :class="cn('w-full', props.class)"
    @update:files="handleFilesUpdate"
    @remove="handleRemove"
  >
    <template #default="{ openFileDialog, removeFile }">
      <!-- Single Image Mode -->
      <template v-if="isSingle">
        <!-- Show existing/selected image -->
        <div
          v-if="hasContent"
          :class="[
            'group @container/preview relative w-full overflow-hidden rounded-md border border-border bg-(--inset)',
            previewFrameClass,
          ]"
        >
          <div :class="isLogo ? 'flex h-28 items-center justify-center px-4' : 'contents'">
            <img
              v-if="previewUrl"
              :src="previewUrl"
              :alt="$t('files.ui.preview')"
              :class="
                isLogo
                  ? [PARTNER_LOGO_CLASS, 'dark:grayscale dark:invert']
                  : 'h-full w-full object-cover'
              "
              :style="focalPoint ? { objectPosition: previewObjectPosition } : undefined"
            />
          </div>

          <div
            v-if="isBusy"
            class="absolute inset-0 z-10 flex items-center justify-center bg-background/85 text-foreground"
            role="status"
            aria-live="polite"
            data-slot="image-upload-status"
          >
            <div class="flex flex-col items-center gap-2">
              <Loader2 class="size-6 motion-safe:animate-spin" aria-hidden="true" />
              <span class="text-sm">
                {{
                  $t(
                    isCompressing
                      ? 'forms.image_upload.optimizing'
                      : 'forms.image_upload.uploading',
                  )
                }}
              </span>
            </div>
          </div>

          <!-- New file indicator -->
          <div
            v-if="isNewFile && !isBusy && localFiles[0]?.status === 'success'"
            class="absolute left-2 flex items-center gap-1 border border-border bg-background px-2 py-0.5 text-xs font-semibold tracking-wide text-foreground uppercase shadow-xs"
            :class="isLogo ? 'top-2' : 'bottom-2'"
          >
            <UploadIcon class="size-3" />
            {{ $t('Naujas') }}
          </div>

          <!-- Actions: over a photo, but under a logo, which is too small to share its box -->
          <div
            data-slot="image-upload-actions"
            :class="
              isLogo
                ? 'flex flex-wrap items-center justify-center gap-2 border-t border-border p-2'
                : [
                    'absolute top-2 right-2 flex gap-1',
                    'transition-opacity group-focus-within:opacity-100 group-hover:opacity-100 pointer-fine:opacity-0',
                  ]
            "
          >
            <!-- Crop button -->
            <Button
              v-if="cropper && previewUrl && localFiles[0]"
              type="button"
              :disabled="isBusy"
              variant="secondary"
              size="sm"
              class="border border-border bg-background text-foreground shadow-xs pointer-coarse:min-w-11"
              @click="openCropper(localFiles[0] as UploadFile)"
            >
              <Crop class="size-4" />
              <span class="sr-only @[18rem]/preview:not-sr-only">{{ $t('Apkirpti') }}</span>
            </Button>

            <!-- Replace button -->
            <Button
              type="button"
              :disabled="isBusy"
              variant="secondary"
              size="sm"
              class="border border-border bg-background text-foreground shadow-xs pointer-coarse:min-w-11"
              @click="openFileDialog"
            >
              <RefreshCw class="size-4" />
              <span class="sr-only @[18rem]/preview:not-sr-only">{{ $t('Pakeisti') }}</span>
            </Button>

            <!-- Delete button -->
            <Button
              v-if="localFiles[0]"
              type="button"
              :disabled="isBusy"
              variant="destructive"
              size="sm"
              class="pointer-coarse:min-w-11"
              @click="removeFile(localFiles[0] as UploadFile)"
            >
              <Trash2 class="size-4" />
              <span class="sr-only">{{ $t('common.delete') }}</span>
            </Button>
          </div>

          <!-- Success indicator -->
          <div
            v-if="isNewFile && !isBusy && localFiles[0]?.status === 'success'"
            class="absolute right-2 flex size-6 items-center justify-center border border-border bg-background text-status-success shadow-xs"
            :class="isLogo ? 'top-2' : 'bottom-2'"
            data-slot="image-upload-success"
          >
            <Check class="size-3.5" />
          </div>
        </div>

        <!-- Empty state / Drop zone -->
        <UploadDropzone
          v-if="!hasContent"
          size="default"
          :class="[
            'rounded-md bg-field',
            previewAspect === '4/3'
              ? fullWidth
                ? 'aspect-[4/3] w-full'
                : 'w-full max-w-sm'
              : fullWidth
                ? 'aspect-video w-full'
                : 'w-full max-w-xs',
          ]"
        >
          <template #default="{ isDragging }">
            <div class="flex flex-col items-center gap-3 text-center">
              <div
                class="flex size-12 items-center justify-center rounded-md border border-border bg-field transition-colors"
                :class="
                  isDragging ? 'border-brand bg-brand/10 text-brand' : 'text-muted-foreground'
                "
              >
                <ImagePlus class="size-6" />
              </div>
              <div>
                <p class="text-sm font-semibold text-foreground">
                  {{ isDragging ? $t('Paleisk failą') : $t('Įkelti nuotrauką') }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                  {{ $t('Vilk arba spustelėk') }}
                </p>
              </div>
              <p class="text-2xs text-muted-foreground">
                JPG, PNG, WebP •
                {{ $t('files.ui.max_size', { size: String(Math.round(maxSize / 1024 / 1024)) }) }}
              </p>
            </div>
          </template>
        </UploadDropzone>

        <div class="mt-2 flex flex-wrap gap-2 empty:hidden">
          <Button
            v-if="focalPoint && hasContent && previewUrl"
            type="button"
            :disabled="isBusy || localFiles[0]?.status === 'error'"
            variant="outline"
            size="sm"
            class="h-auto min-h-8 max-w-full flex-wrap whitespace-normal"
            @click="showFocalPointModal = true"
          >
            <Crosshair class="mr-1.5 size-4" />
            {{ $t('Nustatyti fokuso tašką') }}
            <span
              v-if="currentFocalPoint"
              class="ml-1.5 text-2xs text-muted-foreground tabular-nums"
            >
              {{ currentFocalPoint }}
            </span>
          </Button>
          <slot name="actions" />
        </div>
      </template>

      <!-- Multiple Images Mode -->
      <template v-else>
        <div v-if="localFiles.length" class="@container">
          <div class="grid grid-cols-2 gap-3 @md:grid-cols-3 @3xl:grid-cols-4">
            <div
              v-for="f in localFiles"
              :key="f.id"
              class="relative aspect-[4/3] overflow-hidden rounded-md border border-border bg-(--inset)"
              data-slot="gallery-photo"
            >
              <img v-if="f.url" :src="f.url" :alt="f.name" class="h-full w-full object-cover" />

              <div
                v-if="f.status === 'uploading'"
                class="absolute inset-0 z-10 flex items-center justify-center bg-background/85 text-foreground"
                role="status"
              >
                <Loader2 class="size-5 motion-safe:animate-spin" aria-hidden="true" />
                <span class="sr-only">{{ $t('forms.image_upload.uploading') }}</span>
              </div>

              <span
                v-if="f.file && !uploadsAtOnce"
                class="absolute bottom-2 left-2 rounded-xs border border-border bg-background px-1.5 py-0.5 text-2xs font-semibold text-foreground"
              >
                {{ $t('Neišsaugota') }}
              </span>

              <div
                class="absolute top-2 right-2 flex rounded-md border border-border bg-background"
              >
                <Button
                  v-if="cropper && f.url"
                  type="button"
                  :disabled="isBusy"
                  variant="ghost"
                  size="icon-sm"
                  class="pointer-coarse:size-11"
                  :aria-label="$t('Apkirpti')"
                  :title="$t('Apkirpti')"
                  @click="openCropper(f)"
                >
                  <Crop class="size-4" aria-hidden="true" />
                </Button>
                <Button
                  type="button"
                  :disabled="isBusy"
                  variant="ghost"
                  size="icon-sm"
                  class="text-destructive hover:text-destructive pointer-coarse:size-11"
                  :aria-label="$t('common.delete')"
                  :title="$t('common.delete')"
                  @click="handleRemove(f)"
                >
                  <Trash2 class="size-4" aria-hidden="true" />
                </Button>
              </div>
            </div>

            <UploadDropzone v-if="canUpload" size="card" class="aspect-[4/3] rounded-md bg-field">
              <template #default="{ isDragging }">
                <div class="flex flex-col items-center gap-1 text-center">
                  <ImagePlus class="size-5" aria-hidden="true" />
                  <span class="text-sm font-medium text-foreground">
                    {{ isDragging ? $t('Paleisti') : $t('common.add') }}
                  </span>
                  <span class="text-xs tabular-nums">{{ localFiles.length }} / {{ max }}</span>
                </div>
              </template>
            </UploadDropzone>
          </div>
        </div>

        <UploadDropzone v-else-if="canUpload" size="sm" class="w-full rounded-md bg-field">
          <template #default="{ isDragging }">
            <div class="flex items-center gap-4">
              <ImagePlus class="size-6 shrink-0" aria-hidden="true" />
              <div>
                <p class="text-sm font-semibold text-foreground">
                  {{ isDragging ? $t('Paleisti') : $t('forms.image_upload.add_photos') }}
                </p>
                <p class="mt-0.5 text-xs">
                  {{ $t('Vilk arba spustelėk') }}
                </p>
              </div>
            </div>
          </template>
        </UploadDropzone>
      </template>

      <div
        v-for="failed in localFiles.filter((f) => f.status === 'error')"
        :key="failed.id"
        class="mt-2 flex flex-wrap items-center gap-2 text-sm text-status-danger"
        role="alert"
      >
        <span>{{ failed.error }}</span>
        <Button
          v-if="uploadsAtOnce && failed.file"
          type="button"
          variant="outline"
          :disabled="isBusy"
          @click="retryUpload(failed)"
        >
          {{ $t('forms.image_upload.retry') }}
        </Button>
      </div>
    </template>
  </Upload>

  <!-- Cropper Modal -->
  <Dialog v-model:open="showCropperModal">
    <DialogContent class="max-h-[calc(100dvh-2rem)] max-w-5xl gap-0 overflow-y-auto p-0">
      <ImageCropper
        v-if="showCropperModal && cropperImageUrl"
        :src="cropperImageUrl"
        @crop="handleCropFinish"
        @cancel="handleCropCancel"
      />
    </DialogContent>
  </Dialog>

  <!-- Focal Point Modal -->
  <Dialog v-model:open="showFocalPointModal">
    <DialogContent class="max-w-xl">
      <DialogHeader>
        <DialogTitle>{{ $t('Fokuso taškas') }}</DialogTitle>
      </DialogHeader>
      <FocalPointPicker
        v-if="showFocalPointModal && previewUrl"
        titled
        :image-url="previewUrl"
        :model-value="currentFocalPoint"
        @update:model-value="setFocalPoint"
      />
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import {
  Check,
  Crop,
  Crosshair,
  ImagePlus,
  Loader2,
  RefreshCw,
  Trash2,
  Upload as UploadIcon,
} from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import {
  computed,
  defineAsyncComponent,
  ref,
  watch,
  onMounted,
  onBeforeUnmount,
  nextTick,
} from 'vue';
import { toast } from 'vue-sonner';

const FocalPointPicker = defineAsyncComponent(
  () => import('@/Components/ui/upload/FocalPointPicker.vue'),
);
const ImageCropper = defineAsyncComponent(() => import('@/Components/ui/upload/ImageCropper.vue'));

import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import Upload from '@/Components/ui/upload/Upload.vue';
import UploadDropzone from '@/Components/ui/upload/UploadDropzone.vue';
import type { UploadFile } from '@/Components/ui/upload/variants';
import { apiRequest, SessionExpiredError } from '@/Composables/apiRequest';
import { uploadFiles } from '@/Composables/useFileUpload';
import {
  useImageCompression,
  type CompressionOptions,
  type CompressionResult,
} from '@/Composables/useImageCompression';
import { PARTNER_LOGO_CLASS } from '@/Constants/partnerLogo';
import type { ImageData } from '@/Types/media';
import { cn } from '@/Utils/Shadcn/utils';

export interface ImageUploadProps {
  /** Maximum number of files allowed. Use 1 for single file upload (default: 1) */
  max?: number;
  /** 'deferred' keeps files for form submit, 'media' stages them as ImageData, 'file' stores them in the file manager and models their `url` */
  mode?: 'deferred' | 'media' | 'file';
  /** Enable cropping functionality */
  cropper?: boolean;
  /** Browser-side compression (true for defaults, or custom options). Defaults to on, except in
   *  `media` mode, where the server re-encodes the upload anyway. */
  compress?: boolean | CompressionOptions;
  /** Existing image URL for single file edit mode */
  existingUrl?: string | null;
  /** Existing image URLs for multiple file edit mode */
  existingUrls?: Array<{ id: string | number; url: string; name?: string }>;
  /** Maximum file size in bytes (default: 10MB) */
  maxSize?: number;
  /** Custom class for the container */
  class?: string;
  /** Accepted file types */
  accept?: string;
  /** Enable focal point picker */
  focalPoint?: boolean;
  /** Current focal point value (e.g. "50% 30%") */
  focalPointValue?: string | null;
  /** Preview aspect ratio: 'video' (16:9), '4/3', or 'logo' (uncropped, the size of a public partner cell) */
  previewAspect?: 'video' | '4/3' | 'logo';
  /** Expand preview and dropzone to full width of container */
  fullWidth?: boolean;
}

const props = withDefaults(defineProps<ImageUploadProps>(), {
  max: 1,
  mode: 'deferred',
  cropper: false,
  compress: undefined,
  existingUrl: null,
  existingUrls: () => [],
  maxSize: 10 * 1024 * 1024,
  accept: 'image/jpg,image/jpeg,image/png,image/webp',
  previewAspect: 'video',
  fullWidth: false,
});

const emit = defineEmits<{
  (e: 'update:file', file: File | null): void;
  (e: 'update:files', files: File[]): void;
  (e: 'update:url', url: string | null): void;
  (e: 'update:urls', urls: string[]): void;
  (e: 'compression', result: CompressionResult): void;
  (e: 'remove:existing', item: { id: string | number; url: string }): void;
  (e: 'update:focalPointValue', value: string | null): void;
  (e: 'update:image', value: ImageData | null): void;
}>();

// Models for two-way binding
// Note: For multiple files (files), we use emit directly instead of defineModel due to array reactivity issues
const file = defineModel<File | null>('file', { default: null });
const url = defineModel<string | null>('url', { default: null });
const urls = defineModel<string[]>('urls', { default: () => [] });
const image = defineModel<ImageData | null>('image', { default: null });

// Component refs
const uploadRef = ref<InstanceType<typeof Upload> | null>(null);

// Media mode: what the server returned for each staged file, keyed by local file id.
const stagedImages = new Map<string, ImageData>();

// Local state
const localFiles = ref<UploadFile[]>([]);
const isCompressing = ref(false);
const isBusy = ref(false);
let uploadController: AbortController | null = null;
let disposed = false;

onBeforeUnmount(() => {
  disposed = true;
  uploadController?.abort();
});

// Cropper modal state
const showCropperModal = ref(false);
const cropperImageUrl = ref<string | null>(null);
const cropperFileId = ref<string | null>(null);

// Focal point modal state
const showFocalPointModal = ref(false);

// Compression composable
const { compressImage } = useImageCompression();

// Computed
const isSingle = computed(() => props.max === 1);
const isLogo = computed(() => props.previewAspect === 'logo');
const previewFrameClass = computed(() => {
  if (isLogo.value) {
    return 'max-w-60';
  }

  if (props.previewAspect === '4/3') {
    return props.fullWidth ? 'aspect-[4/3] w-full' : 'aspect-[4/3] max-w-sm';
  }

  return props.fullWidth ? 'aspect-video w-full' : 'aspect-video max-w-xs';
});
const isMedia = computed(() => props.mode === 'media');
const uploadsAtOnce = computed(() => props.mode !== 'deferred');
const currentFocalPoint = computed(
  () => (isMedia.value ? image.value?.focal_point : props.focalPointValue) ?? null,
);

function setFocalPoint(value: string | null) {
  if (isMedia.value) {
    if (image.value) {
      image.value = { ...image.value, focal_point: value };

      const currentId = localFiles.value[0]?.id;
      if (currentId && stagedImages.has(currentId)) {
        stagedImages.set(currentId, image.value);
      }
    }

    return;
  }

  emit('update:focalPointValue', value);
}
const previewObjectPosition = computed(() => {
  if (!props.focalPoint) return undefined;
  return currentFocalPoint.value ?? '50% 30%';
});

// Compression options
const compressionOptions = computed<CompressionOptions>(() => {
  if (typeof props.compress === 'object') {
    return props.compress;
  }
  return {
    // Under the 10 MB request cap without forcing extra quality loss on a 3840px photo.
    maxSizeMB: 8,
    maxWidthOrHeight: 3840,
    fileType: 'image/webp',
    quality: 0.9,
  };
});

// Initialize with existing URLs (from props or v-model)
function initializeFromExistingUrls() {
  // For single mode, check both existingUrl prop and url model
  const existingUrl = props.existingUrl || (isMedia.value ? image.value?.url : url.value);

  if (isSingle.value && existingUrl) {
    localFiles.value = [
      {
        id: 'existing-1',
        name: 'image.jpg',
        size: 0,
        type: 'image/jpeg',
        url: existingUrl,
        status: 'success',
        progress: 100,
      },
    ];
  } else if (!isSingle.value && props.existingUrls.length > 0) {
    // Filter out existing entries that were already added (to avoid duplicates)
    const existingIds = new Set(
      localFiles.value.filter((f) => f.id.startsWith('existing-')).map((f) => f.id),
    );
    const newExisting = props.existingUrls.filter((img) => !existingIds.has(`existing-${img.id}`));

    if (localFiles.value.length === 0 || newExisting.length > 0) {
      localFiles.value = props.existingUrls.map((img) => ({
        id: `existing-${img.id}`,
        name: img.name || 'image.jpg',
        size: 0,
        type: 'image/jpeg',
        url: img.url,
        status: 'success' as const,
        progress: 100,
      }));
    }
  }

  if (uploadRef.value && localFiles.value.length > 0) {
    nextTick(() => {
      uploadRef.value?.setFiles(localFiles.value);
    });
  }
}

onMounted(() => {
  initializeFromExistingUrls();
});

// Watch for changes in existingUrls (when data loads asynchronously)
watch(
  () => props.existingUrls,
  (newUrls) => {
    if (
      newUrls &&
      newUrls.length > 0 &&
      localFiles.value.filter((f) => f.id.startsWith('existing-')).length === 0
    ) {
      initializeFromExistingUrls();
    }
  },
  { deep: true },
);

// Watch for changes in existingUrl (single mode)
watch(
  () => props.existingUrl,
  (newUrl) => {
    if (isSingle.value && newUrl && localFiles.value.length === 0) {
      initializeFromExistingUrls();
    }
  },
);

// Watch for changes in url model (single mode, v-model:url / v-model:image)
watch(
  () => (isMedia.value ? image.value?.url : url.value),
  (newUrl) => {
    // In file mode the url can also be picked elsewhere, replacing the shown image.
    const replaced = props.mode === 'file' && newUrl !== localFiles.value[0]?.url;
    if (isSingle.value && newUrl && (localFiles.value.length === 0 || replaced)) {
      initializeFromExistingUrls();
    }
  },
);

// Process file with compression
const compressionEnabled = computed(() => props.compress ?? props.mode !== 'media');

async function processFile(rawFile: File): Promise<File> {
  if (!compressionEnabled.value) {
    return rawFile;
  }

  isCompressing.value = true;
  try {
    const result = await compressImage(rawFile, compressionOptions.value);
    emit('compression', result);
    return result.file;
  } finally {
    isCompressing.value = false;
  }
}

async function runFilePipeline(
  items: Array<{
    uploadFile: UploadFile;
    sourceFile: File;
    compress: boolean;
    apply: (file: File) => void | Promise<void>;
  }>,
  updateOnError = false,
): Promise<void> {
  isBusy.value = items.length > 0;
  let hadError = false;
  try {
    for (const { uploadFile, sourceFile, compress, apply } of items) {
      if (uploadsAtOnce.value) uploadFile.status = 'pending';
      try {
        const processed = compress ? await processFile(sourceFile) : sourceFile;
        if (disposed) return;
        uploadFile.file = processed;
        await apply(processed);
        if (disposed) return;
        if (uploadsAtOnce.value) await uploadFileToServer(uploadFile);
      } catch {
        if (disposed) return;
        hadError = true;
        uploadFile.status = 'error';
        uploadFile.error = trans('forms.image_upload.failed');
      }
    }
    if (!disposed && (!hadError || updateOnError)) updateModels();
  } finally {
    isBusy.value = false;
  }
}

// Handle files update from Upload component
async function handleFilesUpdate(newFiles: UploadFile[]) {
  if (isBusy.value || disposed) return;
  localFiles.value = [...newFiles];
  const items = localFiles.value
    .filter(
      (f): f is UploadFile & { file: File } =>
        Boolean(f.file) &&
        f.status !== 'error' &&
        !f.id.startsWith('processed-') &&
        !f.id.startsWith('existing-'),
    )
    .map((uploadFile) => ({
      uploadFile,
      sourceFile: uploadFile.file,
      compress: true,
      apply: () => {
        uploadFile.id = `processed-${uploadFile.id}`;
      },
    }));
  await runFilePipeline(items, true);
}

/** The TipTap marker: the server picks the folder this editor may write to. */
const FILE_DIRECTORY = 'content/images';

async function storeInFileManager(uploadFile: UploadFile & { file: File }) {
  const { uploaded, failed } = await uploadFiles([uploadFile.file], FILE_DIRECTORY);
  if (disposed) return;
  if (!uploaded[0]) throw new Error(failed[0]?.reason);

  uploadFile.url = uploaded[0].url;
  uploadFile.status = 'success';
  uploadFile.progress = 100;
  updateModels();
}

// Upload at once: stage as pending media, or store in the file manager
async function uploadFileToServer(uploadFile: UploadFile) {
  if (!uploadFile.file || disposed) return;

  const controller = new AbortController();
  uploadController = controller;
  uploadFile.status = 'uploading';
  uploadFile.progress = 0;
  uploadFile.error = undefined;
  let failureMessage = trans('forms.image_upload.failed');

  try {
    if (!isMedia.value) {
      await storeInFileManager(uploadFile as UploadFile & { file: File });
      return;
    }

    const formData = new FormData();
    formData.append('image', uploadFile.file);

    const result = await apiRequest<ImageData>(route('api.v1.admin.pendingUploads.store'), {
      method: 'POST',
      signal: controller.signal,
      body: formData,
    });

    if (disposed || controller.signal.aborted) return;
    if (result.status === 419) throw new SessionExpiredError();
    if (!result.ok || !result.data) {
      if (result.status !== 0) failureMessage = result.message ?? failureMessage;
      throw new Error(failureMessage);
    }

    const staged = result.data;
    stagedImages.set(uploadFile.id, { ...staged, focal_point: currentFocalPoint.value });

    uploadFile.url = staged.url;
    uploadFile.status = 'success';
    uploadFile.progress = 100;

    updateModels();
  } catch (error) {
    if (disposed || controller.signal.aborted) return;
    uploadFile.status = 'error';
    uploadFile.error = failureMessage;
    if (!(error instanceof SessionExpiredError)) toast.error(uploadFile.error);
  } finally {
    if (uploadController === controller) uploadController = null;
  }
}

async function retryUpload(uploadFile: UploadFile) {
  if (isBusy.value || disposed) return;
  isBusy.value = true;
  try {
    await uploadFileToServer(uploadFile);
  } finally {
    isBusy.value = false;
  }
}

// Update v-model values
function updateModels() {
  if (isSingle.value) {
    if (uploadsAtOnce.value && localFiles.value[0] && localFiles.value[0].status !== 'success')
      return;
    // Single file mode
    const currentFile = localFiles.value.find((f) => f.file);
    file.value = currentFile?.file ?? null;
    emit('update:file', file.value);

    if (props.mode === 'file') {
      url.value = localFiles.value[0]?.url ?? null;
    } else if (isMedia.value) {
      const current = localFiles.value[0];

      if (!current) {
        image.value = null;
      } else if (stagedImages.has(current.id)) {
        image.value = stagedImages.get(current.id) ?? null;
      }
    }
  } else {
    // Multiple files mode - use emit directly instead of defineModel for arrays (reactivity issues)
    const filesWithFile = localFiles.value.filter((f) => f.file);
    const newFilesArray = filesWithFile.map((f) => f.file!);
    emit('update:files', newFilesArray);

    if (isMedia.value) {
      urls.value = localFiles.value
        .filter((f) => f.status === 'success' && f.url)
        .map((f) => f.url!);
      emit('update:urls', urls.value);
    }
  }
}

// Handle file removal
function handleRemove(removedFile: UploadFile) {
  if (isBusy.value) return;
  // Check if this is an existing file
  if (removedFile.id.startsWith('existing-')) {
    const existingId = removedFile.id.replace('existing-', '');
    const existingItem = props.existingUrls.find((e) => String(e.id) === existingId);
    if (existingItem) {
      emit('remove:existing', existingItem);
    } else if (isSingle.value) {
      emit('remove:existing', { id: existingId, url: removedFile.url || '' });
    }
  }

  localFiles.value = localFiles.value.filter((f) => f.id !== removedFile.id);
  // Upload keeps its own list; a stale one brings the photo back with the next file added.
  uploadRef.value?.setFiles([...localFiles.value]);
  updateModels();
}

// Open cropper modal
function openCropper(uploadFile: UploadFile) {
  if (isBusy.value || !props.cropper || !uploadFile.url) return;

  cropperImageUrl.value = uploadFile.url;
  cropperFileId.value = uploadFile.id;
  showCropperModal.value = true;
}

// Handle crop finish
async function handleCropFinish(data: { dataUrl: string; blob: Blob }) {
  if (isBusy.value || disposed) return;
  showCropperModal.value = false;
  const uploadFile = localFiles.value.find((f) => f.id === cropperFileId.value);
  if (!uploadFile) return;

  const fileType = data.blob.type || 'image/webp';
  const extension =
    fileType === 'image/png' ? '.png' : fileType === 'image/jpeg' ? '.jpg' : '.webp';
  const croppedFile = new File([data.blob], uploadFile.name.replace(/\.[^.]+$/, extension), {
    type: fileType,
  });

  try {
    await runFilePipeline([
      {
        uploadFile,
        sourceFile: croppedFile,
        // Default crop output has already been encoded at the target quality.
        compress: typeof props.compress === 'object',
        apply: async (processed) => {
          uploadFile.url =
            processed === croppedFile
              ? data.dataUrl
              : await new Promise<string>((resolve, reject) => {
                  const reader = new FileReader();
                  reader.onload = () => resolve(String(reader.result));
                  reader.onerror = () => reject(reader.error);
                  reader.readAsDataURL(processed);
                });
          uploadFile.name = processed.name;
        },
      },
    ]);
  } finally {
    cropperImageUrl.value = null;
    cropperFileId.value = null;
  }
}

function handleCropCancel() {
  showCropperModal.value = false;
  cropperImageUrl.value = null;
  cropperFileId.value = null;
}

// Check if we have displayable content
const hasContent = computed(() => localFiles.value.length > 0);
const previewUrl = computed(() => localFiles.value[0]?.url ?? null);
const isNewFile = computed(() => !!localFiles.value[0]?.file);
const canUpload = computed(() => localFiles.value.length < props.max);
</script>
