<template>
  <Dialog v-model:open="open">
    <DialogContent
      class="flex max-h-[calc(100dvh-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl"
      close-at="corner"
      data-testid="person-photo-places"
      @escape-key-down="stepBackFirst"
    >
      <DialogHeader
        class="min-h-13 justify-center border-b border-border px-4 py-3 pr-12 text-left sm:px-6"
      >
        <DialogTitle>{{ $t('person_photos.photo') }}</DialogTitle>
        <DialogDescription class="sr-only">{{ $t('person_photos.shown_in') }}</DialogDescription>
      </DialogHeader>

      <ImageCropper
        v-if="view === 'crop'"
        :src="photo.url"
        embedded
        class="min-h-0 flex-1 overflow-y-auto"
        @crop="crop"
        @cancel="view = 'places'"
      />

      <template v-else>
        <div v-if="view === 'focal'" class="min-h-0 flex-1 overflow-y-auto px-4 py-5 sm:px-6">
          <div class="mx-auto max-w-md space-y-3">
            <FocalPointPicker
              :image-url="photo.url"
              :model-value="focalDraft"
              @update:model-value="focalDraft = $event"
            />
            <p class="text-xs text-muted-foreground">{{ $t('person_photos.focal_shared') }}</p>
          </div>
        </div>

        <div
          v-else
          class="grid min-h-0 flex-1 gap-5 overflow-y-auto px-4 py-5 sm:grid-cols-[14rem_minmax(0,1fr)] sm:px-6"
        >
          <div class="space-y-3">
            <img
              :src="photo.url"
              alt=""
              class="aspect-[4/3] w-full rounded-md border border-border object-cover max-sm:aspect-[2/1]"
              :style="{ objectPosition: form.focal_point ?? '50% 30%' }"
            />
            <p v-if="uploadedLine" class="text-xs text-muted-foreground">{{ uploadedLine }}</p>
            <div class="flex flex-wrap gap-2">
              <Button type="button" variant="outline" size="sm" class="u-touch" @click="openFocal">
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

          <fieldset class="min-w-0">
            <legend class="mb-2 text-sm font-semibold text-foreground">
              {{ $t('person_photos.shown_in') }}
            </legend>
            <div class="rounded-md border border-border">
              <FormCheckboxRow
                v-for="row in rows"
                :id="`photo-place-${row.key}`"
                :key="row.key"
                :label="row.label"
                :hint="row.hint"
                :model-value="row.shown"
                :disabled="row.follows"
                @update:model-value="toggle(row.key, $event)"
              >
                <template v-if="row.other" #trailing>
                  <img
                    :src="row.other.thumb"
                    alt=""
                    class="aspect-[4/3] w-12 shrink-0 rounded-sm object-cover"
                    :style="{ objectPosition: row.other.focal_point ?? '50% 30%' }"
                  />
                </template>
              </FormCheckboxRow>
            </div>
            <p v-if="error" role="alert" class="mt-2 text-sm text-destructive">{{ error }}</p>
          </fieldset>
        </div>

        <div
          class="flex items-center justify-end gap-3 border-t border-border bg-card px-4 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-6"
        >
          <template v-if="view === 'focal'">
            <Button type="button" variant="ghost" class="u-touch" @click="view = 'places'">
              {{ $t('common.cancel') }}
            </Button>
            <Button type="button" variant="brand" class="u-touch" @click="applyFocal">
              {{ $t('tables.apply') }}
            </Button>
          </template>
          <template v-else>
            <Button type="button" variant="ghost" class="u-touch" @click="open = false">
              {{ $t('common.cancel') }}
            </Button>
            <Button
              type="button"
              variant="brand"
              class="u-touch"
              :disabled="!changed || uploading || deletePending || form.processing"
              data-testid="person-photo-save"
              @click="save"
            >
              <Loader2
                v-if="form.processing || uploading"
                class="size-4 motion-safe:animate-spin"
                aria-hidden="true"
              />
              {{ $t('common.save') }}
            </Button>
          </template>
        </div>
      </template>

      <ConfirmDialog
        v-model:open="deleting"
        :title="$t('person_photos.delete_title')"
        :description="photoDeleteConsequence(photo)"
        :confirm-label="$t('common.delete')"
        :confirm-disabled="deletePending"
        destructive
        @confirm="remove"
      />
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Crop, Crosshair, Loader2, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, ref } from 'vue';

import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import {
  croppedPhotoFile,
  deletePersonPhoto,
  photoDeleteConsequence,
  photoUploadedLine,
} from '@/Composables/usePersonPhotos';
import type { PersonPhoto } from '@/Types/media';

import { currentChoices, shownPhoto, type PhotoPlace } from './photoPlaces';

const FocalPointPicker = defineAsyncComponent(
  () => import('@/Components/ui/upload/FocalPointPicker.vue'),
);
const ImageCropper = defineAsyncComponent(() => import('@/Components/ui/upload/ImageCropper.vue'));

const props = defineProps<{
  userId: string;
  photo: PersonPhoto;
  places: PhotoPlace[];
  /** Places ticked from the start, though nothing is saved yet. */
  preselect: string[];
  uploading: boolean;
}>();

const emit = defineEmits<{
  crop: [crop: { file: File; places: string[] }];
  saved: [];
  deleted: [];
}>();

const open = defineModel<boolean>('open', { required: true });

const photoId = props.photo.id!;
const uploadedLine = photoUploadedLine(props.photo);
const saved = currentChoices(props.places);
const choices = ref({
  ...saved,
  ...Object.fromEntries(props.preselect.map((key) => [key, photoId])),
});

const rows = computed(() =>
  props.places.map((place) => {
    const shown = shownPhoto(props.places, choices.value, place.key) === photoId;
    // Shown here because the profile (or the duty) shows it, so it can't be taken away here.
    const follows = shown && shownPhoto(props.places, choices.value, place.parent) === photoId;
    const sub =
      place.slot === 'curator_lead_photo'
        ? $t('person_photos.curator_lead_photo')
        : place.term?.institution_name;

    return {
      key: place.key,
      label: place.term?.duty_name ?? $t('person_photos.in_profile'),
      hint:
        [sub, follows && place.slot === 'photo' && $t('person_photos.follows_profile')]
          .filter(Boolean)
          .join(' · ') || undefined,
      shown,
      follows,
      other: !shown && choices.value[place.key] === place.image?.id ? place.image : null,
    };
  }),
);

/** Unticking gives a place back the photo it had, or none of its own. */
const toggle = (key: string, on: boolean) => {
  const before = saved[key] ?? null;
  choices.value[key] = on ? photoId : before === photoId ? null : before;
};

const form = useForm({ focal_point: props.photo.focal_point });
const error = computed(() => Object.values(form.errors)[0]);
const changedPlaces = computed(() =>
  props.places.filter((place) => choices.value[place.key] !== saved[place.key]),
);
const changed = computed(() => changedPlaces.value.length > 0 || form.isDirty);

const save = () => {
  const used = (place: PhotoPlace) => choices.value[place.key] === photoId;
  const profile = changedPlaces.value.find((place) => place.slot === 'profile');

  form
    .transform(({ focal_point }) => ({
      ...(form.isDirty ? { focal_point } : {}),
      ...(profile ? { profile: used(profile) } : {}),
      terms: changedPlaces.value.flatMap((place) =>
        place.term ? [{ id: place.term.id, slot: place.slot, used: used(place) }] : [],
      ),
    }))
    .patch(route('profile.photos.update', { photo: photoId }), {
      preserveScroll: true,
      onSuccess: () => {
        open.value = false;
        emit('saved');
      },
    });
};

const view = ref<'places' | 'focal' | 'crop'>('places');
const focalDraft = ref<string | null>(null);

const stepBackFirst = (event: Event) => {
  if (view.value === 'places') return;
  event.preventDefault();
  view.value = 'places';
};

const openFocal = () => {
  focalDraft.value = form.focal_point;
  view.value = 'focal';
};

const applyFocal = () => {
  form.focal_point = focalDraft.value;
  view.value = 'places';
};

const crop = ({ blob }: { blob: Blob }) => {
  view.value = 'places';
  emit('crop', {
    file: croppedPhotoFile(blob),
    places: props.places.flatMap(({ key }) => (choices.value[key] === photoId ? [key] : [])),
  });
};

const deleting = ref(false);
const deletePending = ref(false);

const remove = async () => {
  if (deletePending.value) return;
  deletePending.value = true;
  const ok = await deletePersonPhoto(props.userId, photoId);
  deletePending.value = false;
  if (!ok) return;

  open.value = false;
  emit('deleted');
};
</script>
