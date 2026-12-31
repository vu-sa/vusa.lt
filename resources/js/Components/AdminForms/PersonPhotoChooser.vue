<template>
  <div class="flex min-h-0 flex-1 flex-col" data-slot="person-photo-chooser">
    <ImageCropper
      v-if="view === 'crop' && selected"
      :src="selected.url"
      embedded
      class="min-h-0 flex-1 overflow-y-auto"
      @crop="uploadCrop"
      @cancel="view = 'photos'"
    />

    <template v-else>
      <div class="@container min-h-0 flex-1 overflow-y-auto px-4 py-5 sm:px-6">
        <div v-if="view === 'focal' && selected" class="mx-auto max-w-md space-y-3">
          <FocalPointPicker
            :image-url="selected.url"
            :model-value="focalDraft"
            @update:model-value="focalDraft = $event"
          />
          <p v-if="selected.uses.length > 0" class="text-xs text-muted-foreground">
            {{ $t('person_photos.focal_shared') }}
          </p>
        </div>

        <ul v-else class="grid grid-cols-3 gap-2 @md:grid-cols-4 @md:gap-3">
          <li>
            <PersonPhotoUploadTile :uploading @pick="upload" />
          </li>

          <template v-if="loading && photos.length === 0">
            <li v-for="index in 3" :key="`skeleton-${index}`" aria-hidden="true">
              <Skeleton class="aspect-[4/3] w-full rounded-md" />
            </li>
          </template>

          <li v-for="photo in tiles" :key="photo.id ?? photo.url">
            <button
              type="button"
              :class="[
                'relative block w-full overflow-hidden rounded-md border transition-colors',
                photo.id === selected?.id
                  ? 'border-brand ring-2 ring-brand'
                  : 'border-border hover:border-foreground',
                FOCUS_CLASS,
              ]"
              :aria-pressed="photo.id === selected?.id"
              :aria-label="[$t('person_photos.photo'), ...photoUseLabels(photo)].join(' · ')"
              @click="selected = photo"
            >
              <img
                :src="photo.thumb"
                alt=""
                loading="lazy"
                class="aspect-[4/3] w-full object-cover"
                :style="{ objectPosition: shownFocalPoint(photo) }"
              />
              <span
                v-if="photo.id === selected?.id"
                class="absolute top-1.5 right-1.5 flex size-6 items-center justify-center rounded-md bg-brand-fill text-brand-foreground"
              >
                <Check class="size-4" aria-hidden="true" />
              </span>
            </button>
          </li>
        </ul>
      </div>

      <div
        v-if="view === 'photos' && selected"
        class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-border px-4 py-3 sm:px-6"
        data-testid="person-photo-details"
      >
        <div class="min-w-48 flex-1 text-sm">
          <p>
            {{
              selected.uses.length > 0
                ? $t('person_photos.used_in', { places: photoUseLabels(selected).join(', ') })
                : $t('person_photos.unused')
            }}
          </p>
          <p v-if="uploadedLine" class="text-xs text-muted-foreground">{{ uploadedLine }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
          <Button
            v-if="selected.can_edit"
            type="button"
            variant="outline"
            size="sm"
            class="u-touch"
            @click="openFocal"
          >
            <Crosshair class="size-4" aria-hidden="true" />
            {{ $t('person_photos.focal') }}
          </Button>
          <Button
            type="button"
            variant="outline"
            size="sm"
            class="u-touch"
            :disabled="uploading"
            @click="view = 'crop'"
          >
            <Crop class="size-4" aria-hidden="true" />
            {{ $t('person_photos.crop') }}
          </Button>
          <Button
            v-if="selected.can_delete"
            type="button"
            variant="outline"
            size="sm"
            class="text-destructive u-touch hover:text-destructive"
            @click="deleting = true"
          >
            <Trash2 class="size-4" aria-hidden="true" />
            {{ $t('common.delete') }}
          </Button>
        </div>
      </div>

      <div
        class="flex flex-wrap items-center justify-end gap-3 border-t border-border bg-card px-4 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-6"
      >
        <template v-if="view === 'focal'">
          <Button type="button" variant="ghost" class="u-touch" @click="view = 'photos'">
            {{ $t('common.cancel') }}
          </Button>
          <Button type="button" variant="brand" class="u-touch" @click="applyFocal">
            {{ $t('tables.apply') }}
          </Button>
        </template>
        <template v-else>
          <Button
            v-if="image"
            type="button"
            variant="ghost"
            class="u-touch max-sm:order-last max-sm:w-full sm:mr-auto"
            @click="emit('select', null)"
          >
            {{ clearLabel }}
          </Button>
          <Button
            type="button"
            variant="ghost"
            class="u-touch max-sm:flex-1"
            @click="emit('cancel')"
          >
            {{ $t('common.cancel') }}
          </Button>
          <Button
            type="button"
            variant="brand"
            class="u-touch max-sm:flex-1"
            :disabled="!selected || uploading || deletePending"
            data-testid="person-photo-select"
            @click="select"
          >
            {{ $t('common.select') }}
          </Button>
        </template>
      </div>
    </template>

    <ConfirmDialog
      v-model:open="deleting"
      :title="$t('person_photos.delete_title')"
      :description="deleteConsequence"
      :confirm-label="$t('common.delete')"
      :confirm-disabled="deletePending"
      destructive
      @confirm="deleteSelected"
    />
  </div>
</template>

<script setup lang="ts">
import { Check, Crop, Crosshair, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, ref } from 'vue';

import PersonPhotoUploadTile from '@/Components/AdminForms/PersonPhotoUploadTile.vue';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import {
  croppedPhotoFile,
  deletePersonPhoto,
  photoDeleteConsequence,
  photoUploadedLine,
  photoUseLabels,
  stagePersonPhoto,
  usePersonPhotos,
} from '@/Composables/usePersonPhotos';
import type { ImageData, PersonPhoto } from '@/Types/media';

const FocalPointPicker = defineAsyncComponent(
  () => import('@/Components/ui/upload/FocalPointPicker.vue'),
);
const ImageCropper = defineAsyncComponent(() => import('@/Components/ui/upload/ImageCropper.vue'));

const FOCUS_CLASS =
  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';

const props = defineProps<{
  /** Whose photos to offer; without one (a person being created) only an upload is possible. */
  userId: string | null;
  image: ImageData | null;
  clearLabel: string;
}>();

const emit = defineEmits<{ select: [image: ImageData | null]; cancel: [] }>();

const { photos, loading, refresh } = usePersonPhotos(() => props.userId);

/** An upload that has not joined the library yet. */
const asStaged = (image: ImageData): PersonPhoto => ({
  ...image,
  uses: [],
  quotes: 0,
  uploaded_by: null,
  uploaded_at: null,
  can_edit: true,
  can_delete: false,
});

const staged = ref<PersonPhoto[]>([]);
const chosen = ref<PersonPhoto | null>(null);
const initial = ref(props.image ? asStaged(props.image) : null);
const touched = ref(false);

const tiles = computed(() => {
  const known = new Set(photos.value.map((photo) => photo.id));
  const own = [...staged.value];
  if (initial.value && !loading.value && !own.some((photo) => photo.id === initial.value?.id)) {
    own.push(initial.value);
  }

  return [...own.filter((photo) => !known.has(photo.id)), ...photos.value];
});

const selected = computed<PersonPhoto | null>({
  get: () => {
    if (touched.value) return chosen.value;
    const current = tiles.value.find((photo) => photo.id === initial.value?.id);

    // The field may hold a focus point that is not saved yet.
    return current ? { ...current, focal_point: initial.value!.focal_point } : null;
  },
  set: (photo) => {
    touched.value = true;
    chosen.value = photo;
  },
});

const shownFocalPoint = (photo: PersonPhoto) =>
  (photo.id === selected.value?.id ? selected.value : photo)?.focal_point ?? '50% 30%';

const uploadedLine = computed(() => selected.value && photoUploadedLine(selected.value));

const view = ref<'photos' | 'focal' | 'crop'>('photos');
const focalDraft = ref<string | null>(null);

/** Leaves the focal point or crop; false when the photos are already shown. */
const stepBack = () => {
  if (view.value === 'photos') return false;
  view.value = 'photos';

  return true;
};
defineExpose({ stepBack });

const openFocal = () => {
  focalDraft.value = selected.value?.focal_point ?? null;
  view.value = 'focal';
};

const applyFocal = () => {
  if (selected.value) selected.value = { ...selected.value, focal_point: focalDraft.value };
  view.value = 'photos';
};

const select = () => {
  if (!selected.value) return;
  const {
    uses: _uses,
    quotes: _quotes,
    uploaded_by: _by,
    uploaded_at: _at,
    can_edit: _canEdit,
    can_delete: _canDelete,
    ...image
  } = selected.value;
  emit('select', image);
};

const uploading = ref(false);

const upload = async (file: File) => {
  if (uploading.value) return;
  uploading.value = true;
  const image = await stagePersonPhoto(file);
  uploading.value = false;
  if (!image) return;

  const photo = asStaged(image);
  staged.value.unshift(photo);
  selected.value = photo;
};

/** A crop is a new photo, so the places showing the original keep it. */
const uploadCrop = ({ blob }: { blob: Blob }) => {
  view.value = 'photos';
  void upload(croppedPhotoFile(blob));
};

const deleting = ref(false);
const deletePending = ref(false);

const deleteConsequence = computed(() =>
  selected.value ? photoDeleteConsequence(selected.value) : undefined,
);

const deleteSelected = async () => {
  const id = selected.value?.id;
  if (!id || !props.userId || deletePending.value) return;

  deletePending.value = true;
  const ok = await deletePersonPhoto(props.userId, id);
  deletePending.value = false;
  if (!ok) return;

  deleting.value = false;
  staged.value = staged.value.filter((photo) => photo.id !== id);
  if (initial.value?.id === id) initial.value = null;
  selected.value = null;
  await refresh();
};
</script>
