import type { ImageData, PhotoTerm } from '@/Types/media';

/** One place on the site that shows a photo of the person. */
export interface PhotoPlace {
  key: string;
  term: PhotoTerm | null;
  slot: 'profile' | 'photo' | 'curator_lead_photo';
  /** The photo chosen for this place itself. */
  image: ImageData | null;
  /** Whose photo is shown while this place has none of its own. */
  parent: string | null;
}

export const photoPlaces = (profile: ImageData | null, terms: PhotoTerm[]): PhotoPlace[] => [
  { key: 'profile', term: null, slot: 'profile', image: profile, parent: null },
  ...terms.flatMap((term): PhotoPlace[] => [
    { key: term.id, term, slot: 'photo', image: term.photo_media, parent: 'profile' },
    ...(term.takes_curator_lead_photo
      ? [
          {
            key: `${term.id}-lead`,
            term,
            slot: 'curator_lead_photo' as const,
            image: term.curator_lead_photo_media,
            parent: term.id,
          },
        ]
      : []),
  ]),
];

export type PhotoChoices = Record<string, number | null>;

export const currentChoices = (places: PhotoPlace[]): PhotoChoices =>
  Object.fromEntries(places.map((place) => [place.key, place.image?.id ?? null]));

/** The photo a visitor sees in a place: its own, or the one it falls back to. */
export const shownPhoto = (
  places: PhotoPlace[],
  choices: PhotoChoices,
  key: string | null,
): number | null => {
  if (key === null) return null;
  const parent = places.find((place) => place.key === key)?.parent ?? null;

  return choices[key] ?? shownPhoto(places, choices, parent);
};
