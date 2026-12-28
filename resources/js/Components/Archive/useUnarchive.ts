import { router } from '@inertiajs/vue3';
import { ref, toValue, type MaybeRefOrGetter } from 'vue';

import type { ArchivableEntity } from './types';

export interface UnarchiveConfirmation {
  id: string | number;
  /** Who took the record's work over, and when. */
  message: string;
}

/** The server asks back when another record took over; render `UnarchiveConfirmDialog` with `confirmation`. */
export function useUnarchive(
  entity: MaybeRefOrGetter<ArchivableEntity>,
  onDone?: (id: string | number) => void,
) {
  const pending = ref(false);
  const confirmation = ref<UnarchiveConfirmation | null>(null);

  const execute = (id: string | number, acknowledged = false) => {
    pending.value = true;
    router.patch(
      route(`${toValue(entity)}.unarchive`, id),
      acknowledged ? { acknowledge_successor: true } : {},
      {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => onDone?.(id),
        onError: (errors) => {
          if (errors.successor) {
            confirmation.value = { id, message: errors.successor };
          }
        },
        onFinish: () => {
          pending.value = false;
        },
      },
    );
  };

  const confirm = () => {
    if (confirmation.value) {
      execute(confirmation.value.id, true);
    }
  };

  return { pending, confirmation, execute, confirm };
}
