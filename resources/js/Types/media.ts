import type { ComputedRef, InjectionKey } from 'vue';

/** Mirrors App\Support\Media\ImageData. Forms post it back; `id` is what the server attaches. */
export interface ImageData {
  id: number | null;
  url: string;
  thumb: string;
  srcset: string | null;
  width: number | null;
  height: number | null;
  focal_point: string | null;
  alt: string | null;
  author: string | null;
}

/** A photo from a person's library; the viewer sees only what they may use. */
export interface PersonPhoto extends ImageData {
  uses: Array<{
    slot: 'profile' | 'term' | 'curator_lead';
    dutiable_id: string | null;
    label: string | null;
  }>;
  /** Quotes in articles that copied this photo; deleting it empties them too. */
  quotes: number;
  uploaded_by: string | null;
  uploaded_at: string | null;
  can_edit: boolean;
  can_delete: boolean;
}

/** One of the person's own duties, on their profile. */
export interface PhotoTerm {
  id: string;
  duty_name: string;
  institution_name: string | null;
  start_date: string | null;
  end_date: string | null;
  photo_media: ImageData | null;
  curator_lead_photo_media: ImageData | null;
  takes_curator_lead_photo: boolean;
}

export function imageFromSearch(
  document: Record<string, unknown>,
  prefix = 'image',
): ImageData | null {
  const url = document[`${prefix}_display_url`];
  if (typeof url !== 'string' || !url) return null;
  const text = (key: string) =>
    typeof document[`${prefix}_${key}`] === 'string'
      ? (document[`${prefix}_${key}`] as string)
      : null;
  const dimension = (key: string) =>
    typeof document[`${prefix}_${key}`] === 'number'
      ? (document[`${prefix}_${key}`] as number)
      : null;
  return {
    id: null,
    url,
    thumb: typeof document.image === 'string' ? document.image : url,
    srcset: text('srcset'),
    width: dimension('width'),
    height: dimension('height'),
    focal_point: text('focal_point'),
    alt: null,
    author: null,
  };
}

/** Set by the public parser only: the saved `rendered_texts` match what is shown. Editors show unsaved text. */
export const publishedContentKey: InjectionKey<boolean> = Symbol('publishedContent');

/** Server-checked candidates for plain CMS image URLs. */
export const cmsImageSrcsetsKey: InjectionKey<ComputedRef<Record<string, string>>> =
  Symbol('cmsImageSrcsets');
