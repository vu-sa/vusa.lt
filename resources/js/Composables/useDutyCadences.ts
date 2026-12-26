import { ref, shallowRef, toValue, watch, type MaybeRefOrGetter, type Ref, type ShallowRef } from 'vue';

import { apiRequest } from '@/Composables/useApi';

export interface DutyCadence {
  id: string;
  label: string;
  start_date: string;
  end_date: string;
  is_current: boolean;
}

export interface UseDutyCadencesReturn {
  cadences: ShallowRef<DutyCadence[]>;
  loading: Ref<boolean>;
}

export function useDutyCadences(dutyId: MaybeRefOrGetter<string | number | null | undefined>): UseDutyCadencesReturn {
  const cadences = shallowRef<DutyCadence[]>([]);
  const loading = ref(false);

  watch(
    () => toValue(dutyId) || null,
    async (id, _, onCleanup) => {
      if (cadences.value.length > 0) {
        cadences.value = [];
      }

      if (!id) {
        loading.value = false;
        return;
      }

      const controller = new AbortController();
      onCleanup(() => controller.abort());
      loading.value = true;

      try {
        const response = await apiRequest<DutyCadence[]>(route('api.v1.admin.duties.cadences', id), {
          signal: controller.signal,
        });

        if (!controller.signal.aborted) {
          cadences.value = Array.isArray(response.data) ? response.data : [];
        }
      }
      catch (error) {
        if (!controller.signal.aborted) {
          throw error;
        }
      }
      finally {
        if (!controller.signal.aborted) {
          loading.value = false;
        }
      }
    },
    { immediate: true },
  );

  return { cadences, loading };
}
