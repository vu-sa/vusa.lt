export type RepMetricTrendDirection = 'up' | 'down' | 'flat';

export interface RepMetricTrend {
  direction: RepMetricTrendDirection;
  /** Percentage points since the reference day, signed. */
  delta: number;
}

// Values carry one decimal, so a change under half a point is noise rather than movement.
const FLAT_BELOW = 0.5;

export function repMetricTrend(metric: {
  now: number | null;
  previous?: number | null;
}): RepMetricTrend | null {
  if (metric.now === null || metric.previous === null || metric.previous === undefined) {
    return null;
  }

  const delta = Math.round((metric.now - metric.previous) * 10) / 10;

  return { direction: Math.abs(delta) < FLAT_BELOW ? 'flat' : delta > 0 ? 'up' : 'down', delta };
}
