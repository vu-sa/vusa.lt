<template>
  <div class="@container space-y-3" data-slot="person-photo-field">
    <!-- ImageUpload keeps its own copy of the shown file, so a picked photo needs a fresh one. -->
    <ImageUpload
      :key="picks"
      :image
      mode="media"
      cropper
      :focal-point="mayEdit"
      preview-aspect="4/3"
      :full-width
      @update:image="setFromUpload"
    >
      <template #actions>
        <Button
          v-if="choices.length > 0"
          type="button"
          variant="outline"
          size="sm"
          class="u-touch"
          :aria-expanded="choosing"
          :aria-controls="listId"
          @click="choosing = !choosing"
        >
          <Images class="mr-1.5 size-4" aria-hidden="true" />
          {{ $t('person_photos.choose') }}
        </Button>
      </template>
    </ImageUpload>

    <ul
      v-if="choosing && choices.length > 0"
      :id="listId"
      class="grid grid-cols-2 gap-2 @md:grid-cols-3"
      data-testid="person-photo-choices"
    >
      <li v-for="photo in choices" :key="photo.id ?? photo.url">
        <button
          type="button"
          class="block w-full overflow-hidden rounded-md border border-border transition-colors hover:border-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          :aria-label="choiceLabel(photo)"
          @click="choose(photo)"
        >
          <img
            :src="photo.thumb"
            alt=""
            loading="lazy"
            class="aspect-[4/3] w-full object-cover"
            :style="{ objectPosition: photo.focal_point ?? '50% 30%' }"
          />
        </button>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { Images } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, useId, watch } from 'vue';

import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import { Button } from '@/Components/ui/button';
import { photoUseLabels, usePersonPhotos } from '@/Composables/usePersonPhotos';
import type { ImageData, PersonPhoto } from '@/Types/media';

const props = defineProps<{
  /** Whose photos to offer; without one (a person being created) only an upload is possible. */
  userId?: string | null;
  fullWidth?: boolean;
}>();

const image = defineModel<ImageData | null>('image', { default: null });

const listId = useId();
const picks = ref(0);
const choosing = ref(false);

const { photos } = usePersonPhotos(() => props.userId ?? null);

let clearedByUpload = false;
const setFromUpload = (value: ImageData | null) => {
  clearedByUpload = value === null;
  image.value = value;
};

// Cleared from outside (another person picked, the photo deleted): stop showing the old one.
watch(image, (value) => {
  if (value === null && !clearedByUpload) picks.value++;
  clearedByUpload = false;
});

const choices = computed(() => photos.value.filter((photo) => photo.id !== image.value?.id));
const mayEdit = computed(
  () => photos.value.find((photo) => photo.id === image.value?.id)?.can_edit ?? true,
);

const choiceLabel = (photo: PersonPhoto) =>
  [$t('person_photos.choose_one'), ...photoUseLabels(photo)].join(' · ');

const choose = (photo: PersonPhoto) => {
  const { uses: _uses, can_edit: _canEdit, can_delete: _canDelete, ...data } = photo;
  image.value = data;
  picks.value++;
  choosing.value = false;
};
</script>
