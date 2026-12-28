import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

export type StagingTopic = 'reset' | 'files' | 'sharepoint' | 'mail';

export interface StagingNote {
  topic: StagingTopic;
  key: string;
}

/** Shared, so the toast, the account menu and the phone Meniu open the one dialog in AdminLayout. */
const detailsOpen = ref(false);

/**
 * The staging differences, once: the details dialog lists them all and StagingNote shows one
 * where it affects an action, so the two never word the same difference differently.
 */
export function useStaging() {
  const page = usePage();
  const staging = computed(() => page.props.staging);
  const isStaging = computed(() => staging.value?.isStaging ?? false);

  const notes = computed<StagingNote[]>(() => {
    if (!staging.value?.isStaging) {
      return [];
    }

    const list: StagingNote[] = [{ topic: 'reset', key: 'staging.topics.reset' }];
    if (staging.value.filesReadOnly) {
      list.push({ topic: 'files', key: 'staging.topics.files' });
    }
    list.push({
      topic: 'sharepoint',
      key: staging.value.sharepointReadOnly
        ? 'staging.topics.sharepoint_read_only'
        : 'staging.topics.sharepoint_test_site',
    });
    if (staging.value.mailToRequester) {
      list.push({ topic: 'mail', key: 'staging.topics.mail' });
    }

    return list;
  });

  return { isStaging, notes, detailsOpen };
}
