import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, shallowRef, toValue, watch, type MaybeRefOrGetter } from 'vue';
import { toast } from 'vue-sonner';

import { apiRequest } from '@/Composables/apiRequest';
import type { ImageData, PersonPhoto } from '@/Types/media';
import { formatDate } from '@/Utils/dateTime';

export const photoUseLabels = (photo: PersonPhoto): string[] =>
  photo.uses.map((use) => {
    switch (use.slot) {
      case 'profile':
        return $t('person_photos.in_profile');
      case 'curator_lead':
        return $t('person_photos.in_curator_lead', { duty: use.label ?? '' });
      case 'term':
        return use.label ?? '';
    }
  });

export const photoUploadedLine = ({ uploaded_by: name, uploaded_at: at }: PersonPhoto) => {
  if (!at) return null;
  const date = formatDate(at, { format: 'iso' });

  return name
    ? $t('person_photos.uploaded_by', { name, date })
    : $t('person_photos.uploaded_at', { date });
};

export const photoDeleteConsequence = ({ uses, quotes }: PersonPhoto) => {
  const duties = [
    ...new Set(uses.flatMap((use) => (use.slot !== 'profile' ? (use.label ?? []) : []))),
  ];

  return (
    [
      uses.some((use) => use.slot === 'profile') && $t('person_photos.delete_profile'),
      duties.length > 0 && $t('person_photos.delete_duties', { duties: duties.join(', ') }),
      quotes > 0 && $t('person_photos.delete_quotes', { count: String(quotes) }),
    ]
      .filter(Boolean)
      .join(' ') || undefined
  );
};

export const PERSON_PHOTO_TYPES = 'image/jpeg,image/png,image/webp';
const MAX_BYTES = 10 * 1024 * 1024;

/** Uploads a file that joins the library only once it is saved or stored; null when it fails. */
export const stagePersonPhoto = async (file: File): Promise<ImageData | null> => {
  if (!PERSON_PHOTO_TYPES.split(',').includes(file.type) || file.size > MAX_BYTES) {
    toast.error($t('person_photos.file_refused'));
    return null;
  }

  const body = new FormData();
  body.append('image', file);
  const result = await apiRequest<ImageData>(route('api.v1.admin.pendingUploads.store'), {
    method: 'POST',
    body,
    showErrorToast: true,
  });

  return result.ok ? (result.data ?? null) : null;
};

export const croppedPhotoFile = (blob: Blob) => {
  const type = blob.type || 'image/webp';

  return new File([blob], `nuotrauka.${type.split('/')[1]}`, { type });
};

/** The last photo deleted on this page; every field still holding it lets go. */
export const deletedPersonPhoto = shallowRef<number | null>(null);

export const deletePersonPhoto = async (userId: string, id: number) => {
  const { ok } = await apiRequest(
    route('api.v1.admin.users.photos.destroy', { user: userId, media: id }),
    { method: 'DELETE', showErrorToast: true },
  );
  if (ok) deletedPersonPhoto.value = id;

  return ok;
};

/** The person's photos the viewer may use. An answer for a person no longer shown is dropped. */
export function usePersonPhotos(userId: MaybeRefOrGetter<string | null>) {
  const loaded = ref<{ userId: string; photos: PersonPhoto[] } | null>(null);
  const loading = ref(false);
  const photos = computed(() =>
    loaded.value && loaded.value.userId === toValue(userId) ? loaded.value.photos : [],
  );

  const refresh = async () => {
    const id = toValue(userId);
    if (!id) {
      loading.value = false;
      return;
    }

    loading.value = true;
    const result = await apiRequest<PersonPhoto[]>(
      route('api.v1.admin.users.photos.index', { user: id }),
      { showErrorToast: true },
    );

    if (id !== toValue(userId)) return;
    loading.value = false;
    if (result.ok) loaded.value = { userId: id, photos: result.data ?? [] };
  };

  watch(() => toValue(userId), refresh, { immediate: true });

  return { photos, loading, refresh };
}
