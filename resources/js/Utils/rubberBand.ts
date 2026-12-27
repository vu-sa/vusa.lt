/** Follows the finger at first, then ever less, and never reaches `limit`. */
export function rubberBand(distance: number, limit: number): number {
  return distance <= 0 ? 0 : limit * (1 - 1 / (distance / limit + 1));
}
