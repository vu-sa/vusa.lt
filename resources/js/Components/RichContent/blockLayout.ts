import { resolveBand, resolveBandRole, type BandResolution } from './bandLayout';
import { PLAIN_PADDING_CLASS, type VerticalSpacing } from './sectionClasses';
import { getDisplayType, type BlockWidth } from './Types/display';

const WIDTH_CLASS: Record<BlockWidth, string> = {
  prose: '',
  content: 'rc-content',
  wide: 'rc-wide',
  full: 'rc-full',
};

export interface LayoutableElement {
  type: string;
  options?: Record<string, unknown> | null;
}

/**
 * Resolve a block's canvas column + flow classes from its type's registry defaults and
 * `options.width` override. The single implementation behind `RichContentParser`,
 * `RCSideBySideDialog`'s live pane, `RichContentEditor`'s insert-preview and
 * `BlockPickerDialog` — before this existed, only the parser applied it, so every other
 * preview surface silently clamped `full`/`wide` blocks to the prose column regardless
 * of what the author picked.
 * @param band The block's band in its document; a standalone preview omits it.
 */
export function blockLayoutClasses(element: LayoutableElement, band?: BandResolution): string[] {
  const contentType = getDisplayType(element.type);
  const width = (element.options?.width as BlockWidth | undefined) ?? contentType.defaultWidth;
  const widthClass = WIDTH_CLASS[width];
  const verticalSpacing =
    (element.options?.verticalSpacing as VerticalSpacing | undefined) ?? 'none';
  return [widthClass, ...flowClasses(element, band), PLAIN_PADDING_CLASS[verticalSpacing]].filter(
    Boolean,
  );
}

/**
 * `rc-flush` drops the canvas's flow margin, so only a block whose own padding makes the gap gets it.
 * `rc-ground` marks a full-width ground or photo, which `canvas.css` keeps off the text beside it,
 * and `rc-edge` any band, so a page that opens on one starts at its edge.
 */
function flowClasses(element: LayoutableElement, documentBand?: BandResolution): string[] {
  if (resolveBandRole(element.type, element.options) === 'flow') return [];

  const band = documentBand ?? resolveBand(element, 0);
  if (band.isSectionChild) return [];
  if (!band.isBand) return element.options?.presentation === 'plain' ? ['rc-flush'] : [];

  const hasGround = band.tint !== 'canvas' || element.type === 'hero-carousel';
  return hasGround ? ['rc-flush', 'rc-edge', 'rc-ground'] : ['rc-flush', 'rc-edge'];
}
