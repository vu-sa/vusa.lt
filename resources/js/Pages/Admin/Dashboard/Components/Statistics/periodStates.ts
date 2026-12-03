import type { StatusRole } from '@/Constants/statuses';

import type { InstitutionPeriodState } from './types';

interface PeriodStatePresentation {
  labelKey: string;
  role: StatusRole;
  /** SVG classes: surface fill, role border and ink, so a square reads without the legend's colour. */
  squareClass: string;
  /** A body nobody represents: the same fill, its outline in the state's ink so the dashes read. */
  unstaffedClass: string;
  inkClass: string;
}

/** Mirrors App\Enums\InstitutionPeriodState; order is the legend's and the stack's. */
export const periodStates: Record<InstitutionPeriodState, PeriodStatePresentation> = {
  met: { labelKey: 'visak.statistics.states.met', role: 'success', squareClass: 'fill-status-success-surface stroke-status-success-border', unstaffedClass: 'fill-status-success-surface stroke-status-success', inkClass: 'fill-status-success' },
  declared_none: { labelKey: 'visak.statistics.states.declared_none', role: 'info', squareClass: 'fill-status-info-surface stroke-status-info-border', unstaffedClass: 'fill-status-info-surface stroke-status-info', inkClass: 'fill-status-info' },
  no_info: { labelKey: 'visak.statistics.states.no_info', role: 'attention', squareClass: 'fill-status-attention-surface stroke-status-attention-border', unstaffedClass: 'fill-status-attention-surface stroke-status-attention', inkClass: 'fill-status-attention' },
};

export const periodStateOrder: InstitutionPeriodState[] = ['met', 'declared_none', 'no_info'];
