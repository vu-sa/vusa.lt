import { ref, shallowRef } from 'vue';

import { useApi } from '@/Composables/useApi';

import type { AtstovavimasTenantTimelineData } from '../types';

/** Loads ViSAK timeline and metrics payloads for the latest selection. */
export function useTenantTimelineData<T = AtstovavimasTenantTimelineData>(
  routeName:
    | 'api.v1.admin.visak.timeline'
    | 'api.v1.admin.visak.gantt'
    | 'api.v1.admin.visak.activityRequests'
    | 'api.v1.admin.visak.repMetrics' = 'api.v1.admin.visak.timeline',
) {
  const requestUrl = ref(
    route(routeName, {
      tenant_ids: [],
    }),
  );
  let pendingSelection: { tenantIds: string[]; typeIds: string[] } | null = null;
  let pendingForce = false;
  const loadedResult = shallowRef<{ tenantKey: string; typeKey: string; data: T } | null>(null);

  const { data, isFetching, isSuccess, error, execute } = useApi<T>(requestUrl, {
    immediate: false,
    showErrorToast: routeName !== 'api.v1.admin.visak.repMetrics',
  });

  async function loadPendingSelections(): Promise<void> {
    while (pendingSelection !== null) {
      const selection = pendingSelection;
      pendingSelection = null;
      const forceThis = pendingForce;
      pendingForce = false;
      const requestTenantKey = selection.tenantIds.join(',');
      const requestTypeKey = selection.typeIds.join(',');

      requestUrl.value = route(routeName, {
        tenant_ids: selection.tenantIds,
        ...(selection.typeIds.length ? { institution_type_ids: selection.typeIds } : {}),
        // Forced reloads (e.g. after creating a meeting) bypass the server cache
        ...(forceThis ? { refresh: 1 } : {}),
      });

      await execute();

      if (isSuccess.value && data.value !== null) {
        loadedResult.value = {
          tenantKey: requestTenantKey,
          typeKey: requestTypeKey,
          data: data.value,
        };
      }
    }
  }

  async function load(tenantIds: string[], force = false, typeIds: string[] = []): Promise<void> {
    const normalizedIds = [...new Set(tenantIds.map(String))].sort();
    const normalizedTypes = [...new Set(typeIds.map(String))].sort();
    const tenantKey = normalizedIds.join(',');
    const typeKey = normalizedTypes.join(',');

    if (normalizedIds.length === 0) {
      return;
    }

    if (
      !force &&
      tenantKey === loadedResult.value?.tenantKey &&
      typeKey === loadedResult.value?.typeKey &&
      !isFetching.value &&
      pendingSelection === null
    ) {
      return;
    }

    pendingSelection = { tenantIds: normalizedIds, typeIds: normalizedTypes };
    // A forced reload that queues behind an in-flight one must still bypass the server cache.
    pendingForce = pendingForce || force;

    if (isFetching.value) {
      return;
    }

    await loadPendingSelections();
  }

  return {
    isFetching,
    error,
    loadedResult,
    load,
  };
}
