import type { ImageGrid, PhotoGalleryGrid } from '@/Types/contentParts';

export interface PickedImage {
  src: string;
  alt: string;
  title: string;
}

export type GridImage = ImageGrid['json_content'][number];
export type GalleryImage = PhotoGalleryGrid['json_content'][number];

/** Which key holds the image URL, and what a new tile starts with, per block type. */
export const imageLists = {
  'image-grid': {
    srcKey: 'image',
    createItem: (): GridImage => ({ colspan: 'col-span-2', image: '', alt: '', title: '' }),
  },
  'photo-gallery': {
    srcKey: 'src',
    createItem: (): GalleryImage => ({ src: '', alt: '', heightClass: 'h-52', decorations: [] }),
  },
} as const;

/** Only the image fields, so replacing an image keeps the tile's size, focal point and decorations. */
function imageFields(srcKey: string, image: PickedImage) {
  return { [srcKey]: image.src, alt: image.alt, title: image.title };
}

export function patchItem<T extends object>(
  items: readonly T[],
  index: number,
  patch: object,
): T[] {
  return items.map((item, current) => (current === index ? { ...item, ...patch } : item));
}

export function addImage<T extends object>(
  items: readonly T[],
  srcKey: string,
  createItem: () => T,
  image: PickedImage,
): T[] {
  return [...items, { ...createItem(), ...imageFields(srcKey, image) }];
}

export function replaceImage<T extends object>(
  items: readonly T[],
  index: number,
  srcKey: string,
  image: PickedImage,
): T[] {
  return patchItem(items, index, imageFields(srcKey, image));
}

export function moveItem<T>(items: readonly T[], from: number, to: number): T[] {
  const next = [...items];
  next.splice(to, 0, ...next.splice(from, 1));
  return next;
}

/** The last image stays: both blocks need at least one. */
export function removeItem<T>(items: readonly T[], index: number): T[] {
  return items.length <= 1 ? [...items] : items.filter((_, current) => current !== index);
}
