// Type definitions for content parts used in the rich content editor
// These types correspond to the ContentPartEnum in enums.ts

import type { BlockPresentation } from '@/Components/RichContent/bandLayout';
import type { PlainPadding } from '@/Components/RichContent/sectionClasses';
import type { BlockWidth } from '@/Components/RichContent/Types';
import type { ImageData } from '@/Types/media';

/**
 * Shared RCSection.vue chrome fields — mixed into the `options` of every type that
 * renders through RCSection (see Editor/RCSectionOptions.vue, the one editor fieldset
 * behind all of them). `background`/`padding`/`rounded`/`divider`/`bleed` are gone —
 * a band's ground now alternates automatically (see `bandLayout.ts`); `presentation`
 * is the only override left.
 */
export interface SectionOptions {
  title?: string;
  subtitle?: string;
  /** Brand kicker above the title. */
  eyebrow?: string;
  /**
   * `auto` (default): the parser alternates this band's tint with its neighbours.
   * `plain`: no band at all — renders in the content column like a text block.
   */
  presentation?: BlockPresentation;
  /** Applied only when presentation is `plain`; automatic bands keep the standard rhythm. */
  plainPadding?: PlainPadding;
  /** Semantic heading level for the section title (rendered by SectionHeader). Defaults to 2. */
  headingLevel?: 2 | 3 | 4;
  /** Title alignment, forwarded to SectionHeader. Defaults to 'center'. */
  align?: 'center' | 'start';
  /** Whether to render the separator bar beneath the title. Defaults to true. */
  showSeparator?: boolean;
  /** Canvas column (see `.rc-canvas` in app.css) — read via `blockLayout.ts`. */
  width?: BlockWidth;
}

// Implemented

/**
 * A marker block, not a container — see `RichContentParser.vue`'s `groupedContent`.
 * It carries no content of its own; every part that follows it in the flat
 * `content_parts` order becomes a child rendered inside its `<section>`, up to the
 * next `section` marker (or the end of the content).
 */
export interface Section {
  json_content: Record<string, never>;
  options: SectionOptions & {
    /** Inner content max-width for the section's own header/canvas — independent of the block's own canvas column. */
    inner?: 'prose' | 'content' | 'wide' | 'full';
    /** `following` (default): wraps every part up to the next section marker. `none`: header-only, wraps nothing. */
    wraps?: 'following' | 'none';
  };
}

// Content Grid type - updated with the simplified structure
export interface ContentGrid {
  json_content: {
    columns: {
      width: string; // e.g. "col-span-4", "col-span-6", etc.
      content: {
        type: string; // 'tiptap' | 'image' | 'card'
        // oxlint-disable-next-line typescript/no-explicit-any -- editor JSON, its shape follows the block type
        value: any; // Content depends on the type — tiptap doc, image src, or card object
        /** `type: 'image'` only. */
        alt?: string;
        title?: string;
        /** `"x% y%"` CSS object-position, set via FocalPointPicker. */
        objectPosition?: string;
        overlayContent?: { title: string; subtitle: string };
        /** Which image corner the overlay card sits in — see ImageWithDecorations.vue. */
        overlayCorner?: 'top-left' | 'top-right' | 'bottom-left' | 'bottom-right';
        /** `true` lets the card straddle the image edge; `false` (default) keeps it fully contained. */
        overlayOverhang?: boolean;
        overlayPadding?: 'sm' | 'md' | 'lg';
        decorations?: DecorationConfig[];
      };
    }[];
  }[];
  options: SectionOptions & {
    gap?: 'gap-2' | 'gap-4' | 'gap-6' | 'gap-8';
    mobileStacking?: boolean;
    equalHeight?: boolean;
    /** Vertical alignment of column content within each row — grid items stretch by default. */
    verticalAlign?: 'stretch' | 'start' | 'center' | 'end';
    /** Cell rules: each column becomes a panel separated by a 1px rule instead of a gap. */
    dividers?: boolean;
  };
}

export interface ImageGrid {
  json_content: {
    colspan: 'col-span-2' | 'col-span-3' | 'col-span-4' | 'col-span-full';
    image: string;
    /** Optional so existing rows saved before this field existed still validate. */
    alt?: string;
    title?: string;
    /** `"x% y%"` CSS object-position, set via FocalPointPicker. Optional — old rows crop from center. */
    objectPosition?: string;
  }[];
  options: null;
}

export interface Tiptap {
  json_content: {
    type: 'doc';
    // oxlint-disable-next-line typescript/no-explicit-any -- Tiptap nodes
    content: Record<string, any>[];
  };
  options: null;
}

export interface ShadcnAccordion {
  json_content: {
    label: string;
    content: Tiptap['json_content'];
  }[];
  options: SectionOptions | null;
}

export interface ShadcnCard {
  json_content: Tiptap['json_content'];
  options: {
    title?: string;
    width?: BlockWidth;
    /** Extra space surrounding the card in the document flow. */
    verticalSpacing?: PlainPadding;
  };
}

export interface Hero {
  json_content: {
    title: string;
    description: string;
    /** Small uppercase label above the title. Used by `centered`/`banner`/`panel`; optional on `split`. */
    eyebrow?: string;
    imageSrc: string;
    imageAlt: string;
    objectPosition?: string;
    overlayContent?: {
      title: string;
      subtitle: string;
    };
    /** `split` only. Which image corner the overlay card sits in — see ImageWithDecorations.vue. */
    overlayCorner?: 'top-left' | 'top-right' | 'bottom-left' | 'bottom-right';
    /** `true` lets the card straddle the image edge; `false` (default) keeps it fully contained. */
    overlayOverhang?: boolean;
    overlayPadding?: 'sm' | 'md' | 'lg';
    buttons?: {
      text: string;
      link: string;
      variant?: 'default' | 'outline';
      /** CMS-stored icon name (see `cardIcons.ts`), rendered before the button text. Optional — most buttons have none. */
      icon?: string;
    }[];
  };
  options: {
    textLeft?: boolean;
    imageDecorations?: DecorationConfig[];
    /**
     * `split` (default): two-column text + image — the original hero.
     * `centered`: no image, centred title/description/buttons — CTA/slogan sections.
     * `banner`: a compact single-row strip, title + one button.
     * `panel`: a ruled panel with a square thumbnail —
     * flow-role, not a band; it keeps its own fixed chrome and ignores `presentation`.
     */
    variant?: 'split' | 'centered' | 'banner' | 'panel';
    /** `split`/`centered`/`banner` only — see `SectionOptions.presentation`. */
    presentation?: BlockPresentation;
    /** Applied only when presentation is `plain`. */
    plainPadding?: PlainPadding;
    width?: BlockWidth;
  };
}

export interface DecorationConfig {
  type: 'circle' | 'line' | 'square';
  position: 'top-left' | 'top-right' | 'bottom-left' | 'bottom-right';
  size: 'sm' | 'md' | 'lg';
}

export interface SpotifyEmbed {
  /** Saved editor documents as HTML, keyed by path (`ContentPart::renderedTexts`). */
  rendered_texts?: Record<string, string>;
  json_content: {
    url: string;
    /** `promo` variant only — small boxed kicker beside a headphones icon, e.g. "START FM 94.2". */
    eyebrow?: string;
    /** `promo` variant only. */
    title?: string;
    /** `promo` variant only. Tiptap doc — richer than a plain description string, so more than
     *  one paragraph fits beside the embed. */
    body?: Tiptap['json_content'];
    /** `promo` variant only. */
    buttons?: Hero['json_content']['buttons'];
    /** `promo` variant only. Small label above the embed, e.g. "Naujausias epizodas". */
    panelLabel?: string;
    /** `promo` variant only. Optional background photo behind the embed panel's ink scrim. */
    panelImage?: string;
  };
  options: {
    /** `inline` (default): a plain bordered embed dropped into prose — unchanged original
     *  behaviour, flow-role. `promo`: the START FM-style two-column section, text + buttons
     *  beside the embed — a band, reading as its own section against the page. */
    variant?: 'inline' | 'promo';
    /** `promo` only. Text column on the left, embed panel on the right (default) — or swapped. */
    textLeft?: boolean;
    /** `promo` only — see `SectionOptions.presentation`. */
    presentation?: BlockPresentation;
    /** Applied only when presentation is `plain`. */
    plainPadding?: PlainPadding;
    width?: BlockWidth;
  } | null;
}

export interface SocialEmbed {
  json_content: {
    url: string;
    platform: 'facebook' | 'instagram' | null;
    postId?: string;
  };
  options: {
    showCaption?: boolean;
    width?: BlockWidth;
  };
}

export interface FlowGraph {
  json_content: {
    /** A key in `Components/StructureGraph/registry.ts`; `VusaStructure` on older blocks. */
    preset?: string;
  };
  options: null;
}

/** A numbered process — "how you join", "how a request is handled". Auto-numbered on render. */
export interface ProcessSteps {
  json_content: {
    title: string;
    text?: string;
  }[];
  options: SectionOptions & {
    columns?: 2 | 3 | 4;
  };
}

export interface NumberStatSection {
  json_content: {
    endNumber: number;
    label: string;
    showPlus?: boolean;
  }[];
  options: SectionOptions;
}

// Now implemented

export interface Calendar {
  json_content: {
    title: string;
    /** Small uppercase label above the title (Hero's `eyebrow`). Optional. */
    eyebrow?: string;
  };
  options: {
    width?: BlockWidth;
    /** Server-resolved fetch options — see `CalendarBlockResolver`. */
    limit?: number;
    eventTypeSlug?: string;
    /**
     * Which tenants' events to show. `'all'` (default, unset counts as this too) or a
     * specific list of tenant ids — `[]` means "none selected" and shows zero events,
     * a deliberate author choice via `RCTenantMultiSelect.vue`'s "None" button, not a
     * fallback to unfiltered (contrast `LinkList`/`EventList`'s `tenantScope`, where an
     * empty array only ever happens by accident and falls through to "all").
     */
    tenantScope?: 'current' | 'all' | number[];
    /** Band chrome (bandLayout.ts) — not part of `SectionOptions` since this type has
     *  no title/subtitle/heading-level/align of its own (its title/eyebrow live in
     *  `json_content`, edited inline, not through a section header). */
    presentation?: BlockPresentation;
    plainPadding?: PlainPadding;
  } | null;
}

export interface News {
  json_content: {
    title: string;
    /** Small uppercase label above the title. */
    eyebrow?: string;
  };
  options: {
    width?: BlockWidth;
    /** Server-resolved fetch options — see `NewsBlockResolver`. */
    limit?: number;
    topicAlias?: string;
    tagAlias?: string;
    /** `current` preserves the behaviour of news blocks saved before filtering existed. */
    tenantScope?: 'current' | 'all' | number[];
    presentation?: BlockPresentation;
    plainPadding?: PlainPadding;
  } | null;
}

export interface FormBlock {
  json_content: Record<string, never>;
  options: {
    formId?: string | null;
    showTitle?: boolean;
    width?: BlockWidth;
  };
}

/** Mirrors `FormBlockResolver`; a closed form carries no fields. */
export type FormBlockResolved = { type: 'form' } & (
  | {
      status: 'open';
      form: import('@/Components/Public/Registrations/types').RegistrationDefinition;
    }
  | { status: 'closed'; form: { name: string; closed_message: string | null } }
  | { status: 'unavailable'; form: null }
);

/**
 * Public-facing news item structure returned by API and Inertia props.
 * Matches the shape from NewsCollection::toPublicArray()
 */
export interface NewsItem {
  _searchMatch?: import('@/Search/core/matches').SearchMatch;
  _searchTitleMatches?: import('@/Search/core/matches').SearchMatch[];
  _searchFieldMatches?: Record<string, import('@/Search/core/matches').SearchMatch>;
  id: number;
  title: string;
  lang: string;
  short: string;
  publish_time: string;
  permalink: string | null;
  image: string | null;
  image_media?: ImageData | null;
  /** Precomputed absolute URL — only set by callers that aggregate across tenants (e.g.
   *  TopicController), where the card can't assume the article belongs to the current
   *  page's tenant/subdomain. Falls back to the current-tenant-relative route otherwise. */
  public_url?: string | null;
}

export interface CarouselSlideDeck {
  json_content: {
    icon: string;
    badge: string;
    title: string;
    description: string;
    imageSrc: string;
    imageAlt: string;
    imageLeft: boolean;
    decorations?: DecorationConfig[];
    /** `"x% y%"` CSS object-position, set via FocalPointPicker. Optional — old rows crop from center. */
    objectPosition?: string;
  }[];
  options: SectionOptions & {
    autoplay?: boolean;
    autoplayDelay?: number;
    showNavigation?: boolean;
    showThumbnails?: boolean;
  };
}

export interface CardStack {
  json_content: {
    /** CMS-stored icon name (see cardIcons.ts) shown in a badge above the title. Optional — a card with no icon centers its text vertically instead (RCCardStack/CardStackDisplay.vue). */
    icon?: string;
    title: string;
    description: string;
  }[];
  options: SectionOptions & {
    autoplay?: boolean;
    autoplayDelay?: number;
    hintText?: string;
  };
}

/**
 * Full-bleed hero carousel: each slide is a big background photo with a gradient
 * scrim and an overlaid text block (eyebrow/title/subtitle/Tiptap description) plus
 * Hero-shaped buttons. The deck-style card carousel is `CarouselSlideDeck` above.
 * No SectionOptions — the photo is the background, so section chrome has no surface.
 */
export interface HeroCarousel {
  /** Saved editor documents as HTML, keyed by path (`ContentPart::renderedTexts`). */
  rendered_texts?: Record<string, string>;
  json_content: {
    /** Small uppercase label above the title (Hero's `eyebrow`). Optional. */
    eyebrow?: string;
    title: string;
    /** Short line under the title, rendered above the Tiptap description. Optional. */
    subtitle?: string;
    /** Authored as Tiptap JSON and rendered client-side via RichContentTiptapHTML (same as CarouselSlideDeck). */
    description: Tiptap['json_content'];
    imageSrc: string;
    imageAlt: string;
    /** `"x% y%"` CSS object-position, set via FocalPointPicker. Optional — old rows crop from center. */
    objectPosition?: string;
    /** Where the overlaid text block sits on the photo. Defaults to 'start' (bottom-left). Right-align is not offered — the brand rule and buttons read awkwardly mirrored. */
    align?: 'start' | 'center';
    /** Per-slide scrim override. Falls back to `options.scrim` when unset. */
    scrim?: 'light' | 'medium' | 'strong' | 'dark';
    /** Exact Hero button shape — rendered by the shared HeroButtons.vue. */
    buttons?: Hero['json_content']['buttons'];
  }[];
  options: {
    autoplay?: boolean;
    autoplayDelay?: number;
    showArrows?: boolean;
    showIndicators?: boolean;
    /** Default gradient scrim strength — keeps overlaid text legible. Overridable per slide. */
    scrim?: 'light' | 'medium' | 'strong' | 'dark';
    /** Panel height preset — the photo panel is inset, so this is the panel's own height. */
    height?: 'sm' | 'md' | 'lg';
    /** Desaturate the background photo. Defaults to true (existing hero look). */
    grayscale?: boolean;
    width?: BlockWidth;
  };
}

export interface PhotoGalleryGrid {
  json_content: {
    src: string;
    image_media?: ImageData | null;
    alt: string;
    title?: string;
    heightClass?: string;
    decorations?: DecorationConfig[];
    /** `"x% y%"` CSS object-position, set via FocalPointPicker. Optional — old rows crop from center. */
    objectPosition?: string;
  }[];
  options: SectionOptions & {
    columns?: '2' | '3' | '4';
    gap?: 'small' | 'medium' | 'large';
    showLightbox?: boolean;
  };
}

/**
 * Server-resolved (see `App\Services\ContentResolution\Resolvers\LinkListResolver`)
 * dynamic list of links to news, pages, or manually-typed URLs. Only `manual` links
 * are stored author-side (`json_content.links`) — `news`/`pages` sources are resolved
 * fresh on every request from `options`, so the editor never stores the actual titles
 * or hrefs shown publicly.
 */
export interface LinkList {
  json_content: {
    /** `imageUrl` only renders in `style: 'photo'` — `compact` never shows it. */
    links: { title: string; url: string; imageUrl?: string | null }[];
    /**
     * Editor-only bookkeeping so `CollectionSelectDialog` can re-open with the
     * currently-pinned news/pages pre-checked (it needs a title to render a pinned
     * row, which `options.newsIds`/`pageIds` alone don't carry). Never read by
     * `LinkListResolver` — it re-fetches the live records by id on every request.
     */
    pinnedNews?: { id: number; title: string }[];
    pinnedPages?: { id: number; title: string }[];
  };
  options: SectionOptions & {
    source?: 'news' | 'pages' | 'manual';
    mode?: 'latest' | 'specific';
    topicAlias?: string;
    tenantScope?: 'current' | 'all' | number[];
    newsIds?: number[];
    pageIds?: number[];
    limit?: number;
    style?: 'photo' | 'compact';
    emptyMessage?: string;
  };
}

/** One resolved link-list item — shape emitted by `LinkListResolver::resolvePart()`. */
export interface LinkListResolvedItem {
  image_media?: ImageData | null;
  id: number | string | null;
  title: string;
  href: string;
  public_url?: string | null;
  imageUrl: string | null;
  publishedAt: string | null;
}

export interface LinkListResolved {
  type: 'link-list';
  items: LinkListResolvedItem[];
  meta: { total: number; truncated: boolean; droppedForLocale: number };
}

/**
 * Server-resolved (see `EventListResolver`) filtered, optionally tenant-grouped list
 * of Calendar events.
 * Entirely option-driven; there is no author-written `json_content`.
 */
export interface EventList {
  json_content: Record<string, never>;
  options: SectionOptions & {
    mode?: 'upcoming' | 'range' | 'year';
    year?: number;
    dateFrom?: string;
    dateTo?: string;
    eventTypeSlug?: string;
    tenantScope?: 'current' | 'all' | number[];
    groupBy?: 'none' | 'tenant';
    limit?: number;
    style?: 'cards' | 'list';
    /** e.g. `"VU "` — prefixed onto the tenant fullname when grouped, `full` style only. */
    tenantLabelPrefix?: string;
    /**
     * `full` (default): `tenantLabelPrefix` + the locative `fullname`.
     * `faculty`: `"VU " + nominative faculty` derived from the fullname (e.g. "VU Filologijos fakultetas"
     * from "...atstovybė Filologijos fakultete"); the central tenant falls back to its fullname.
     */
    tenantLabelStyle?: 'full' | 'faculty';
    emptyMessage?: string;
  };
}

/** One resolved event — shape emitted by `EventListResolver::mapEvent()`. */
export interface EventListResolvedItem {
  image_media?: ImageData | null;
  id: number;
  title: string;
  date: string | null;
  endDate: string | null;
  location: string | null;
  isAllDay: boolean;
  ctoUrl: string | null;
  imageUrl: string | null;
  href: string;
}

export interface EventListResolvedGroup {
  key: string;
  label: string;
  items: EventListResolvedItem[];
}

export interface EventListResolved {
  type: 'event-list';
  groups: EventListResolvedGroup[];
  items: EventListResolvedItem[];
  meta: { total: number; truncated: boolean; style: 'cards' | 'list' };
}

/**
 * A static schedule of time rows — start/end time + a label each. The optional
 * "import from meeting" helper in the editor pre-fills rows from a meeting's
 * agenda, but they persist as a snapshot (never re-fetch on read), so a page
 * keeps the timetable the author approved even after the meeting's agenda moves.
 */
export interface Timetable {
  json_content: {
    startTime?: string;
    endTime?: string;
    title: string;
  }[];
  options: {
    title?: string;
    width?: BlockWidth;
  } | null;
}

/**
 * Static — no resolver. Stores an author-approved snapshot of a picked user rather
 * than a live reference, so the quote never re-renders a departed person's current
 * photo/duty (see `ContentPartResolver`'s docblock for why this type is excluded).
 */
export interface PersonQuote {
  json_content: {
    quote: Tiptap['json_content'];
    snapshot: {
      userId?: string;
      name: string;
      photoUrl?: string;
      attribution?: string;
    };
  };
  options: SectionOptions & {
    showAvatar?: boolean;
  };
}

export interface InstitutionList {
  json_content: {
    title: string;
    eyebrow?: string;
  };
  options: {
    width?: BlockWidth;
    typeSlug?: string;
    tenantScope?: 'current' | 'all' | number[];
    limit?: number | null;
    order?: 'name' | 'order';
    presentation?: BlockPresentation;
    plainPadding?: PlainPadding;
  } | null;
}

export interface InstitutionListItem {
  id: string | number;
  name: string;
  short_name?: string | null;
  alias?: string;
  description?: string | null;
  email?: string | null;
  phone?: string | null;
  website?: string | null;
  image_url?: string | null;
  logo_url?: string | null;
  facebook_url?: string | null;
  instagram_url?: string | null;
  tenant?: {
    id?: number | null;
    shortname?: string | null;
    alias?: string | null;
    type?: string | null;
  } | null;
  types?: Array<{
    id?: number;
    slug?: string;
    title?: string;
  }>;
}

export interface InstitutionListResolved {
  type: 'institution-list';
  items: InstitutionListItem[];
  meta: {
    total: number;
  };
}
