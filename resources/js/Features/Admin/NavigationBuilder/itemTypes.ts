import type { AdminNavigationExtraAttributes } from './types';

export type NavigationItemType = NonNullable<AdminNavigationExtraAttributes['type']>;
type Attribute = keyof AdminNavigationExtraAttributes & string;

/** What each type can show. `NavigationRequest::TYPE_ATTRIBUTES` drops the rest on save. */
const TYPE_ATTRIBUTES: Record<NavigationItemType, readonly Attribute[]> = {
  link: ['new_tab', 'description', 'icon', 'small_text', 'badge_variant', 'featured'],
  card: [
    'new_tab',
    'description',
    'eyebrow',
    'cta',
    'small_text',
    'badge_variant',
    'image',
    'image_focal',
    'image_height',
    'image_overlay',
    'image_blur',
    'image_gradient',
  ],
  heading: ['new_tab', 'icon'],
  divider: [],
};

const SHARED_ATTRIBUTES: readonly Attribute[] = ['type', 'location', 'column', 'col_span', 'cols'];

export function typeShows(type: NavigationItemType | undefined, attribute: Attribute): boolean {
  return TYPE_ATTRIBUTES[type ?? 'link'].includes(attribute);
}

/** The attributes as they will be saved: values a former type left behind are ignored. */
export function shownAttributes(
  extra: AdminNavigationExtraAttributes,
): AdminNavigationExtraAttributes {
  return Object.fromEntries(
    Object.entries(extra).filter(
      ([key]) => SHARED_ATTRIBUTES.includes(key) || typeShows(extra.type, key),
    ),
  );
}
