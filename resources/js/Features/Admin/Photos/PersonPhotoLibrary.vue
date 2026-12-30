<template>
  <FormSection :title="$t('person_photos.title')">
    <div class="@container">
      <ul class="grid grid-cols-2 gap-3 @lg:grid-cols-3 @lg:gap-4">
        <li v-for="place in places" :key="place.key" class="flex min-w-0">
          <button
            type="button"
            :class="[PANEL_CLASS, interactiveCardClass, 'flex w-full min-w-0 flex-col text-left']"
            :data-testid="`photo-place-${place.key}`"
            @click="edit(place)"
          >
            <span
              class="flex aspect-[4/3] w-full shrink-0 items-center justify-center overflow-hidden border-b border-border bg-(--inset) text-muted-foreground"
            >
              <img
                v-if="place.image ?? place.fallback"
                :src="(place.image ?? place.fallback)!.thumb"
                alt=""
                :class="['size-full object-cover', !place.image && 'opacity-50']"
                :style="{
                  objectPosition: (place.image ?? place.fallback)!.focal_point ?? '50% 30%',
                }"
              />
              <UserRound v-else class="size-8" aria-hidden="true" />
            </span>
            <span class="flex flex-1 flex-col p-3">
              <span
                class="line-clamp-2 text-sm font-semibold text-foreground"
                :title="place.title"
                >{{ place.title }}</span
              >
              <span
                v-if="place.sub"
                class="line-clamp-1 text-xs text-muted-foreground"
                :title="place.sub"
                >{{ place.sub }}</span
              >
              <span class="mt-auto pt-2 text-sm font-medium text-muted-foreground">
                {{ $t('common.change') }}
              </span>
            </span>
          </button>
        </li>
      </ul>
    </div>

    <PersonPhotoPicker
      v-if="editing"
      :key="editing.key"
      v-model:open="open"
      :title="editing.title"
      :description="editing.sub ?? undefined"
      :user-id
      :image="editing.image"
      :clear-label="editing.clearLabel"
      store-uploads
      :processing="form.processing"
      :error="Object.values(form.errors)[0]"
      @select="save"
    />
  </FormSection>
</template>

<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { UserRound } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import PersonPhotoPicker from '@/Components/AdminForms/PersonPhotoPicker.vue';
import { FormSection } from '@/Components/Patterns';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { deletedPersonPhoto } from '@/Composables/usePersonPhotos';
import type { ImageData, PhotoTerm } from '@/Types/media';
import { interactiveCardClass } from '@/Utils/interactiveCard';

/** One place that shows a photo of the person. */
interface PhotoPlace {
  key: string;
  title: string;
  sub: string | null;
  image: ImageData | null;
  /** Shown faded while the place has no photo of its own. */
  fallback: ImageData | null;
  clearLabel: string;
  field: 'profile_photo_media' | 'photo_media' | 'curator_lead_photo_media';
  url: string;
}

const props = defineProps<{
  userId: string;
  profilePhoto: ImageData | null;
  terms: PhotoTerm[];
}>();

const places = computed<PhotoPlace[]>(() => [
  {
    key: 'profile',
    title: $t('person_photos.in_profile'),
    sub: null,
    image: props.profilePhoto,
    fallback: null,
    clearLabel: $t('person_photos.no_photo'),
    field: 'profile_photo_media',
    url: route('profile.photo.update'),
  },
  ...props.terms.flatMap((term): PhotoPlace[] => {
    const url = route('profile.terms.photos.update', { dutiable: term.id });
    const usual: PhotoPlace = {
      key: term.id,
      title: term.duty_name,
      sub: term.institution_name,
      image: term.photo_media,
      fallback: props.profilePhoto,
      clearLabel: $t('person_photos.use_profile'),
      field: 'photo_media',
      url,
    };
    if (!term.takes_curator_lead_photo) return [usual];

    return [
      usual,
      {
        ...usual,
        key: `${term.id}-lead`,
        sub: $t('person_photos.curator_lead_photo'),
        image: term.curator_lead_photo_media,
        fallback: term.photo_media ?? props.profilePhoto,
        clearLabel: $t('person_photos.use_usual'),
        field: 'curator_lead_photo_media',
      },
    ];
  }),
]);

const open = ref(false);
const editingKey = ref<string | null>(null);
const editing = computed(() => places.value.find((place) => place.key === editingKey.value));

const form = useForm({ photo: null as ImageData | null });

const edit = (place: PhotoPlace) => {
  form.clearErrors();
  editingKey.value = place.key;
  open.value = true;
};

const save = (photo: ImageData | null) => {
  const place = editing.value;
  if (!place) return;

  form.photo = photo;
  form
    .transform(({ photo: chosen }) => ({ [place.field]: chosen }))
    .patch(place.url, {
      preserveScroll: true,
      onSuccess: () => {
        open.value = false;
      },
    });
};

watch(deletedPersonPhoto, () => router.reload({ only: ['user', 'photoTerms'] }));
</script>
