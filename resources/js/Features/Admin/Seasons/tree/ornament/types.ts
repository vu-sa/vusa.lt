export const LOGO_KINDS = [
  'logo-antroklubas', 'logo-be-etikeciu', 'logo-chgidk', 'logo-coins', 'logo-csklp', 'logo-debatai',
  'logo-efsa', 'logo-ekologiska', 'logo-esn', 'logo-ff', 'logo-ff-laidas', 'logo-ff-lempute',
  'logo-fiesta', 'logo-filf', 'logo-filf-lape', 'logo-filf-sa', 'logo-gmc', 'logo-gmf',
  'logo-if', 'logo-jek', 'logo-kd', 'logo-kendo', 'logo-kf-sa', 'logo-khf',
  'logo-knf', 'logo-kodi', 'logo-kuratoriai', 'logo-mf', 'logo-midi', 'logo-mif-sa',
  'logo-rasytojai', 'logo-saoc', 'logo-saziningai-sirdis', 'logo-siff', 'logo-smms', 'logo-startfm',
  'logo-susa', 'logo-tf', 'logo-tspmi', 'logo-turtle', 'logo-uki', 'logo-uygl',
  'logo-varna', 'logo-vm-sa', 'logo-zurnalistai',
] as const;

export type LogoOrnamentKind = typeof LOGO_KINDS[number];

export type OrnamentKind = 'bulb' | 'bulb-vusa' | 'straw' | 'straw-tall' | 'straw-garden' | 'paper-star' | 'felt-mitten' | 'ceramic-bell' | 'wood-bird' | LogoOrnamentKind;

export const isLogoKind = (kind: string): kind is LogoOrnamentKind => LOGO_KINDS.some(logo => logo === kind);

/** Every kind there is; which of them someone may hang is the server's to say. */
export const ALL_KINDS: OrnamentKind[] = ['bulb', 'bulb-vusa', 'straw', 'straw-tall', 'straw-garden', 'paper-star', 'felt-mitten', 'ceramic-bell', 'wood-bird', ...LOGO_KINDS];

export const OPEN_LOGO_KINDS = [
  'logo-chgidk', 'logo-midi', 'logo-coins', 'logo-fiesta', 'logo-kd', 'logo-kodi',
  'logo-ff-lempute', 'logo-antroklubas', 'logo-esn', 'logo-kuratoriai', 'logo-saziningai-sirdis', 'logo-debatai',
  'logo-siff', 'logo-smms', 'logo-ekologiska', 'logo-uygl', 'logo-kendo', 'logo-jek',
  'logo-rasytojai', 'logo-zurnalistai', 'logo-be-etikeciu',
] as const satisfies readonly LogoOrnamentKind[];

/** Open logos of clubs and initiatives, grouped apart from VU SA's own in the picker. */
const CLUB_LOGO_KINDS: readonly LogoOrnamentKind[] = [
  'logo-antroklubas', 'logo-esn', 'logo-kuratoriai', 'logo-saziningai-sirdis', 'logo-debatai', 'logo-siff',
  'logo-smms', 'logo-ekologiska', 'logo-uygl', 'logo-kendo', 'logo-jek', 'logo-rasytojai',
  'logo-zurnalistai', 'logo-be-etikeciu',
];

export const ORNAMENT_CATEGORIES: { key: string; kinds: OrnamentKind[] }[] = [
  { key: 'classic', kinds: ['bulb', 'straw', 'straw-tall', 'straw-garden', 'wood-bird', 'paper-star', 'felt-mitten', 'ceramic-bell'] },
  { key: 'vusa', kinds: ['bulb-vusa', ...OPEN_LOGO_KINDS.filter(kind => !CLUB_LOGO_KINDS.includes(kind))] },
  { key: 'clubs', kinds: [...CLUB_LOGO_KINDS] },
];

/** Glass baubles: the plain one in any colour, the VU SA one in its brand colourways. */
export const isBulbKind = (kind: string): kind is 'bulb' | 'bulb-vusa' => kind === 'bulb' || kind === 'bulb-vusa';

/** The VU SA bauble's colourways: the glass, and the logo painted on it — only ever black or white. Mirrors ResolveOrnamentKinds::VUSA_BAUBLE. */
export const VUSA_BAUBLE = [
  { glass: '#bb061e', seal: '#ffffff' },
  { glass: '#ffb113', seal: '#000000' },
  { glass: '#f9f4ee', seal: '#000000' },
  { glass: '#1a1512', seal: '#ffffff' },
] as const;

export const vusaBaubleColorway = (glass: string | null | undefined) =>
  VUSA_BAUBLE.find(way => way.glass === glass?.toLowerCase()) ?? VUSA_BAUBLE[0];

export const vusaSealColor = (glass: string | null | undefined): string => vusaBaubleColorway(glass).seal;

/** Six-stripe Pride rainbow bauble option; stored in `color` as `'rainbow'`. */
export const RAINBOW_BULB_COLOR = 'rainbow';
export const RAINBOW_BULB_STOPS = ['#e40303', '#ff8c00', '#ffed00', '#008026', '#24408e', '#732982'] as const;
export const isRainbowBulb = (color: string | null | undefined): boolean => color?.toLowerCase() === RAINBOW_BULB_COLOR;

/** Solid picker swatches for bulbs; also offered as the second blend colour. */
export const BULB_SOLID_SWATCHES = ['#d94a3d', '#e0a03a', '#f2cf5b', '#5aa469', '#3f86c9', '#7a5cc4', '#d9579b', '#f4f1ea'] as const;

/** Picker swatches for bulbs; includes the rainbow variant and a custom colour picker. */
export const BULB_SWATCHES = [...BULB_SOLID_SWATCHES, RAINBOW_BULB_COLOR] as const;

const BULB_LIGHTNESS = { min: 0.45, max: 0.88 } as const;
const BULB_MIN_CHROMA = 0.04;

const toLinear = (c: number) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
const toGamma = (c: number) => (c <= 0.0031308 ? 12.92 * c : 1.055 * c ** (1 / 2.4) - 0.055);

/**
 * Keeps any picked bauble colour visible on the fir and against the snow: too dark or too pale a
 * colour is pulled into a mid lightness, and a grey gets a hint of its hue. Non-hex values pass through.
 */
export function clampBulbColor(color: string): string {
  const match = /^#([0-9a-f]{6})$/i.exec(color);
  if (!match?.[1]) {
    return color;
  }
  const hex = match[1];
  const [r, g, b] = [0, 2, 4].map(i => toLinear(Number.parseInt(hex.slice(i, i + 2), 16) / 255)) as [number, number, number];

  // sRGB → OKLab (Björn Ottosson).
  const l = Math.cbrt(0.4122214708 * r + 0.5363325363 * g + 0.0514459929 * b);
  const m = Math.cbrt(0.2119034982 * r + 0.6806995451 * g + 0.1073969566 * b);
  const s = Math.cbrt(0.0883024619 * r + 0.2817188376 * g + 0.6299787005 * b);
  const lightness = 0.2104542553 * l + 0.793617785 * m - 0.0040720468 * s;
  let a = 1.9779984951 * l - 2.428592205 * m + 0.4505937099 * s;
  let bb = 0.0259040371 * l + 0.7827717662 * m - 0.808675766 * s;

  const chroma = Math.hypot(a, bb);
  if (chroma < BULB_MIN_CHROMA && chroma > 1e-6) {
    a *= BULB_MIN_CHROMA / chroma;
    bb *= BULB_MIN_CHROMA / chroma;
  }
  const L = Math.min(BULB_LIGHTNESS.max, Math.max(BULB_LIGHTNESS.min, lightness));
  if (L === lightness && chroma >= BULB_MIN_CHROMA) {
    return color.toLowerCase();
  }

  // OKLab → sRGB.
  const l3 = (L + 0.3963377774 * a + 0.2158037573 * bb) ** 3;
  const m3 = (L - 0.1055613458 * a - 0.0638541728 * bb) ** 3;
  const s3 = (L - 0.0894841775 * a - 1.291485548 * bb) ** 3;
  const rgb = [
    4.0767416621 * l3 - 3.3077115913 * m3 + 0.2309699292 * s3,
    -1.2684380046 * l3 + 2.6097574011 * m3 - 0.3413193965 * s3,
    -0.0041960863 * l3 - 0.7034186147 * m3 + 1.707614701 * s3,
  ];
  return `#${rgb.map(c => Math.round(Math.min(1, Math.max(0, toGamma(c))) * 255).toString(16).padStart(2, '0')).join('')}`;
}
