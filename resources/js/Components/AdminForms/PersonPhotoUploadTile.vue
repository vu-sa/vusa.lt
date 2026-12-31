<template>
  <button
    type="button"
    class="flex aspect-[4/3] w-full flex-col items-center justify-center gap-1.5 rounded-md border border-dashed border-muted-foreground/50 p-1 text-center text-xs font-medium text-muted-foreground transition-colors hover:border-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
    :disabled="uploading"
    :aria-busy="uploading"
    @click="fileInput?.click()"
    @dragover.prevent
    @drop.prevent="pick($event.dataTransfer?.files)"
  >
    <Loader2 v-if="uploading" class="size-5 motion-safe:animate-spin" aria-hidden="true" />
    <ImagePlus v-else class="size-5" aria-hidden="true" />
    {{ $t(uploading ? 'forms.image_upload.uploading' : 'person_photos.add') }}
    <input
      ref="fileInput"
      type="file"
      class="hidden"
      :accept="PERSON_PHOTO_TYPES"
      :aria-label="$t('person_photos.add')"
      data-testid="person-photo-file"
      @click.stop
      @change="picked"
    />
  </button>
</template>

<script setup lang="ts">
import { ImagePlus, Loader2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { useTemplateRef } from 'vue';

import { PERSON_PHOTO_TYPES } from '@/Composables/usePersonPhotos';

defineProps<{ uploading: boolean }>();

const emit = defineEmits<{ pick: [file: File] }>();

const fileInput = useTemplateRef<HTMLInputElement>('fileInput');

const pick = (files: FileList | null | undefined) => {
  const file = files?.[0];
  if (file) emit('pick', file);
};

const picked = (event: Event) => {
  const input = event.target as HTMLInputElement;
  pick(input.files);
  input.value = '';
};
</script>
