import { reactive, ref, watch, type MaybeRefOrGetter, toValue } from 'vue';

import { apiRequest } from '@/Composables/useApi';
import type { ContentViewsData } from '@/Types/api.d';

/** The endpoint's cap: one "Rodyti daugiau" page. */
const BATCH_SIZE = 100;

export type ContentViewsState = { status: 'loading' } | { status: 'ready'; views: number | null } | { status: 'unavailable' };

/**
 * 30-day views for the rows a collection currently shows, loaded in batches as rows appear
 * (search, filters, "Rodyti daugiau"). Ids already loaded are never asked for again.
 */
export function useContentViews(type: 'news' | 'page' | 'calendar', ids: MaybeRefOrGetter<Array<number | string>>, enabled: MaybeRefOrGetter<boolean> = true) {
  const states = reactive(new Map<string, ContentViewsState>());
  const unavailable = ref(false);

  async function load(missing: string[]): Promise<void> {
    for (let start = 0; start < missing.length; start += BATCH_SIZE) {
      const batch = missing.slice(start, start + BATCH_SIZE);
      const query = new URLSearchParams({ type });
      batch.forEach(id => query.append('ids[]', id));

      const result = await apiRequest<ContentViewsData>(`${route('api.v1.admin.analytics.views')}?${query.toString()}`);

      if (!result.ok || !result.data?.available) {
        unavailable.value = true;
        batch.forEach(id => states.set(id, { status: 'unavailable' }));
        continue;
      }

      const { views } = result.data;
      // An id missing from the answer is a row the actor may not edit; it shows no count.
      batch.forEach(id => states.set(id, id in views ? { status: 'ready', views: views[id] ?? null } : { status: 'unavailable' }));
    }
  }

  watch(
    () => (toValue(enabled) ? toValue(ids).map(String) : []),
    (current) => {
      const missing = current.filter(id => !states.has(id));

      if (missing.length === 0) {
        return;
      }

      missing.forEach(id => states.set(id, unavailable.value ? { status: 'unavailable' } : { status: 'loading' }));

      if (!unavailable.value) {
        void load(missing);
      }
    },
    { immediate: true },
  );

  function stateOf(id: number | string): ContentViewsState {
    return states.get(String(id)) ?? { status: 'loading' };
  }

  return { stateOf };
}
