import type { LogoOrnamentKind } from './types';

// Mirrors AdventCalendar::ROSTER for Storybook.
export const sampleAdventRoster = [
  'logo-knf',
  'logo-varna',
  'logo-filf-lape',
  'logo-mf',
  'logo-vm-sa',
  'logo-ff-laidas',
  'logo-if',
  'logo-gmc',
  'logo-startfm',
  'logo-ff',
  'logo-csklp',
  'logo-filf-sa',
  'logo-gmf',
  'logo-filf',
  'logo-tspmi',
  'logo-tf',
  'logo-mif-sa',
  'logo-khf',
  'logo-kf-sa',
  'logo-susa',
  'logo-efsa',
  'logo-uki',
  'logo-saoc',
  'logo-turtle',
] as const satisfies readonly (LogoOrnamentKind | null)[];
