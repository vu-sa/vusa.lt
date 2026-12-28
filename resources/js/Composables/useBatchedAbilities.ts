import { onScopeDispose, ref, shallowReactive, watch } from 'vue';

import { useApi } from '@/Composables/useApi';

type RowId = string | number;

/** Asks the server, in batches of 100, what the user may do with each visible row; undecided rows allow nothing. */
export function useBatchedAbilities<Ability extends string>(
  urlFor: (ids: string[]) => string,
  visibleIds: () => RowId[],
) {
  type Abilities = Partial<Record<Ability, boolean>>;
  const cache = shallowReactive(new Map<string, Abilities>());
  const versions = new Map<string, number>();
  const attempted = new Map<string, number>();
  const revision = ref(0);
  const url = ref('');
  const api = useApi<Record<string, Abilities>>(url, { immediate: false, refetch: false });
  let running = false;
  let disposed = false;

  async function load(): Promise<void> {
    if (running || disposed || typeof window === 'undefined') return;
    running = true;
    try {
      while (!disposed) {
        const ids = [...new Set(visibleIds().map(String))]
          .filter((id) => attempted.get(id) !== (versions.get(id) ?? 0))
          .slice(0, 100);
        if (ids.length === 0) break;
        const batchVersions = ids.map((id) => versions.get(id) ?? 0);
        ids.forEach((id) => attempted.set(id, versions.get(id) ?? 0));
        url.value = urlFor(ids);
        let failed = false;
        try {
          await api.execute();
        } catch {
          failed = true;
        }
        if (disposed) break;
        if (failed || !api.isSuccess.value || !api.data.value) {
          // Unmark the batch so the next refresh or visible-row change retries it, without a tight retry loop here.
          ids.forEach((id, index) => {
            if (attempted.get(id) === batchVersions[index]) {
              attempted.delete(id);
            }
          });
          break;
        }
        ids.forEach((id, index) => {
          if ((versions.get(id) ?? 0) === batchVersions[index]) {
            cache.set(id, api.data.value?.[id] ?? {});
          }
        });
      }
    } finally {
      running = false;
    }
  }

  watch(
    [() => visibleIds().map(String), revision],
    () => {
      void load();
    },
    { immediate: true },
  );

  function invalidate(ids?: RowId[]): void {
    const targets = ids?.map(String) ?? [...new Set([...attempted.keys(), ...cache.keys()])];
    targets.forEach((id) => {
      versions.set(id, (versions.get(id) ?? 0) + 1);
      cache.delete(id);
    });
    revision.value++;
  }

  onScopeDispose(() => {
    disposed = true;
    api.abort();
  });

  return {
    isResolved: (id: RowId) => cache.has(String(id)),
    can: (id: RowId, ability: Ability): boolean => cache.get(String(id))?.[ability] === true,
    invalidate,
  };
}
