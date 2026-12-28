/**
 * The looks a logo ornament can be dressed in: its material, the string it hangs on and the
 * border of its greeting card. Plywood, twine and straw are everyone's; the rest are earned —
 * the first pair by a rep whose own institutions are all green, the second by a padalinys.
 */
export const FINISHES = ['plywood', 'gilded', 'porcelain', 'stained-glass', 'crystal'] as const;
export const CORDS = ['twine', 'candy', 'ribbon', 'gold', 'beads'] as const;
export const BORDERS = ['straw', 'snow', 'fir', 'juosta', 'gilded'] as const;

export type OrnamentFinish = (typeof FINISHES)[number];
export type OrnamentCord = (typeof CORDS)[number];
export type CardBorder = (typeof BORDERS)[number];

export type PremiumTier = 'everyone' | 'personal' | 'padalinys';

/** Which tier opens each look, in the order the picker lists them. */
export const PREMIUM_TIERS = {
  finish: {
    everyone: ['plywood'],
    personal: ['gilded', 'porcelain'],
    padalinys: ['stained-glass', 'crystal'],
  },
  cord: { everyone: ['twine'], personal: ['candy', 'ribbon'], padalinys: ['gold', 'beads'] },
  border: { everyone: ['straw'], personal: ['snow', 'fir'], padalinys: ['juosta', 'gilded'] },
} as const satisfies {
  finish: Record<PremiumTier, readonly OrnamentFinish[]>;
  cord: Record<PremiumTier, readonly OrnamentCord[]>;
  border: Record<PremiumTier, readonly CardBorder[]>;
};

/** The colour a card's frame takes with each border. */
export const CARD_FRAME: Record<CardBorder, string> = {
  straw: 'var(--season-straw)',
  snow: 'var(--season-fir-frost)',
  fir: 'var(--season-fir-light)',
  juosta: 'var(--season-hat)',
  gilded: '#c9a040',
};

/** Which tier opens a look. */
export const tierOf = (look: keyof typeof PREMIUM_TIERS, option: string): PremiumTier =>
  (Object.keys(PREMIUM_TIERS[look]) as PremiumTier[]).find((tier) =>
    (PREMIUM_TIERS[look][tier] as readonly string[]).includes(option),
  ) ?? 'everyone';
