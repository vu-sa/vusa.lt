import { richText } from './headingAnchors';

export interface AnchorLink {
  title: string;
  href: string;
  children: Omit<AnchorLink, 'children'>[];
}

interface HeadingNode {
  type: 'heading';
  attrs: {
    // h4 (added alongside size/accent/align — see CustomHeading.ts) is deliberately
    // NOT indexed below: it's a visual sub-level, not a new ToC tier, so extending the
    // filter to include it would need a third nesting level this extractor doesn't have.
    level: 2 | 3 | 4;
    id: string;
  };
  content: { text: string }[];
}

interface TipTapNode {
  type: string;
  content?: TipTapNode[];
}

export interface AnchorablePart {
  id?: number;
  type: string;
  json_content?: {
    content?: (TipTapNode | HeadingNode)[];
  };
  options?: Record<string, unknown> | null;
}

/**
 * Content types whose display renders an RCSection header from `options.title` (see
 * Editor/RCSectionOptions.vue) — each contributes one ToC entry, in addition
 * to the tiptap h2/h3 headings this extractor already picked up. Before this, a page
 * built entirely from section blocks (hero, accordion, card-stack, …) got an empty
 * table of contents even though every block has a title on screen.
 */
const SECTION_TITLED_TYPES = new Set([
  'hero',
  'shadcn-accordion',
  'card-stack',
  'carousel-slide-deck',
  'photo-gallery',
  'number-stat-section',
  'link-list',
  'event-list',
  'person-quote',
  'content-grid',
  'section',
]);

/** Mirrors `HeadingOutline::blockTitleLevel()`: a hero's title is always an h2. */
function blockTitleLevel(part: AnchorablePart): number {
  const level = Number(part.options?.headingLevel);

  return part.type !== 'hero' && (level === 3 || level === 4) ? level : 2;
}

/**
 * Build the table-of-contents links from a page's content parts, in document order: tiptap h2/h3
 * headings and the titles of section-chrome blocks (`#rc-{part.id}`, see `RichContentParser`).
 * One outline spans all parts, so an h3 nests under the last h2 even when that sits in another block.
 */
export function extractAnchorLinks(parts: AnchorablePart[] | null | undefined): AnchorLink[] {
  const links: AnchorLink[] = [];
  let parent: AnchorLink | null = null;

  const add = (level: number, title: string, href: string): void => {
    if (level > 2 && parent) {
      parent.children.push({ title, href });
      return;
    }

    const link: AnchorLink = { title, href, children: [] };
    links.push(link);
    if (level === 2) {
      parent = link;
    }
  };

  for (const part of parts ?? []) {
    if (part.type === 'tiptap') {
      for (const node of part.json_content?.content ?? []) {
        if (isIndexedHeading(node) && richText(node)) {
          add(node.attrs.level, richText(node), `#${node.attrs.id}`);
        }
      }
    } else if (SECTION_TITLED_TYPES.has(part.type) && part.id != null) {
      const title = part.options?.title;
      if (typeof title === 'string' && title.trim().length > 0) {
        add(blockTitleLevel(part), title, `#rc-${part.id}`);
      }
    }
  }

  return links;
}

function isIndexedHeading(node: TipTapNode | HeadingNode): node is HeadingNode {
  return (
    node.type === 'heading' && 'attrs' in node && (node.attrs.level === 2 || node.attrs.level === 3)
  );
}
