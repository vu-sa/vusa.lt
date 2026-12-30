<template>
  <FormSection :title="$t('person_photos.title')">
    <div class="@container">
      <ul class="grid grid-cols-3 gap-2 @lg:grid-cols-4 @lg:gap-3">
        <li v-for="photo in photos" :key="photo.id!">
          <button
            type="button"
            class="group relative block w-full overflow-hidden rounded-md border border-border transition-colors hover:border-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
            :aria-label="photoLabel(photo)"
            data-testid="library-photo"
            @click="edit(photo)"
          >
            <img
              :src="photo.thumb"
              alt=""
              loading="lazy"
              class="aspect-[4/3] w-full object-cover"
              :style="{ objectPosition: photo.focal_point ?? '50% 30%' }"
            />
            <span
              v-if="isProfile(photo) || dutyCount(photo) > 0"
              class="absolute right-1.5 bottom-1.5 flex items-center gap-1.5 rounded-md border border-border bg-card px-1.5 py-1 text-xs font-semibold text-foreground tabular-nums"
              aria-hidden="true"
            >
              <UserRound v-if="isProfile(photo)" class="size-3.5" />
              <span v-if="dutyCount(photo) > 0" class="flex items-center gap-1">
                <DutyIcon class="size-3.5" />
                {{ dutyCount(photo) }}
              </span>
            </span>
          </button>
        </li>
        <template v-if="loading && photos.length === 0">
          <li v-for="index in 2" :key="`skeleton-${index}`" aria-hidden="true">
            <Skeleton class="aspect-[4/3] w-full rounded-md" />
          </li>
        </template>
        <li>
          <PersonPhotoUploadTile :uploading @pick="add($event)" />
        </li>
      </ul>
    </div>

    <PersonPhotoPlaces
      v-if="editing"
      :key="editing.opening"
      v-model:open="open"
      :user-id
      :photo="editing.photo"
      :places
      :preselect="editing.preselect"
      :uploading
      @crop="add($event.file, $event.places)"
      @saved="refresh"
      @deleted="reload"
    />
  </FormSection>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { UserRound } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, shallowRef } from 'vue';

import PersonPhotoUploadTile from '@/Components/AdminForms/PersonPhotoUploadTile.vue';
import { DutyIcon } from '@/Components/icons';
import { FormSection } from '@/Components/Patterns';
import { Skeleton } from '@/Components/ui/skeleton';
import { apiRequest } from '@/Composables/apiRequest';
import { stagePersonPhoto, usePersonPhotos } from '@/Composables/usePersonPhotos';
import type { ImageData, PersonPhoto, PhotoTerm } from '@/Types/media';

import PersonPhotoPlaces from './PersonPhotoPlaces.vue';
import { currentChoices, photoPlaces, shownPhoto } from './photoPlaces';

const props = defineProps<{
  userId: string;
  profilePhoto: ImageData | null;
  terms: PhotoTerm[];
}>();

const { photos, loading, refresh } = usePersonPhotos(() => props.userId);

const places = computed(() => photoPlaces(props.profilePhoto, props.terms));

const isProfile = (photo: PersonPhoto) => props.profilePhoto?.id === photo.id;

/** Duties a visitor sees this photo with, also when they only follow the profile. */
const dutyCount = (photo: PersonPhoto) => {
  const choices = currentChoices(places.value);

  return new Set(
    places.value.flatMap((place) =>
      place.term && shownPhoto(places.value, choices, place.key) === photo.id
        ? [place.term.id]
        : [],
    ),
  ).size;
};

const photoLabel = (photo: PersonPhoto) => {
  const duties = dutyCount(photo);
  const uses = [
    isProfile(photo) && $t('person_photos.in_profile'),
    duties > 0 && $tChoice('responsibilities.index.duties', duties, { count: String(duties) }),
  ].filter(Boolean);

  return [
    $t('person_photos.photo'),
    ...(uses.length > 0 ? uses : [$t('person_photos.unused')]),
  ].join(' · ');
};

const open = ref(false);
const editing = shallowRef<{ photo: PersonPhoto; preselect: string[]; opening: number } | null>(
  null,
);

const edit = (photo: PersonPhoto, preselect: string[] = []) => {
  // Each opening starts from what is saved now.
  editing.value = { photo, preselect, opening: (editing.value?.opening ?? 0) + 1 };
  open.value = true;
};

const uploading = ref(false);

/** Stores a new photo and asks where to show it; a crop starts with the places of its original. */
const add = async (file: File, preselect?: string[]) => {
  if (uploading.value) return;
  const isCrop = preselect !== undefined;

  uploading.value = true;
  try {
    const image = await stagePersonPhoto(file);
    if (!image || (isCrop && !open.value)) return;

    const stored = await apiRequest<PersonPhoto>(
      route('api.v1.admin.users.photos.store', { user: props.userId }),
      { method: 'POST', body: { photo_media: { id: image.id } }, showErrorToast: true },
    );
    if (!stored.ok || !stored.data) return;
    await refresh();
    edit(stored.data, preselect ?? (props.profilePhoto ? [] : ['profile']));
  } finally {
    uploading.value = false;
  }
};

const reload = () => {
  void refresh();
  router.reload({ only: ['user', 'photoTerms'] });
};
</script>
