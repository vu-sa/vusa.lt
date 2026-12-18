import type { StatusRole } from '@/Constants/statuses';

export type ChartTone = StatusRole | 'cat-1' | 'cat-2' | 'cat-3' | 'cat-4' | 'cat-6';

export interface ChartLegendItem {
  key: string;
  label: string;
  tone?: ChartTone;
  swatchClass?: string;
}

export interface TooltipEntry {
  key: string;
  label: string;
  value: string | number;
  detail?: string;
  tone?: ChartTone;
  swatchClass?: string;
}

/** A person listed in a chart tooltip, e.g. an institution's representatives. */
export interface ChartPerson {
  id: string;
  name: string;
  profile_photo_path: string | null;
  profile_photo_focal_point?: string | null;
}
