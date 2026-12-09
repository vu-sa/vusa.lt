/** The gap between an `OverviewSection` header and its body. */
export const SECTION_BODY_GAP_CLASS = 'gap-3';

/** Cancels that gap, so a boxed list's sides meet the header's rule; change both together. */
export const ATTACH_TO_SECTION_RULE_CLASS = '-mt-3';

/** The gap between a record's tabs and its open section. */
export const RECORD_BODY_GAP_CLASS = 'mt-8';

/** Cancels that gap, so a bordered empty section hangs from the tabs' rule; change both together. */
export const ATTACH_TO_RECORD_TABS_CLASS = '-mt-8';

/** A band that sticks under the shell chrome (record tabs, overview chapters); the caller sets its background. */
export const STICKY_UNDER_CHROME_CLASS = [
  'sticky top-[var(--shell-chrome-height,0px)] z-30 backdrop-blur-sm',
  '[.a11y-contrast_&]:bg-background [.a11y-contrast_&]:backdrop-blur-none',
].join(' ');
