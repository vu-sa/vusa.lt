import type { LogoOrnamentKind } from './types';

// Mirrors AdventCalendar::ROSTER for Storybook.
export const sampleAdventRoster = [
  'logo-knf', 'logo-kf-sa', 'logo-tf', 'logo-mf', 'logo-vm-sa', 'logo-ff-laidas',
  'logo-if', 'logo-gmc', 'logo-startfm', 'logo-ff', 'logo-csklp', 'logo-filf-sa',
  'logo-gmf', 'logo-filf', 'logo-tspmi', 'logo-filf-lape', 'logo-mif-sa', 'logo-khf',
  'logo-varna', 'logo-susa', 'logo-saoc', 'logo-uki', 'logo-efsa', 'logo-turtle',
] as const satisfies readonly (LogoOrnamentKind | null)[];
