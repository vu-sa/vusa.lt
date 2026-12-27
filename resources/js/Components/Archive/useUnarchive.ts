import { ref, toValue, type MaybeRefOrGetter } from 'vue';
import { router } from '@inertiajs/vue3';

import type { ArchivableEntity } from './types';

export function useUnarchive(entity: MaybeRefOrGetter<ArchivableEntity>, onDone?: (id: string | number) => void) {
  const pending = ref(false);

  const execute = (id: string | number) => {
    pending.value = true;
    router.patch(route(`${toValue(entity)}.unarchive`, id), {}, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => onDone?.(id),
      onFinish: () => {
        pending.value = false;
      },
    });
  };

  return { pending, execute };
}
