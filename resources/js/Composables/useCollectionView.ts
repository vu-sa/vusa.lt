import { usePage } from '@inertiajs/vue3';
import { useLocalStorage } from '@vueuse/core';
import { computed, ref, type Ref } from 'vue';

import { useAtLeast } from '@/Composables/useAtLeast';

export type CollectionViewMode = 'cards' | 'rows' | 'table' | 'preview';

const VIEW_MODES: readonly CollectionViewMode[] = ['cards', 'rows', 'table', 'preview'];

interface UseCollectionViewOptions {
  /** Stable name of the collection; scopes the remembered choice (O3: per user per collection). */
  collection: string;
  defaultView: CollectionViewMode;
  /**
   * Views this collection offers at all; the viewport narrows them further. Rows are always kept;
   * cards only where a collection opts in (browsing things to pick, e.g. resources).
   */
  views?: CollectionViewMode[];
  /** Without a preview to show, the preview view is never offered (an empty pane helps no one). */
  hasPreview?: boolean;
  /** A short list: a table from `md`, rows below, whatever the URL or an earlier choice says. */
  compact?: boolean;
  /** Off for a collection embedded in another page: `?view=` belongs to that page. */
  syncToUrl?: boolean;
}

function isViewMode(value: unknown): value is CollectionViewMode {
  return typeof value === 'string' && (VIEW_MODES as readonly string[]).includes(value);
}

/**
 * The view a collection shows: the URL wins (U1), then the user's last choice, then the
 * entity's default. What a viewport can actually show narrows it: rows (and opted-in cards) only
 * below `md`, the preview pane only from `xl` (O1, O2).
 */
export function useCollectionView(options: UseCollectionViewOptions) {
  const userId = usePage().props.auth?.user?.id ?? 'guest';

  // Only what the person chose is stored. Writing the default would freeze it for everyone who
  // ever visited, so an entity could never change its default view afterwards.
  const remembered = useLocalStorage<CollectionViewMode>(
    `admin-collection-view:${userId}:${options.collection}`,
    options.defaultView,
    { writeDefaults: false },
  );
  const filtersOpen = useLocalStorage(
    `admin-collection-filters:${userId}:${options.collection}`,
    false,
    { writeDefaults: false },
  );

  const syncToUrl = !options.compact && (options.syncToUrl ?? true);
  const fromUrl = syncToUrl ? new URLSearchParams(window.location.search).get('view') : null;
  const chosen: Ref<CollectionViewMode> = ref(
    options.compact ? 'table' : isViewMode(fromUrl) ? fromUrl : remembered.value,
  );

  const isAtLeastMd = useAtLeast('md');
  const isAtLeastXl = useAtLeast('xl');

  const offersCards = options.views?.includes('cards') ?? false;

  const availableViews = computed<CollectionViewMode[]>(() => {
    if (options.compact) {
      return [isAtLeastMd.value ? 'table' : 'rows'];
    }

    const cards: CollectionViewMode[] = offersCards ? ['cards'] : [];

    if (!isAtLeastMd.value) {
      return [...cards, 'rows'];
    }

    const byViewport: CollectionViewMode[] =
      isAtLeastXl.value && options.hasPreview !== false
        ? ['rows', 'table', 'preview']
        : ['rows', 'table'];

    return [
      ...cards,
      ...byViewport.filter(
        (mode) => mode === 'rows' || !options.views || options.views.includes(mode),
      ),
    ];
  });

  const view = computed<CollectionViewMode>(() => {
    if (availableViews.value.includes(chosen.value)) {
      return chosen.value;
    }

    return availableViews.value.includes(options.defaultView) ? options.defaultView : 'rows';
  });

  function setView(next: CollectionViewMode): void {
    chosen.value = next;
    remembered.value = next;

    if (!syncToUrl) {
      return;
    }

    const url = new URL(window.location.href);
    if (next === options.defaultView) {
      url.searchParams.delete('view');
    } else {
      url.searchParams.set('view', next);
    }
    window.history.replaceState(window.history.state, '', url.toString());
  }

  return { view, availableViews, setView, filtersOpen };
}
