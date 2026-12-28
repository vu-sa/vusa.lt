import { trans as $t } from 'laravel-vue-i18n';
/**
 * Row layout for the meetings Gantt: optional group header rows (padalinys, institution type or
 * when the next meeting is) and institution rows with their positions. Grouped by type, an institution with several types
 * gets a row in each, so row keys are `<group>::<institution>`, never the bare institution id.
 */
import { computed, type ComputedRef, type Ref } from 'vue';

import type { GanttGroupBy } from '@/Components/Graphs/composables/useGanttSettings';

import { horizontalScrollbarSize } from '../scrollbarSize';

export const GANTT_ROW_HEIGHT = 28;
export const GANTT_AXIS_HEIGHT = 22;
/** Room below the last row so overlay scrollbars float clear of it instead of covering its line. */
export const OVERLAY_SCROLLBAR_CLEARANCE_PX = 14;

const UNTYPED_GROUP = '__untyped__';

const UPCOMING_GROUPS = [
  'this_week',
  'next_week',
  'this_month',
  'later',
  'past',
  'no_info',
] as const;
type UpcomingGroup = (typeof UPCOMING_GROUPS)[number];

const DAY_MS = 24 * 60 * 60 * 1000;

function upcomingGroupOf(meta: GanttInstitutionMeta | undefined, now: Date): UpcomingGroup {
  if (!meta?.next_meeting_date) {
    return meta?.last_meeting_date || meta?.last_activity_at || meta?.has_check_ins
      ? 'past'
      : 'no_info';
  }

  const startOfWeek = new Date(
    now.getFullYear(),
    now.getMonth(),
    now.getDate() - ((now.getDay() + 6) % 7),
  );
  const next = new Date(meta.next_meeting_date).getTime();

  if (next < startOfWeek.getTime() + 7 * DAY_MS) return 'this_week';
  if (next < startOfWeek.getTime() + 14 * DAY_MS) return 'next_week';
  if (next < new Date(now.getFullYear(), now.getMonth() + 1, 1).getTime()) return 'this_month';
  return 'later';
}

export interface GanttInstitutionMeta {
  id: string | number;
  tenant_id?: string | number;
  types?: Array<{ id: string | number; title?: string | null }>;
  is_related?: boolean;
  relationship_direction?: 'outgoing' | 'incoming' | 'mutual';
  authorized?: boolean;
  source_institution_id?: string;
  last_meeting_date?: string | null;
  next_meeting_date?: string | null;
  last_activity_at?: string | null;
  has_check_ins?: boolean;
}

export interface LayoutRow {
  key: string;
  type: 'group' | 'institution';
  /** Header text for group rows */
  label?: string;
  institutionId?: string | number;
  isRelated?: boolean;
  relationshipDirection?: 'outgoing' | 'incoming' | 'mutual';
  authorized?: boolean;
  sourceInstitutionId?: string;
  top: number;
  height: number;
}

export interface GanttLayoutOptions {
  groupBy: Ref<GanttGroupBy>;
  /** Container height prop: '100%' in focus mode, otherwise sized to the rows up to `maxHeight` */
  height: () => string | undefined;
  maxHeight?: number;
  /** Reference date for the upcoming sections; injectable for tests */
  now?: () => Date;
}

export interface GanttLayoutData {
  /** Filtered institution ids in display order */
  institutions: ComputedRef<Array<string | number>>;
  institutionsMeta: () => GanttInstitutionMeta[] | undefined;
  tenantNames: ComputedRef<Record<string | number, string>>;
}

interface Group {
  id: string;
  label: string;
  institutionIds: Array<string | number>;
}

export function useGanttLayout(options: GanttLayoutOptions, data: GanttLayoutData) {
  const metaById = computed(() => {
    const map = new Map<string, GanttInstitutionMeta>();
    for (const institution of data.institutionsMeta() ?? []) {
      map.set(String(institution.id), institution);
    }
    return map;
  });

  const groups = computed<Group[] | null>(() => {
    const ids = data.institutions.value;
    const byGroup = new Map<string, Group>();
    const add = (id: string, label: string, institutionId: string | number) => {
      const group = byGroup.get(id) ?? { id, label, institutionIds: [] };
      group.institutionIds.push(institutionId);
      byGroup.set(id, group);
    };

    switch (options.groupBy.value) {
      case 'tenant':
        for (const id of ids) {
          const tenantId = metaById.value.get(String(id))?.tenant_id;
          const key = tenantId == null ? UNTYPED_GROUP : String(tenantId);
          add(
            key,
            tenantId == null ? '—' : (data.tenantNames.value[tenantId] ?? String(tenantId)),
            id,
          );
        }
        break;
      case 'type':
        for (const id of ids) {
          const types = metaById.value.get(String(id))?.types ?? [];
          if (types.length === 0) {
            add(UNTYPED_GROUP, $t('Be tipo'), id);
          }
          for (const type of types) {
            add(String(type.id), type.title || String(type.id), id);
          }
        }
        break;
      case 'upcoming': {
        const now = options.now?.() ?? new Date();
        for (const id of ids) {
          const group = upcomingGroupOf(metaById.value.get(String(id)), now);
          add(group, $t(`visak.gantt.upcoming_groups.${group}`), id);
        }
        // Time order, not alphabetical.
        return UPCOMING_GROUPS.flatMap((group) => byGroup.get(group) ?? []);
      }
      default:
        return null;
    }

    return Array.from(byGroup.values()).sort((a, b) => {
      if (a.id === UNTYPED_GROUP) return 1;
      if (b.id === UNTYPED_GROUP) return -1;
      return a.label.localeCompare(b.label);
    });
  });

  const institutionRow = (
    key: string,
    institutionId: string | number,
  ): Omit<LayoutRow, 'top' | 'height'> => {
    const meta = metaById.value.get(String(institutionId));
    return {
      key,
      type: 'institution',
      institutionId,
      isRelated: meta?.is_related,
      relationshipDirection: meta?.relationship_direction,
      authorized: meta?.authorized,
      sourceInstitutionId: meta?.source_institution_id,
    };
  };

  const layoutRows = computed<LayoutRow[]>(() => {
    const rows: Array<Omit<LayoutRow, 'top' | 'height'>> = [];

    if (groups.value) {
      for (const group of groups.value) {
        const groupKey = `__group__:${options.groupBy.value}:${group.id}`;
        rows.push({ key: groupKey, type: 'group', label: group.label });
        for (const id of group.institutionIds) {
          rows.push(institutionRow(`${groupKey}::${id}`, id));
        }
      }
    } else {
      for (const id of data.institutions.value) {
        rows.push(institutionRow(`::${id}`, id));
      }
    }

    return rows.map((row, index) => ({
      ...row,
      top: index * GANTT_ROW_HEIGHT,
      height: GANTT_ROW_HEIGHT,
    }));
  });

  /** Every row an institution appears on — more than one when grouped by type. */
  const rowKeysByInstitution = computed(() => {
    const map = new Map<string, string[]>();
    for (const row of layoutRows.value) {
      if (row.type !== 'institution') continue;
      const id = String(row.institutionId);
      const keys = map.get(id) ?? [];
      keys.push(row.key);
      map.set(id, keys);
    }
    return map;
  });

  const topByKey = computed(() => new Map(layoutRows.value.map((row) => [row.key, row.top])));

  const rowTop = (key: string | number) => topByKey.value.get(String(key)) ?? 0;
  const rowHeightFor = (_key?: string | number) => GANTT_ROW_HEIGHT;
  const rowCenter = (key: string | number) => rowTop(key) + GANTT_ROW_HEIGHT / 2;

  const contentHeight = computed(() => layoutRows.value.length * GANTT_ROW_HEIGHT);

  const overlayScrollbarClearance = computed(() =>
    horizontalScrollbarSize() === 0 ? OVERLAY_SCROLLBAR_CLEARANCE_PX : 0,
  );

  // Outer borders (2px), the axis bottom border (1px) and the horizontal scrollbar strip (classic
  // chrome or bottom clearance for overlay scrollbars); keeps one row's height when filters hide all rows.
  const naturalHeight = computed(
    () =>
      Math.max(GANTT_ROW_HEIGHT, contentHeight.value) +
      GANTT_AXIS_HEIGHT +
      3 +
      horizontalScrollbarSize() +
      overlayScrollbarClearance.value,
  );

  const containerHeight = computed(() => {
    const height = options.height();
    if (height === '100%') {
      return undefined;
    }
    if (height) {
      return height;
    }

    return `${Math.min(naturalHeight.value, options.maxHeight ?? Infinity)}px`;
  });

  return {
    layoutRows,
    rowKeysByInstitution,
    rowTop,
    rowHeightFor,
    rowCenter,
    contentHeight,
    overlayScrollbarClearance,
    naturalHeight,
    containerHeight,
  };
}
