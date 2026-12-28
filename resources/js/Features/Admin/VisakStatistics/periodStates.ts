import type { StatusRole } from '@/Constants/statuses';

import type { InstitutionActivityBucket, InstitutionPeriodState } from './types';

export interface SquareStatePresentation {
  labelKey: string;
  role: StatusRole;
}

/** Mirrors App\Enums\InstitutionPeriodState; order is the legend's and the stack's. */
export const periodStates: Record<InstitutionPeriodState, SquareStatePresentation> = {
  met: {
    labelKey: 'visak.statistics.states.met',
    role: 'success',
  },
  declared_none: {
    labelKey: 'visak.statistics.states.declared_none',
    role: 'info',
  },
  no_info: {
    labelKey: 'visak.statistics.states.no_info',
    role: 'neutral',
  },
};

export const periodStateOrder: InstitutionPeriodState[] = ['met', 'declared_none', 'no_info'];

/** Mirrors the five Būklės pokyčiai (InstitutionStatusTrendChart) buckets. */
export const activityStates: Record<InstitutionActivityBucket, SquareStatePresentation> = {
  current: {
    labelKey: 'visak.institution_summary.current',
    role: 'success',
  },
  recent_check_in: {
    labelKey: 'activity_requests.recent_check_in',
    role: 'info',
  },
  approaching: {
    labelKey: 'visak.institution_summary.approaching',
    role: 'attention',
  },
  overdue: {
    labelKey: 'visak.institution_summary.overdue',
    role: 'danger',
  },
  no_activity: {
    labelKey: 'visak.institution_summary.no_activity',
    role: 'neutral',
  },
};

export const activityStateOrder: InstitutionActivityBucket[] = [
  'current',
  'recent_check_in',
  'approaching',
  'overdue',
  'no_activity',
];

/** Highest severity wins when summing multiple bodies into one cell under Būklės pokyčiai coloring. */
export const activitySeverityOrder: InstitutionActivityBucket[] = [
  'overdue',
  'approaching',
  'no_activity',
  'recent_check_in',
  'current',
];
