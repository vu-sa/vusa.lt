import { reactive, ref, type MaybeRefOrGetter, toValue } from 'vue';

import { apiRequest } from '@/Composables/useApi';
import type { ContentViewsData } from '@/Types/api.d';

/** The endpoint's cap: one "Rodyti daugiau" page. */
const BATCH_SIZE = 100;

export type ContentViewsState =
  | { status: 'loading' }
  | { status: 'ready'; views: number | null }
  | { status: 'unavailable' };

/**
 * 30-day views for the rows whose cell renders, batched per tick. The column starts hidden,
 * so asking from the cell rather than from the row list keeps a hidden column off Umami.
 * Ids already asked for are never asked for again.
 */
export function useContentViews(
  type: 'news' | 'page' | 'calendar',
  enabled: MaybeRefOrGetter<boolean> = true,
) {
  const states = reactive(new Map<string, ContentViewsState>());
  const unavailable = ref(false);
  // Plain, not reactive: stateOf runs during render, where writing reactive state would loop.
  const pending = new Set<string>();
  let flushScheduled = false;

  async function load(missing: string[]): Promise<void> {
    for (let start = 0; start < missing.length; start += BATCH_SIZE) {
      const batch = missing.slice(start, start + BATCH_SIZE);
      const query = new URLSearchParams({ type });
      batch.forEach((id) => query.append('ids[]', id));

      const result = await apiRequest<ContentViewsData>(
        `${route('api.v1.admin.analytics.views')}?${query.toString()}`,
      );

      if (!result.ok || !result.data?.available) {
        unavailable.value = true;
        batch.forEach((id) => states.set(id, { status: 'unavailable' }));
        continue;
      }

      const { views } = result.data;
      // An id missing from the answer is a row the actor may not edit; it shows no count.
      batch.forEach((id) =>
        states.set(
          id,
          id in views ? { status: 'ready', views: views[id] ?? null } : { status: 'unavailable' },
        ),
      );
    }
  }

  function flush(): void {
    flushScheduled = false;
    const missing = [...pending];
    pending.clear();

    if (unavailable.value) {
      missing.forEach((id) => states.set(id, { status: 'unavailable' }));
      return;
    }

    missing.forEach((id) => states.set(id, { status: 'loading' }));
    void load(missing);
  }

  function stateOf(id: number | string): ContentViewsState {
    const key = String(id);
    const state = states.get(key);

    if (state) {
      return state;
    }

    if (toValue(enabled) && !pending.has(key)) {
      pending.add(key);

      if (!flushScheduled) {
        flushScheduled = true;
        queueMicrotask(flush);
      }
    }

    return { status: 'loading' };
  }

  return { stateOf };
}
