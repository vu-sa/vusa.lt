<template>
  <ImageGalleryField
    id="images"
    v-model:files="files"
    :label="$t('Galerijos nuotraukos')"
    :hint="
      $t(
        'Gali pasirinkti kelias nuotraukas iš karto (iki :max). Jos rodomos renginio galerijoje.',
        { max: String(MAX_IMAGES) },
      )
    "
    :existing
    :max="MAX_IMAGES"
    :read-only
    :compress="false"
    @remove:existing="removeExisting"
  />
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import ImageGalleryField from '../ImageGalleryField.vue';

interface ExistingImage {
  id: string | number;
  url: string;
  name: string;
}

/** An event's gallery: new files go out with the form, saved ones are removed right away. */
const props = defineProps<{
  calendarId?: string | number | null;
  images?: Record<string, unknown>[] | null;
  readOnly?: boolean;
}>();

const MAX_IMAGES = 20;

const files = defineModel<File[]>('files', { default: () => [] });

const existing = ref<ExistingImage[]>(
  (props.images ?? []).map((image) => ({
    id: image.id as string | number,
    url: (image.url ?? image.original_url ?? '') as string,
    name: (image.name ?? 'image.jpg') as string,
  })),
);

function removeExisting(image: { id: string | number }): void {
  if (props.readOnly || !props.calendarId) return;

  router.post(
    route('calendar.destroyMedia', { calendar: props.calendarId, media: image.id }),
    {},
    {
      preserveScroll: true,
      onSuccess: () => {
        existing.value = existing.value.filter((candidate) => candidate.id !== image.id);
      },
    },
  );
}
</script>
