import { computed, ref, watch, type Ref } from 'vue';

import { useApi } from '@/Composables/useApi';

import type {
  ParsedCadence,
  ParsedRow,
  TimelineCadence,
  TimelinePayload,
  TimelineScopeType,
} from '../types';

/** Dates arrive as `YYYY-MM-DD`; parse at noon so a timezone shift cannot roll the day. */
export function parseTimelineDate(value: string): Date {
  const [year, month, day] = value.split('-').map(Number);

  return new Date(year, month - 1, day, 12, 0, 0);
}

export function toDateString(date: Date): string {
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');

  return `${date.getFullYear()}-${month}-${day}`;
}

function parseCadence(cadence: TimelineCadence): ParsedCadence {
  return {
    ...cadence,
    startDate: parseTimelineDate(cadence.start_date),
    endDate: parseTimelineDate(cadence.end_date),
  };
}

export function useDutiableTimelineData(
  scopeType: Ref<TimelineScopeType>,
  scopeId: Ref<string>,
  options: { includeEnded?: Ref<boolean>; immediate?: boolean } = {},
) {
  const includeEnded = options.includeEnded ?? ref(true);

  const url = computed(() =>
    route('api.v1.admin.dutiableTimeline.index', {
      scope: scopeType.value,
      scope_id: scopeId.value,
      include_ended: includeEnded.value ? 1 : 0,
    }),
  );

  const { data, error, isFetching, execute } = useApi<TimelinePayload>(url, {
    immediate: options.immediate ?? true,
    refetch: true,
  });

  const windowsByDuty = computed(
    () =>
      new Map(
        Object.entries(data.value?.cadence_windows ?? {}).map(([dutyId, windows]) => [
          dutyId,
          windows.map(parseCadence),
        ]),
      ),
  );

  const rows = computed<ParsedRow[]>(() =>
    (data.value?.rows ?? []).map((row) => ({
      ...row,
      cadence_windows: windowsByDuty.value.get(row.duty_id) ?? [],
      startDate: parseTimelineDate(row.start_date),
      endDate: row.end_date ? parseTimelineDate(row.end_date) : null,
    })),
  );

  const cadences = computed(() => (data.value?.cadences ?? []).map(parseCadence));

  const groups = computed(() => data.value?.groups ?? []);
  const diagnostics = computed(() => data.value?.diagnostics ?? []);
  const scope = computed(() => data.value?.scope ?? null);
  const meta = computed(() => data.value?.meta ?? null);

  /**
   * The drawn window: the data's own span padded to whole cadences where they exist,
   * so a bar never starts flush against the left edge with no context.
   */
  const domain = computed<[Date, Date]>(() => {
    const dates: Date[] = [];

    for (const row of rows.value) {
      dates.push(row.startDate);
      dates.push(row.endDate ?? new Date());
      const firstWindow = row.cadence_windows[0];
      const lastWindow = row.cadence_windows.at(-1);
      if (firstWindow && lastWindow) {
        dates.push(firstWindow.startDate, lastWindow.endDate);
      }
    }

    for (const cadence of cadences.value) {
      dates.push(cadence.startDate, cadence.endDate);
    }

    if (dates.length === 0) {
      const now = new Date();

      return [new Date(now.getFullYear() - 1, 0, 1), new Date(now.getFullYear() + 1, 11, 31)];
    }

    const min = new Date(Math.min(...dates.map((d) => d.getTime())));
    const max = new Date(Math.max(...dates.map((d) => d.getTime())));

    // Whole months on both ends keeps the month grid from starting mid-column.
    return [
      new Date(min.getFullYear(), min.getMonth() - 1, 1),
      new Date(max.getFullYear(), max.getMonth() + 2, 0),
    ];
  });

  // A scope change invalidates everything downstream; refetch rather than showing
  // the previous scope's bars under the new header.
  watch([scopeType, scopeId], () => void execute());

  return {
    data,
    rows,
    groups,
    cadences,
    scope,
    meta,
    domain,
    diagnostics,
    error,
    isFetching,
    execute,
  };
}
