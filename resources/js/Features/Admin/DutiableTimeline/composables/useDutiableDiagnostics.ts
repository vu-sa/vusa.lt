import { computed, type Ref } from 'vue';

import type {
  ParsedCadence,
  ParsedRow,
  StagedDates,
  TimelineDiagnostic,
  TimelineOperation,
} from '../types';
import { parseTimelineDate, toDateString } from './useDutiableTimelineData';

/** The term a date belongs to: the one containing it, else the one whose start is nearest. */
export function resolveCadenceFor(
  row: Pick<ParsedRow, 'cadence_windows'>,
  date: string,
): ParsedCadence | null {
  const pool = row.cadence_windows;
  const at = parseTimelineDate(date);

  return (
    pool.find((cadence) => at >= cadence.startDate && at <= cadence.endDate) ??
    [...pool].sort(
      (a, b) =>
        Math.abs(a.startDate.getTime() - at.getTime()) -
        Math.abs(b.startDate.getTime() - at.getTime()),
    )[0] ??
    null
  );
}

/** The cadence whose boundary a date is measured against, as `CadenceMatcher::nearestEdge` picks it. */
function nearestEdge(
  row: Pick<ParsedRow, 'cadence_windows'>,
  date: string,
  boundary: 'start_date' | 'end_date',
): ParsedCadence | null {
  const at = parseTimelineDate(date);
  const holds = (cadence: ParsedCadence) => at >= cadence.startDate && at <= cadence.endDate;
  const inside = row.cadence_windows.some(holds);

  return (
    row.cadence_windows
      .filter((cadence) => !inside || cadence.shifted || holds(cadence))
      .sort((a, b) => daysBetween(date, a[boundary]) - daysBetween(date, b[boundary]))[0] ?? null
  );
}

/** Dated links and closure history are resolved by the server planner. */
const SERVER_ONLY_CODES = new Set([
  'orphan_derived_suspect',
  'ex_officio_drift',
  'outside_base_term',
]);

const MS_PER_DAY = 86_400_000;

function daysBetween(a: string, b: string): number {
  return Math.round(
    Math.abs(parseTimelineDate(a).getTime() - parseTimelineDate(b).getTime()) / MS_PER_DAY,
  );
}

function dayBefore(date: string): string {
  const value = parseTimelineDate(date);
  value.setDate(value.getDate() - 1);

  return toDateString(value);
}

/** Local cadence checks follow staged dates; link and seat diagnostics come from the server. */
export function useDutiableDiagnostics(
  rows: Ref<ParsedRow[]>,
  staged: Ref<Map<string, StagedDates>>,
  serverDiagnostics: Ref<TimelineDiagnostic[]>,
) {
  const periods = computed(() => {
    const map = new Map<string, { start: string; end: string | null }>();

    for (const row of rows.value) {
      const override = staged.value.get(row.id);

      map.set(row.id, {
        start: override?.start_date ?? row.start_date,
        end: override ? override.end_date : row.end_date,
      });
    }

    return map;
  });

  const findings = computed<TimelineDiagnostic[]>(() => {
    const result: TimelineDiagnostic[] = [];
    const today = toDateString(new Date());

    for (const row of rows.value) {
      const period = periods.value.get(row.id)!;

      if (period.end !== null && period.end < period.start) {
        result.push({
          code: 'inverted',
          severity: 'error',
          row_ids: [row.id],
          duty_id: row.duty_id,
        });
      }

      if (row.via_dutiable_id !== null) continue;

      const cadence = resolveCadenceFor(row, period.start);

      if (cadence !== null && period.end === null && cadence.end_date < today) {
        result.push({
          code: 'open_ended_stale',
          severity: 'info',
          row_ids: [row.id],
          duty_id: row.duty_id,
          detail: { cadence_id: cadence.id, suggested_end: cadence.end_date },
        });
      }

      // Each edge is measured against its own term: a row covering two cadences would
      // otherwise report its end as a year adrift from the start's term.
      const drift: Record<string, number> = {};
      const cadenceIds: Record<string, string> = {};
      const startCadence = nearestEdge(row, period.start, 'start_date');
      const endCadence = period.end === null ? null : nearestEdge(row, period.end, 'end_date');

      if (startCadence !== null) {
        const startDrift = daysBetween(period.start, startCadence.start_date);

        if (startDrift > 0 && startDrift <= startCadence.threshold_days) {
          drift.start = startDrift;
          cadenceIds.start = startCadence.id;
        }
      }

      if (period.end !== null && endCadence !== null) {
        const endDrift = daysBetween(period.end, endCadence.end_date);

        if (endDrift > 0 && endDrift <= endCadence.threshold_days) {
          drift.end = endDrift;
          cadenceIds.end = endCadence.id;
        }
      }

      if (Object.keys(drift).length > 0) {
        result.push({
          code: 'off_cadence',
          severity: 'info',
          row_ids: [row.id],
          duty_id: row.duty_id,
          detail: {
            cadence_id: cadenceIds.start ?? cadenceIds.end ?? null,
            cadence_ids: cadenceIds,
            drift_days: drift,
          },
        });
      }

      if (period.end !== null) {
        const covered = row.cadence_windows.filter(
          (entry) =>
            entry.startDate <= parseTimelineDate(period.end!) &&
            entry.endDate >= parseTimelineDate(period.start),
        );

        if (covered.length >= 2) {
          result.push({
            code: 'spans_cadences',
            severity: 'info',
            row_ids: [row.id],
            duty_id: row.duty_id,
            detail: {
              count: covered.length,
              cadence_ids: covered.map((entry) => entry.id),
              suggested_start: covered[0].start_date,
              suggested_end: covered[covered.length - 1].end_date,
            },
          });
        }
      }
    }

    result.push(...consecutiveStintFindings());
    result.push(
      ...serverDiagnostics.value.filter((finding) => SERVER_ONLY_CODES.has(finding.code)),
    );

    return result;
  });

  /**
   * Overlaps and shared boundaries, from one walk over each holder's stints on one duty.
   * `tenant_id` is part of the key: an owning-tenant row and a cross-tenant representative
   * row for the same person are legitimately concurrent.
   */
  function consecutiveStintFindings(): TimelineDiagnostic[] {
    const groups = new Map<string, ParsedRow[]>();

    for (const row of rows.value) {
      const key = `${row.duty_id}|${row.holder_id}|${row.tenant_id ?? ''}`;
      const bucket = groups.get(key);
      if (bucket) {
        bucket.push(row);
      } else {
        groups.set(key, [row]);
      }
    }

    const result: TimelineDiagnostic[] = [];

    for (const group of groups.values()) {
      const sorted = [...group].sort((a, b) =>
        periods.value.get(a.id)!.start.localeCompare(periods.value.get(b.id)!.start),
      );

      for (let i = 1; i < sorted.length; i++) {
        const earlier = sorted[i - 1];
        const later = sorted[i];
        const earlierEnd = periods.value.get(earlier.id)!.end;
        const laterStart = periods.value.get(later.id)!.start;
        const detail = { suggested_end: dayBefore(laterStart) };

        if (earlierEnd === null || earlierEnd > laterStart) {
          result.push({
            code: 'overlap',
            severity: 'error',
            row_ids: [earlier.id, later.id],
            duty_id: earlier.duty_id,
            detail,
          });
        } else if (earlierEnd === laterStart) {
          result.push({
            code: 'boundary_shared',
            severity: 'warning',
            row_ids: [earlier.id, later.id],
            duty_id: earlier.duty_id,
            detail,
          });
        }
      }
    }

    return result;
  }

  const affectedRowIds = computed(
    () => new Set(findings.value.flatMap((finding) => finding.row_ids)),
  );

  const counts = computed(() => ({
    error: findings.value.filter((finding) => finding.severity === 'error').length,
    warning: findings.value.filter((finding) => finding.severity === 'warning').length,
    info: findings.value.filter((finding) => finding.severity === 'info').length,
  }));

  return { findings, affectedRowIds, counts };
}

/**
 * The single operation that resolves a finding, or null when there is nothing safe to do
 * automatically.
 *
 * `ex_officio_drift` has none on purpose: a derived row's dates are not its own, so the
 * only real fix is moving its source, which is a decision rather than a repair.
 * `orphan_derived_suspect` has none because a NULL `via_dutiable_id` is indistinguishable
 * from a deliberate manual assignment, and these rows grant real permissions.
 * `spans_cadences` has none because a re-election is not a fault, and widening real dates
 * to term edges would overwrite a deliberate mid-term start.
 */
export function fixOperationFor(finding: TimelineDiagnostic): TimelineOperation | null {
  const detail = (finding.detail ?? {}) as {
    suggested_start?: string;
    suggested_end?: string;
    cadence_id?: string | null;
  };

  switch (finding.code) {
    case 'inverted':
      return { type: 'set_dates', row_ids: [finding.row_ids[0]], end_date: null };

    case 'overlap':
    case 'boundary_shared':
      return detail.suggested_end
        ? { type: 'set_dates', row_ids: [finding.row_ids[0]], end_date: detail.suggested_end }
        : null;

    case 'open_ended_stale':
      return detail.suggested_end
        ? { type: 'close_open_ended', row_ids: finding.row_ids, end_date: detail.suggested_end }
        : null;

    // No `cadence_id`: the planner resolves each edge's own term, which is the only
    // correct answer once a row's two ends sit in different ones.
    case 'off_cadence':
      return {
        type: 'align_to_cadence',
        row_ids: finding.row_ids,
        edges: 'both',
      };

    default:
      return null;
  }
}
