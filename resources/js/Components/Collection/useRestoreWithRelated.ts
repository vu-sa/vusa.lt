import { trans as $t } from 'laravel-vue-i18n';
import { shallowRef } from 'vue';
import { toast } from 'vue-sonner';

import {
  hasRelatedTrash,
  type RelatedTrash,
  type RelatedTrashCollection,
} from '@/Components/Collection/relatedTrash';
import { apiRequest, SESSION_EXPIRED_STATUS } from '@/Composables/apiRequest';

export type RelatedChoice = { collection: RelatedTrashCollection; id: string }[];

export interface RestoreQuestion extends RelatedTrash {
  /** Set for one record; a selection is named by its count. */
  name?: string;
  count: number;
  restore: (related: RelatedChoice) => void;
}

interface RestoreRequest {
  collection: string;
  ids: string[];
  name?: string;
  /** Without `related` there was nothing to choose from. */
  restore: (related?: RelatedChoice) => void;
}

/** Shared by every restore button; `RestoreRelatedDialog` on the page shows it. */
const question = shallowRef<RestoreQuestion | null>(null);
let asking = false;

/** Restores at once, or first asks what else should leave the trash with it. */
async function restoreWithRelated({
  collection,
  ids,
  name,
  restore,
}: RestoreRequest): Promise<void> {
  if (!hasRelatedTrash(collection)) {
    restore();
    return;
  }
  if (asking) return;

  asking = true;
  try {
    const answer = await apiRequest<RelatedTrash>(
      route('api.v1.admin.trash.related', { collection, ids }),
    );

    if (!answer.ok || !answer.data) {
      if (answer.status !== SESSION_EXPIRED_STATUS)
        toast.error(answer.message ?? $t('trash.restore_failed'));
      return;
    }
    if (answer.data.items.length === 0) {
      restore();
      return;
    }

    question.value = { ...answer.data, name, count: ids.length, restore };
  } finally {
    asking = false;
  }
}

export function useRestoreWithRelated() {
  return { question, restoreWithRelated };
}
