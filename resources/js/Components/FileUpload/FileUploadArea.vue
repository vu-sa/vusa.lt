<template>
  <div class="space-y-4">
    <!-- eslint-disable-next-line vuejs-accessibility/no-static-element-interactions -- dropping is extra; the file input inside takes keyboard and click -->
    <div
      :class="[
        'relative rounded-lg border-2 border-dashed p-8 text-center transition-colors',
        isDragOver
          ? 'border-brand bg-brand/5'
          : 'border-muted-foreground hover:border-brand hover:bg-muted/50',
      ]"
      @drop="handleDrop"
      @dragover.prevent
      @dragenter.prevent
    >
      <input
        ref="fileInput"
        type="file"
        multiple
        class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
        :accept="acceptString"
        aria-label="Įkelk failus"
        @change="handleFileSelect"
      />

      <div class="flex flex-col items-center gap-3">
        <IFluentCloudArrowUp24Regular class="h-12 w-12 text-muted-foreground" />
        <div>
          <p class="text-base font-medium text-foreground">Įkelk failus</p>
          <p class="mt-1 text-sm text-muted-foreground">
            Vilk failus čia arba <span class="font-medium text-brand">spustelėk pasirinkimui</span>
          </p>
          <div class="mt-2 space-y-1">
            <p class="text-xs text-muted-foreground">
              <span class="font-medium">Palaikomi formatai:</span> {{ formattedExtensions }}
            </p>
            <p class="text-xs text-muted-foreground">
              <span class="font-medium">Maksimalus dydis:</span>
              {{ allowedTypes?.maxSizeMB || maxSizeMB }}MB per failą
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- Selected Files List -->
    <div v-if="selectedFiles.length > 0" class="space-y-3">
      <div class="flex items-center justify-between">
        <p class="text-sm font-medium text-foreground">
          Pasirinkti failai ({{ selectedFiles.length }})
        </p>
        <Button variant="outline" size="sm" @click="clearFiles">
          <IFluentDismiss24Regular class="mr-1 h-4 w-4" />
          Išvalyti
        </Button>
      </div>

      <div class="max-h-48 space-y-2 overflow-y-auto">
        <div
          v-for="(file, index) in selectedFiles"
          :key="index"
          class="flex items-center gap-3 u-inset border border-border p-3"
        >
          <component
            :is="getFileIcon(file.name)"
            class="h-8 w-8 flex-shrink-0 text-muted-foreground"
          />
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-foreground">
              {{ file.name }}
            </p>
            <p class="text-xs text-muted-foreground">
              {{ formatFileSize(file.size) }}
            </p>
          </div>
          <Button
            variant="ghost"
            size="sm"
            :aria-label="`${$t('common.remove')}: ${file.name}`"
            class="h-8 w-8 p-0 text-muted-foreground hover:text-destructive"
            @click="removeFile(index)"
          >
            <IFluentDelete24Regular class="h-4 w-4" />
          </Button>
        </div>
      </div>

      <!-- Upload Button -->
      <div class="flex items-center justify-end pt-2">
        <Button
          :disabled="loading || selectedFiles.length === 0"
          class="min-w-24"
          @click="uploadFiles"
        >
          <div v-if="loading" class="flex items-center gap-2">
            <div
              class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent"
            />
            Įkeliama...
          </div>
          <div v-else class="flex items-center gap-2">
            <IFluentCloudArrowUp24Regular class="h-4 w-4" />
            Įkelti
          </div>
        </Button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ref, onMounted, computed } from 'vue';

import { Button } from '@/Components/ui/button';
import { apiRequest } from '@/Composables/apiRequest';
import { formatFileSize, getFileIcon } from '@/Utils/fileIcons';

interface AllowedFileTypes {
  extensions: string[];
  accept: string;
  maxSizeMB: number;
}

interface FileUploadProps {
  accept?: string;
  maxSizeMB?: number;
  loading?: boolean;
  // When true, use provided accept/extensions instead of server-allowed types
  forceAccept?: boolean;
  // Optional filtered extensions to display/validate (e.g., only images)
  extensions?: string[];
}

const props = withDefaults(defineProps<FileUploadProps>(), {
  accept: '*',
  maxSizeMB: 50,
  loading: false,
  forceAccept: false,
});

const emit = defineEmits<{
  upload: [files: File[]];
  'files-selected': [files: File[]];
}>();

const fileInput = ref<HTMLInputElement | null>(null);
const selectedFiles = ref<File[]>([]);
const isDragOver = ref(false);
const allowedTypes = ref<AllowedFileTypes | null>(null);
const loadingAllowedTypes = ref(false);

// Computed accept string for file input
const acceptString = computed(() => {
  // If forcing accept, always use provided accept string
  if (props.forceAccept && props.accept) {
    return props.accept;
  }
  if (allowedTypes.value) {
    return allowedTypes.value.accept;
  }
  return props.accept;
});

// Computed formatted extensions for display
const formattedExtensions = computed(() => {
  if (props.forceAccept && props.extensions && props.extensions.length > 0) {
    return props.extensions.join(', ').toUpperCase();
  }
  if (loadingAllowedTypes.value) {
    return $t('common.loading');
  }
  if (allowedTypes.value) {
    return (allowedTypes.value.extensions ?? []).join(', ').toUpperCase();
  }
  return 'Visi formatai';
});

onMounted(async () => {
  if (props.forceAccept) return;

  loadingAllowedTypes.value = true;
  try {
    const result = await apiRequest<AllowedFileTypes>(route('api.v1.admin.files.allowedTypes'));
    if (!result.ok || result.body === null) {
      console.warn('Could not fetch allowed file types:', result);
      return;
    }
    if (result.data && Array.isArray(result.data.extensions)) {
      allowedTypes.value = result.data;
    }
  } catch (error) {
    console.warn('Could not fetch allowed file types:', error);
  } finally {
    loadingAllowedTypes.value = false;
  }
});

function handleDrop(event: DragEvent) {
  event.preventDefault();
  isDragOver.value = false;

  const files = Array.from(event.dataTransfer?.files || []);
  addFiles(files);
}

function handleFileSelect(event: Event) {
  const input = event.target as HTMLInputElement;
  const files = Array.from(input.files || []);
  addFiles(files);
}

function addFiles(files: File[]) {
  const validFiles = files.filter((file) => {
    // Check file size
    const maxSize = allowedTypes.value?.maxSizeMB || props.maxSizeMB;
    if (file.size > maxSize * 1024 * 1024) {
      console.warn(`File ${file.name} is too large (max ${maxSize}MB)`);
      return false;
    }

    // Resolve allowed extensions: custom filter or server-provided
    const allowedExts =
      props.forceAccept && props.extensions?.length
        ? props.extensions.map((e) => e.toLowerCase())
        : allowedTypes.value?.extensions || undefined;

    if (allowedExts) {
      const fileExtension = file.name.split('.').pop()?.toLowerCase();
      if (!fileExtension || !allowedExts.includes(fileExtension)) {
        console.warn(`File type ${fileExtension} is not allowed`);
        return false;
      }
    }

    return true;
  });

  selectedFiles.value = [...selectedFiles.value, ...validFiles];
  emit('files-selected', selectedFiles.value);
}

function removeFile(index: number) {
  selectedFiles.value.splice(index, 1);
  emit('files-selected', selectedFiles.value);
}

function clearFiles() {
  selectedFiles.value = [];
  if (fileInput.value) {
    fileInput.value.value = '';
  }
  emit('files-selected', []);
}

function uploadFiles() {
  if (selectedFiles.value.length > 0) {
    emit('upload', selectedFiles.value);
  }
}

// Expose method to clear files externally
defineExpose({
  clearFiles,
});
</script>
