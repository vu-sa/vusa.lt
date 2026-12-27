/** A theme token, seen through at `percent`. */
export function tint(token: string, percent: number): string {
  return `color-mix(in oklab, var(--${token}) ${percent}%, transparent)`;
}

export interface GanttColors {
  // Meeting dots - status-based colors
  meetingComplete: string;
  meetingIncomplete: string;
  meetingNoItems: string;
  meetingUnauthorized: string;
  // Meeting alignment colors (for complete meetings)
  meetingAligned: string; // All votes aligned with student position
  meetingMixed: string; // Some aligned, some not
  meetingMisaligned: string; // None aligned
  /** Drawn on a mark of any of the three, and around it. */
  meetingMarkInk: string;

  // Check-in visualization
  checkInFill: string;
  checkInStroke: string;
  checkInIcon: string;
  checkInIconOpacity: number;

  // Safety bands around meetings
  safetyBandStart: string;
  safetyBandMid: string;
  safetyBandEnd: string;
  safetyBandFlat: string;
  safetyBandStroke: string;

  // Today line
  todayLine: string;

  // Hover effects
  hoverLine: string;
  hoverCircle: string;
  rowHover: string;

  // Drag selection
  selection: string;
  selectionFill: string;
  selectionStripe: string;

  // Vacation periods
  vacationSummer: string;
  vacationWinter: string;
  vacationEaster: string;
  vacationDefault: string;
  vacationSummerStroke: string;
  vacationWinterStroke: string;
  vacationEasterStroke: string;
  vacationDefaultStroke: string;
  vacationSolidBg: string;

  // Row backgrounds
  zebraEven: string;
  zebraOdd: string;
  tenantRow: string;
  inactiveStripe: string;

  // Grid and axis
  gridLine: string;
  sundayMark: string;
  yearMarker: string;
  axisText: string;

  // Tooltips
  tooltipBg: string;
  tooltipText: string;
  tooltipBorder: string;

  // Center line indicator
  centerLine: string;
  centerDateBg: string;
  centerDateText: string;
  centerDateBorder: string;
  centerButtonHover: string;

  // Members' avatars
  memberFill: string;
  memberStroke: string;
  memberText: string;

  // Month headers
  monthHeaderText: string;

  // Axis background (solid, for sticky header)
  axisBg: string;

  // Open activity requests: the asked-about span and records-requested meetings
  activityRequest: string;
  activityRequestFill: string;
  activityRequestChipBg: string;
}

/** Theme tokens for the d3 charts. SVG attributes resolve `var()`, so one set serves both themes without a redraw. */
export const ganttColors: GanttColors = {
  // Meetings
  meetingComplete: 'var(--foreground)',
  meetingIncomplete: 'var(--status-attention)',
  meetingNoItems: 'var(--status-attention)',
  meetingUnauthorized: 'var(--muted-foreground)',
  meetingAligned: 'var(--vote-good)',
  meetingMixed: 'var(--vote-mid)',
  meetingMisaligned: 'var(--vote-bad)',
  meetingMarkInk: 'var(--background)',

  // Check-ins
  checkInFill: tint('status-attention', 12),
  checkInStroke: tint('status-attention', 40),
  checkInIcon: 'var(--status-attention)',
  checkInIconOpacity: 0.85,

  // Safety bands around meetings
  safetyBandStart: 'transparent',
  safetyBandMid: tint('plot-good', 15),
  safetyBandEnd: 'transparent',
  safetyBandFlat: tint('plot-good', 10),
  safetyBandStroke: tint('plot-good', 32),

  // The current time is the brand's one mark (css.md)
  todayLine: tint('brand', 80),

  // Hover and drag selection
  hoverLine: tint('foreground', 22),
  hoverCircle: tint('status-info', 85),
  rowHover: tint('status-info', 7),
  selection: 'var(--status-info)',
  selectionFill: tint('status-info', 12),
  selectionStripe: tint('status-info', 40),

  // Vacations: a hue per season, so they read as different kinds
  vacationSummer: tint('cat-3', 7),
  vacationWinter: tint('cat-1', 7),
  vacationEaster: tint('cat-4', 7),
  vacationDefault: tint('muted-foreground', 7),
  vacationSummerStroke: tint('cat-3', 24),
  vacationWinterStroke: tint('cat-1', 24),
  vacationEasterStroke: tint('cat-4', 24),
  vacationDefaultStroke: tint('muted-foreground', 24),
  vacationSolidBg: 'var(--background)',

  // Rows
  zebraEven: tint('foreground', 1),
  zebraOdd: 'transparent',
  tenantRow: 'var(--muted)',
  inactiveStripe: tint('status-danger', 22),

  // Grid and axis
  gridLine: tint('muted-foreground', 10),
  sundayMark: tint('muted-foreground', 6),
  yearMarker: tint('foreground', 16),
  axisText: 'var(--muted-foreground)',
  axisBg: 'var(--background)',
  monthHeaderText: 'var(--muted-foreground)',

  // Tooltip and the date in the middle
  tooltipBg: 'var(--popover)',
  tooltipText: 'var(--popover-foreground)',
  tooltipBorder: 'var(--border)',
  centerLine: tint('muted-foreground', 60),
  centerDateBg: 'var(--popover)',
  centerDateText: 'var(--popover-foreground)',
  centerDateBorder: 'var(--border)',
  centerButtonHover: tint('foreground', 25),

  // Members
  memberFill: 'var(--muted)',
  memberStroke: 'var(--input)',
  memberText: 'var(--foreground)',

  // An asked, unanswered request
  activityRequest: 'var(--status-info)',
  activityRequestFill: tint('status-info', 14),
  activityRequestChipBg: 'var(--popover)',
};
