import {
  ref,
  shallowRef,
  toValue,
  watch,
  type MaybeRefOrGetter,
  type Ref,
  type ShallowRef,
} from 'vue';

import { apiRequest } from '@/Composables/useApi';

export interface DutyCadence {
  id: string;
  label: string;
  start_date: string;
  end_date: string;
  is_current: boolean;
  /** The next beginning is not recorded yet, so the edge repeats last year's day. */
  projected?: boolean;
  start_meeting?: {
    id: string;
    title: string;
    institution: { id: string; name: string } | null;
  } | null;
  /** The dates come from another institution's meetings. */
  follows_other?: boolean;
}

/** Whoever begins with a conference began on that day; anyone else joining mid-term starts today. */
export function cadenceStartFor(cadence: DutyCadence, today: string): string {
  const beginsWithMeeting =
    !cadence.projected && Boolean(cadence.follows_other || cadence.start_meeting);

  return cadence.is_current && cadence.start_date < today && !beginsWithMeeting
    ? today
    : cadence.start_date;
}

export interface DutyCadencePreviewMeta {
  email?: string | null;
  description?: { lt?: string; en?: string } | string | null;
}

export interface UseDutyCadencesReturn {
  cadences: ShallowRef<DutyCadence[]>;
  dutyMeta: ShallowRef<DutyCadencePreviewMeta | null>;
  loading: Ref<boolean>;
}

export function useDutyCadences(
  dutyId: MaybeRefOrGetter<string | number | null | undefined>,
): UseDutyCadencesReturn {
  const cadences = shallowRef<DutyCadence[]>([]);
  const dutyMeta = shallowRef<DutyCadencePreviewMeta | null>(null);
  const loading = ref(false);

  watch(
    () => toValue(dutyId) || null,
    async (id, _, onCleanup) => {
      if (cadences.value.length > 0) {
        cadences.value = [];
      }
      dutyMeta.value = null;

      if (!id) {
        loading.value = false;
        return;
      }

      const controller = new AbortController();
      onCleanup(() => controller.abort());
      loading.value = true;

      try {
        const response = await apiRequest<DutyCadence[]>(
          route('api.v1.admin.duties.cadences', id),
          {
            signal: controller.signal,
          },
        );

        if (!controller.signal.aborted) {
          cadences.value = Array.isArray(response.data) ? response.data : [];
          const metaDuty = response.meta?.duty;
          dutyMeta.value =
            metaDuty && typeof metaDuty === 'object' ? (metaDuty as DutyCadencePreviewMeta) : null;
        }
      } catch (error) {
        if (!controller.signal.aborted) {
          throw error;
        }
      } finally {
        if (!controller.signal.aborted) {
          loading.value = false;
        }
      }
    },
    { immediate: true },
  );

  return { cadences, dutyMeta, loading };
}
