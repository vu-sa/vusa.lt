import { loadPaletteRecords } from './paletteRecords';
import { loadPersonalRecords } from './personalRecords';

/** Shared by the palette and the layout, which loads it ahead of the first open. */
export const loadPaletteResults = () => import('./PaletteResults.vue');

/** Pointing at or focusing the search field is a good sign it is about to open. */
export function preloadPalette(userId: unknown): void {
  loadPaletteResults().catch(() => {});
  void loadPersonalRecords(userId);
  void loadPaletteRecords(userId);
}
