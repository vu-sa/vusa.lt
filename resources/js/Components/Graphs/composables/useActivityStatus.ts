import { trans } from 'laravel-vue-i18n';

import type { StatusRole } from '@/Constants/statuses';

import type { RepresentativeActivityCategory } from '../types';

/** The five backend categories fold into four levels ('today' and 'week' are both active). */
export type ActivityLevel = 'active' | 'recent' | 'stale' | 'never';

export function getActivityLevel(
  category: RepresentativeActivityCategory | undefined,
): ActivityLevel | null {
  if (!category) return null;

  switch (category) {
    case 'today':
    case 'week':
      return 'active';
    case 'month':
      return 'recent';
    case 'stale':
      return 'stale';
    case 'never':
      return 'never';
    default:
      return null;
  }
}

const LEVEL_ROLES: Record<ActivityLevel, StatusRole> = {
  active: 'success',
  recent: 'attention',
  stale: 'neutral',
  never: 'danger',
};

export function getActivityRole(category: RepresentativeActivityCategory | undefined): StatusRole {
  const level = getActivityLevel(category);
  return level ? LEVEL_ROLES[level] : 'neutral';
}

/** Ring colour for the D3 Gantt, which sets SVG attributes rather than classes. */
export function getActivityRingColor(
  category: RepresentativeActivityCategory | undefined,
): string | null {
  return getActivityLevel(category) ? `var(--status-${getActivityRole(category)})` : null;
}

export function getActivityLabel(category: RepresentativeActivityCategory | undefined): string {
  if (!category) return '';
  return trans(`activity.status.${category}`);
}

export function isDutyCurrentlyActive(startDate: Date, endDate: Date | null): boolean {
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  const start = new Date(startDate);
  start.setHours(0, 0, 0, 0);

  if (start > today) return false;

  if (!endDate) return true;

  const end = new Date(endDate);
  end.setHours(0, 0, 0, 0);

  return end >= today;
}
