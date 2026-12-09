import type { StatusRole } from '@/Constants/statuses';

import type { InstitutionActivityBucket, InstitutionPeriodState } from './types';

export interface SquareStatePresentation {
  labelKey: string;
  role: StatusRole;
  /** SVG classes: surface fill, role border and ink, so a square reads without the legend's colour. */
  squareClass: string;
  /** A body nobody represents (or hovered): the same fill, its outline in the state's ink so dashes read. */
  unstaffedClass: string;
  inkClass: string;
}

/** Mirrors App\Enums\InstitutionPeriodState; order is the legend's and the stack's. */
export const periodStates: Record<InstitutionPeriodState, SquareStatePresentation> = {
  met: {
    labelKey: 'visak.statistics.states.met',
    role: 'success',
    squareClass: 'fill-status-success-surface stroke-status-success-border',
    unstaffedClass: 'fill-status-success-surface stroke-status-success',
    inkClass: 'fill-status-success',
  },
  declared_none: {
    labelKey: 'visak.statistics.states.declared_none',
    role: 'info',
    squareClass: 'fill-status-info-surface stroke-status-info-border',
    unstaffedClass: 'fill-status-info-surface stroke-status-info',
    inkClass: 'fill-status-info',
  },
  no_info: {
    labelKey: 'visak.statistics.states.no_info',
    role: 'attention',
    squareClass: 'fill-status-attention-surface stroke-status-attention-border',
    unstaffedClass: 'fill-status-attention-surface stroke-status-attention',
    inkClass: 'fill-status-attention',
  },
};

export const periodStateOrder: InstitutionPeriodState[] = ['met', 'declared_none', 'no_info'];

/** Mirrors the five Būklės pokyčiai (InstitutionStatusTrendChart) buckets. */
export const activityStates: Record<InstitutionActivityBucket, SquareStatePresentation> = {
  current: {
    labelKey: 'visak.institution_summary.current',
    role: 'success',
    squareClass: 'fill-status-success-surface stroke-status-success-border',
    unstaffedClass: 'fill-status-success-surface stroke-status-success',
    inkClass: 'fill-status-success',
  },
  recent_check_in: {
    labelKey: 'activity_requests.recent_check_in',
    role: 'info',
    squareClass: 'fill-status-info-surface stroke-status-info-border',
    unstaffedClass: 'fill-status-info-surface stroke-status-info',
    inkClass: 'fill-status-info',
  },
  approaching: {
    labelKey: 'visak.institution_summary.approaching',
    role: 'attention',
    squareClass: 'fill-status-attention-surface stroke-status-attention-border',
    unstaffedClass: 'fill-status-attention-surface stroke-status-attention',
    inkClass: 'fill-status-attention',
  },
  overdue: {
    labelKey: 'visak.institution_summary.overdue',
    role: 'danger',
    squareClass: 'fill-status-danger-surface stroke-status-danger-border',
    unstaffedClass: 'fill-status-danger-surface stroke-status-danger',
    inkClass: 'fill-status-danger',
  },
  no_activity: {
    labelKey: 'visak.institution_summary.no_activity',
    role: 'neutral',
    squareClass: 'fill-status-neutral-surface stroke-status-neutral-border',
    unstaffedClass: 'fill-status-neutral-surface stroke-status-neutral',
    inkClass: 'fill-status-neutral',
  },
};

export const activityStateOrder: InstitutionActivityBucket[] = ['current', 'recent_check_in', 'approaching', 'overdue', 'no_activity'];

/** Highest severity wins when summing multiple bodies into one cell under Būklės pokyčiai coloring. */
export const activitySeverityOrder: InstitutionActivityBucket[] = ['overdue', 'approaching', 'no_activity', 'recent_check_in', 'current'];
