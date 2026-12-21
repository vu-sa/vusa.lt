/** The glass alone, for a panel made of cells: put on the frame it would also fill the gap a short last row leaves. */
export const PANEL_GROUND_CLASS = 'bg-card/25 backdrop-blur-sm [.a11y-contrast_&]:bg-card [.a11y-contrast_&]:backdrop-blur-none';

/** The glassy ground of a closed panel: something you act on. Open ruled lists, which are only read, go without. */
export const PANEL_CLASS = `overflow-hidden rounded-sm border border-border ${PANEL_GROUND_CLASS}`;
