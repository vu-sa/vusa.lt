import type { NavBadgeVariant, NavLink } from '@/Components/Public/Nav/types';

/**
 * The raw shape returned by `NavigationService::getTreeForAdmin()` — unlike the public
 * `NavItem`/`NavLink` shape (`Components/Public/Nav/types.ts`), `extra_attributes` stays
 * nested (not hoisted to top-level keys) and every column is present, even empty ones,
 * so the builder always has exactly 3 drop targets per root.
 */
export interface AdminNavigationExtraAttributes {
  type?: 'link' | 'card' | 'heading' | 'divider';
  /** Which menu a root (and, tagged the same way, its children) belongs to. Absent means 'header'. */
  location?: 'header' | 'footer';
  column?: 1 | 2 | 3;
  col_span?: 1 | 2 | 3;
  cols?: 1 | 2 | 3;
  /** Root items only — dropdown width, independent of column count. Defaults to `wide`. */
  icon?: string | null;
  description?: string;
  small_text?: string;
  badge_variant?: NavBadgeVariant;
  featured?: boolean;
  new_tab?: boolean;
  image?: string | null;
  eyebrow?: string;
  cta?: string;
  image_height?: NavLink['image_height'];
  image_overlay?: 'none' | 'light' | 'medium' | 'heavy';
  image_blur?: 0 | 2 | 4 | 8;
  image_focal?: string;
  image_gradient?: 'none' | 'bottom' | 'full';
  [key: string]: unknown;
}

export interface AdminNavigationLink {
  id: number;
  name: string | null;
  url: string;
  parent_id: number;
  lang: string;
  order: number;
  is_active: boolean;
  extra_attributes: AdminNavigationExtraAttributes | null;
  deleted_at?: string | null;
  [key: string]: unknown;
}

/** What the item form edits; a new item has no id or order yet. */
export interface NavigationDraft {
  id?: number | null;
  name: string | null;
  url: string;
  parent_id: number;
  lang: string;
  is_active: boolean;
  order?: number;
  /** The item it was moved behind, saved with the form: 0 is first, null is not moved. */
  after_id?: number | null;
  extra_attributes: AdminNavigationExtraAttributes;
}

export interface AdminNavigationRoot extends AdminNavigationLink {
  /** Always exactly 3 arrays — array index 0/1/2 is column 1/2/3. */
  links: AdminNavigationLink[][];
  cols: number;
}

/**
 * One footer column, from `NavigationService::getFooterTreeForAdmin()` — flat, unlike
 * `AdminNavigationRoot`: a footer column's children are never sub-grouped, so `links` is
 * a plain list rather than 3 column arrays.
 */
export interface AdminFooterColumn extends AdminNavigationLink {
  links: AdminNavigationLink[];
}

export interface TranslationSummaryMismatch {
  order: number;
  lt_children: number | null;
  en_children: number | null;
}

export interface TranslationSummary {
  counts: { lt: number; en: number };
  mismatchedRoots: TranslationSummaryMismatch[];
}
