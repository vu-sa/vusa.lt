import type { ThumbnailOrnament } from './SeasonTreeThumbnail.vue';

/** A tree with a few dozen ornaments on it, for stories. */
export const sampleOrnaments: ThumbnailOrnament[] = Array.from({ length: 36 }, (_, i) => {
  const row = Math.floor(i / 6);
  const y = 0.3 + row * 0.1;
  const half = 0.07 + row * 0.045;
  const kinds = [
    'bulb',
    'straw',
    'paper-star',
    'logo-knf',
    'ceramic-bell',
    'logo-if',
    'wood-bird',
    'logo-tf',
  ] as const;
  const colors = ['#d94a3d', '#3f86c9', '#e0a03a', '#5aa469', '#7a5cc4', '#d9579b'];
  const kind = kinds[i % kinds.length] ?? 'bulb';
  return {
    kind,
    color: kind === 'bulb' ? (colors[(i * 5) % 6] ?? null) : null,
    string_length: 36 + ((i * 7) % 30),
    x: 0.5 - half + ((i % 6) / 5) * half * 2,
    y: y + ((i * 3) % 5) * 0.008,
  };
});
