/** The glassy ground of a closed panel: something you act on. Open ruled lists, which are only read, go without. */
export const PANEL_CLASS = [
  'overflow-hidden rounded-sm border border-border bg-card/25 backdrop-blur-sm',
  '[.a11y-contrast_&]:bg-card [.a11y-contrast_&]:backdrop-blur-none',
].join(' ');
