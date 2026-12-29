import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, toValue, watch, type MaybeRefOrGetter } from 'vue';

import { apiRequest } from '@/Composables/apiRequest';
import type { PersonPhoto } from '@/Types/media';

export const photoUseLabels = (photo: PersonPhoto): string[] =>
  photo.uses.map((use) => {
    switch (use.slot) {
      case 'profile':
        return $t('person_photos.in_profile');
      case 'curators':
        return $t('person_photos.in_curators', { duty: use.label ?? '' });
      case 'term':
        return use.label ?? '';
    }
  });

const changes = ref(0);

/** Reloads every open list, so a photo deleted in one is not offered in another. */
export const refreshPersonPhotos = () => {
  changes.value++;
};

/** The person's photos the viewer may use. An answer for a person no longer shown is dropped. */
export function usePersonPhotos(userId: MaybeRefOrGetter<string | null>) {
  const loaded = ref<{ userId: string; photos: PersonPhoto[] } | null>(null);
  const photos = computed(() =>
    loaded.value && loaded.value.userId === toValue(userId) ? loaded.value.photos : [],
  );

  const refresh = async () => {
    const id = toValue(userId);
    if (!id) return;

    const result = await apiRequest<PersonPhoto[]>(
      route('api.v1.admin.users.photos.index', { user: id }),
    );

    if (id === toValue(userId) && result.ok) {
      loaded.value = { userId: id, photos: result.data ?? [] };
    }
  };

  watch([() => toValue(userId), changes], refresh, { immediate: true });

  return { photos };
}
