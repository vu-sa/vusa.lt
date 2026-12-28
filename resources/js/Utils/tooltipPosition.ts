export interface TooltipPositionOptions {
  /** Pointer or anchor coordinates in the viewport (`clientX` / `clientY`). */
  x: number;
  y: number;
  width: number;
  height: number;
  viewportWidth?: number;
  viewportHeight?: number;
  offset?: number;
  margin?: number;
}

/** Places a fixed tooltip beside an anchor, flipping left/above when it would overflow the window. */
export function placeTooltip({
  x,
  y,
  width,
  height,
  viewportWidth = window.innerWidth,
  viewportHeight = window.innerHeight,
  offset = 12,
  margin = 8,
}: TooltipPositionOptions): { x: number; y: number } {
  const maxX = Math.max(margin, viewportWidth - width - margin);
  const maxY = Math.max(margin, viewportHeight - height - margin);

  const preferredX = x + offset + width <= viewportWidth - margin ? x + offset : x - offset - width;
  const preferredY =
    y + offset + height <= viewportHeight - margin
      ? y + offset
      : y - offset - height >= margin
        ? y - offset - height
        : y + offset;

  return {
    x: Math.max(margin, Math.min(maxX, preferredX)),
    y: Math.max(margin, Math.min(maxY, preferredY)),
  };
}
