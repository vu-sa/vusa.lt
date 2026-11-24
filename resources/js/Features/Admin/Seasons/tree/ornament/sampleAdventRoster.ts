import type { LogoOrnamentKind } from './types';

// Mirrors AdventCalendar::ROSTER for Storybook.
export const sampleAdventRoster = [
  'logo-knf', 'logo-mf', 'logo-varna', 'logo-gmc', 'logo-if', 'logo-tf',
  'logo-filf', 'logo-vm', 'logo-tspmi', 'logo-ff', 'logo-gmf', 'logo-vm-sa',
  'logo-saziningai', 'logo-csklp', null, null, null, null,
  null, null, null, null, null, null,
] as const satisfies readonly (LogoOrnamentKind | null)[];
