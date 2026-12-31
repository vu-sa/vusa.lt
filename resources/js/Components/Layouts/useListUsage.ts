import { usePage } from '@inertiajs/vue3';
import { onMounted, toValue, type MaybeRefOrGetter, type Ref } from 'vue';

import { apiRequest } from '@/Composables/useApi';
import type { CollectionViewMode } from '@/Composables/useCollectionView';
import type { PageProps } from '@/Types/index';

interface UseListUsageOptions {
  collection: MaybeRefOrGetter<string>;
  /** Currently shown view (already narrowed by viewport availability). */
  view: Ref<CollectionViewMode>;
  /** Skip recording (e.g. on trash view). */
  disabled?: MaybeRefOrGetter<boolean>;
}

/**
 * Reports an anonymous open count on mount and when the user switches the shown view.
 * Viewport resizes that change the resolved view without user action stay silent.
 */
export function useListUsage(options: UseListUsageOptions) {
  const page = usePage<PageProps>();

  function report(view: CollectionViewMode): void {
    if (toValue(options.disabled) || page.props.auth?.impersonating) {
      return;
    }

    void apiRequest(route('api.v1.admin.listMetrics.store'), {
      method: 'POST',
      body: { list: toValue(options.collection), view },
      keepalive: true,
      showErrorToast: false,
      invalidatesCache: false,
    }).catch(() => {});
  }

  function onUserViewChange(change: () => void): void {
    const previous = options.view.value;
    change();
    const next = options.view.value;

    if (next !== previous) {
      report(next);
    }
  }

  onMounted(() => {
    report(options.view.value);
  });

  return { onUserViewChange };
}
