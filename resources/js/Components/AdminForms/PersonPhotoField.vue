<template>
  <div class="flex flex-wrap items-center gap-3" data-slot="person-photo-field">
    <span
      class="flex aspect-[4/3] w-28 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border bg-(--inset) text-muted-foreground"
    >
      <img
        v-if="image"
        :src="image.thumb"
        :alt="$t('files.ui.preview')"
        class="size-full object-cover"
        :style="{ objectPosition: image.focal_point ?? '50% 30%' }"
      />
      <UserRound v-else class="size-6" aria-hidden="true" />
    </span>
    <Button type="button" variant="outline" class="u-touch" @click="open = true">
      <Images class="size-4" aria-hidden="true" />
      {{ $t(image ? 'person_photos.change' : 'person_photos.choose') }}
    </Button>

    <PersonPhotoPicker
      v-model:open="open"
      :title="title ?? $t('person_photos.photo')"
      :user-id="userId ?? null"
      :image
      :clear-label="clearLabel ?? $t('person_photos.no_photo')"
      @select="choose"
    />
  </div>
</template>

<script setup lang="ts">
import { Images, UserRound } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import PersonPhotoPicker from '@/Components/AdminForms/PersonPhotoPicker.vue';
import { Button } from '@/Components/ui/button';
import { deletedPersonPhoto } from '@/Composables/usePersonPhotos';
import type { ImageData } from '@/Types/media';

defineProps<{
  /** Whose photos to offer; without one (a person being created) only an upload is possible. */
  userId?: string | null;
  title?: string;
  /** What choosing no photo means here; „Be nuotraukos“ by default. */
  clearLabel?: string;
}>();

const image = defineModel<ImageData | null>('image', { default: null });
const open = ref(false);

const choose = (photo: ImageData | null) => {
  image.value = photo;
  open.value = false;
};

// A deleted photo still held by the unsaved form would be refused on save.
watch(deletedPersonPhoto, (id) => {
  if (id !== null && image.value?.id === id) image.value = null;
});
</script>
