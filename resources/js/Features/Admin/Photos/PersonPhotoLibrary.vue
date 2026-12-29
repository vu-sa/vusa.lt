<template>
  <FormSection :title="$t('person_photos.title')">
    <CollectionRowList
      v-if="terms.length > 0"
      :items="terms"
      frame="panel"
      :item-key="(term) => term.id"
    >
      <template #default="{ item: term }">
        <button
          type="button"
          :class="cn(ROW_LINK_CLASS, 'w-full items-center gap-3 text-left')"
          @click="editTerm(term)"
        >
          <span
            class="flex aspect-[4/3] w-14 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border bg-(--inset) text-muted-foreground"
          >
            <img
              v-if="termPhoto(term) ?? profilePhoto"
              :src="(termPhoto(term) ?? profilePhoto)!.thumb"
              alt=""
              class="size-full object-cover"
            />
            <UserRound v-else class="size-4" aria-hidden="true" />
          </span>
          <span class="min-w-0 flex-1">
            <span :class="[ROW_TITLE_CLASS, 'block']">{{ term.duty_name }}</span>
            <span :class="[ROW_SUB_CLASS, 'block']">{{ term.institution_name }}</span>
          </span>
          <Pencil class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
          <span class="sr-only">{{ $t('person_photos.change') }}</span>
        </button>
      </template>
    </CollectionRowList>

    <div class="@container">
      <ul class="grid grid-cols-2 gap-3 @lg:grid-cols-3" data-testid="photo-library">
        <li
          v-for="photo in photos"
          :key="photo.id ?? photo.url"
          class="overflow-hidden rounded-md border border-border"
        >
          <div class="relative">
            <img
              :src="photo.thumb"
              :alt="photo.alt ?? ''"
              loading="lazy"
              class="aspect-[4/3] w-full object-cover"
              :style="{ objectPosition: photo.focal_point ?? '50% 30%' }"
            />
            <Button
              v-if="photo.can_delete"
              type="button"
              variant="outline"
              size="icon-sm"
              class="absolute top-2 right-2 bg-background text-destructive hover:text-destructive pointer-coarse:size-11"
              :aria-label="$t('common.delete')"
              :title="$t('common.delete')"
              @click="deleting = photo"
            >
              <Trash2 class="size-4" aria-hidden="true" />
            </Button>
          </div>
          <p v-if="photo.uses.length > 0" class="px-2.5 py-2 text-xs text-muted-foreground">
            {{ photoUseLabels(photo).join(' · ') }}
          </p>
        </li>
      </ul>
    </div>

    <ImageUpload v-if="adding" mode="media" cropper preview-aspect="4/3" @update:image="addPhoto" />
    <FillActionButton v-else :label="$t('person_photos.add')" @click="adding = true" />

    <SheetForm
      :open="editing !== null"
      :title="editing?.duty_name ?? ''"
      :description="editing?.institution_name ?? undefined"
      :processing="form.processing"
      :dirty="form.isDirty"
      @update:open="!$event && (editing = null)"
      @submit="saveTerm"
    >
      <template v-if="editing">
        <FormFieldWrapper
          id="term-photo"
          :label="$t('person_photos.photo')"
          :hint="$t('person_photos.photo_hint')"
          :error="form.errors.photo_media ?? form.errors['photo_media.id' as 'photo_media']"
        >
          <PersonPhotoField v-model:image="form.photo_media" :user-id />
        </FormFieldWrapper>
        <FormFieldWrapper
          v-if="editing.takes_curators_photo"
          id="term-curators-photo"
          :label="$t('person_photos.curators_photo')"
          :hint="$t('person_photos.curators_photo_hint')"
          :error="
            form.errors.curators_photo_media ??
            form.errors['curators_photo_media.id' as 'curators_photo_media']
          "
        >
          <PersonPhotoField v-model:image="form.curators_photo_media" :user-id />
        </FormFieldWrapper>
      </template>
    </SheetForm>

    <ConfirmDialog
      :open="deleting !== null"
      :title="$t('person_photos.delete_title')"
      :description="deleteConsequence"
      :confirm-label="$t('common.delete')"
      :confirm-disabled="deletePending"
      destructive
      @update:open="!$event && (deleting = null)"
      @confirm="deletePhoto"
    />
  </FormSection>
</template>

<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2, UserRound } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import PersonPhotoField from '@/Components/AdminForms/PersonPhotoField.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import { FillActionButton, FormSection } from '@/Components/Patterns';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import { Button } from '@/Components/ui/button';
import { apiRequest } from '@/Composables/apiRequest';
import {
  photoUseLabels,
  refreshPersonPhotos,
  usePersonPhotos,
} from '@/Composables/usePersonPhotos';
import {
  imageFromCachedUrl,
  type ImageData,
  type PersonPhoto,
  type PhotoTerm,
} from '@/Types/media';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{
  userId: string;
  /** The saved profile photo, shown for duties without their own. */
  profilePhoto: ImageData | null;
  terms: PhotoTerm[];
}>();

const emit = defineEmits<{ deleted: [id: number] }>();

const { photos } = usePersonPhotos(() => props.userId);

const editing = ref<PhotoTerm | null>(null);
const form = useForm({
  photo_media: null as ImageData | null,
  curators_photo_media: null as ImageData | null,
});

/** Older photos exist only as a cached URL; without it a save would clear them. */
const termPhoto = (term: PhotoTerm) =>
  term.photo_media ?? imageFromCachedUrl(term.additional_photo, term.additional_photo_focal_point);

const editTerm = (term: PhotoTerm) => {
  form.defaults({
    photo_media: termPhoto(term),
    curators_photo_media: term.curators_photo_media,
  });
  form.reset();
  form.clearErrors();
  editing.value = term;
};

const saveTerm = () => {
  const term = editing.value;
  if (!term) return;

  form
    .transform(({ photo_media, curators_photo_media }) => ({
      photo_media,
      ...(term.takes_curators_photo ? { curators_photo_media } : {}),
    }))
    .patch(route('profile.terms.photos.update', { dutiable: term.id }), {
      preserveScroll: true,
      onSuccess: () => {
        editing.value = null;
        refreshPersonPhotos();
      },
    });
};

const adding = ref(false);

const addPhoto = async (image: ImageData | null) => {
  if (!image?.id) return;

  const result = await apiRequest(
    route('api.v1.admin.users.photos.store', { user: props.userId }),
    { method: 'POST', body: { photo_media: image }, showErrorToast: true },
  );

  if (result.ok) {
    adding.value = false;
    refreshPersonPhotos();
  }
};

const deleting = ref<PersonPhoto | null>(null);
const deletePending = ref(false);

const deleteConsequence = computed(() => {
  const uses = deleting.value?.uses ?? [];
  const duties = [
    ...new Set(uses.flatMap((use) => (use.slot !== 'profile' ? (use.label ?? []) : []))),
  ];

  return (
    [
      uses.some((use) => use.slot === 'profile') && $t('person_photos.delete_profile'),
      duties.length > 0 && $t('person_photos.delete_duties', { duties: duties.join(', ') }),
    ]
      .filter(Boolean)
      .join(' ') || undefined
  );
});

const deletePhoto = async () => {
  const id = deleting.value?.id;
  if (!id) return;

  deletePending.value = true;
  const result = await apiRequest(
    route('api.v1.admin.users.photos.destroy', { user: props.userId, media: id }),
    { method: 'DELETE', showErrorToast: true },
  );
  deletePending.value = false;

  if (result.ok) {
    deleting.value = null;
    emit('deleted', id);
    router.reload({ only: ['user', 'photoTerms'] });
    refreshPersonPhotos();
  }
};
</script>
