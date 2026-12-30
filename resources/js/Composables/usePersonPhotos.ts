import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, shallowRef, toValue, watch, type MaybeRefOrGetter } from 'vue';

import { apiRequest } from '@/Composables/apiRequest';
import type { PersonPhoto } from '@/Types/media';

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

/** The last photo deleted on this page; every field still holding it lets go. */
export const deletedPersonPhoto = shallowRef<number | null>(null);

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
