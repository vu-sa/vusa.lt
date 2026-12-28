import type { ImageData } from '@/Types/media';

interface PhotoPivot {
  additional_photo?: string | null;
  additional_photo_focal_point?: string | null;
  photo_media?: ImageData | null;
}

export interface ContactWithPhoto {
  profile_photo_media?: ImageData | null;
  profile_photo_path?: string | null;
  profile_photo_focal_point?: string | null;
  duties?: Array<{ pivot?: unknown }> | Record<string, { pivot?: unknown }>;
  pivot?: unknown;
}

function photoSource(
  media: ImageData | null | undefined,
  url?: string | null,
  focal?: string | null,
) {
  return {
    url: media?.url || url || '',
    media: media ?? null,
    focal: media?.focal_point ?? focal ?? '50% 30%',
  };
}

/**
 * The first assignment decides: its own photo wins, otherwise the profile photo. Url, srcset and
 * focal point always come from the same photo. Object.values since `duties` may be keyed.
 */
export function contactPhoto(contact: ContactWithPhoto) {
  const pivot = (Object.values(contact.duties ?? []).find((duty) => duty.pivot)?.pivot ??
    contact.pivot) as PhotoPivot | undefined;

  if (pivot?.photo_media?.url || pivot?.additional_photo) {
    return photoSource(
      pivot.photo_media,
      pivot.additional_photo,
      pivot.additional_photo_focal_point,
    );
  }

  return photoSource(
    contact.profile_photo_media,
    contact.profile_photo_path,
    contact.profile_photo_focal_point,
  );
}
