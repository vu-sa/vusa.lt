import { addCollection } from '@iconify/vue';

import type { ApiRoutes } from './emptyApi';
import icons from './fluentIcons.json';

// Registered up front: a story answers every request itself, so Iconify could not load them.
addCollection(icons);

/** The names `IconPicker` offers in a story. */
export const iconRoutes: ApiRoutes = {
  'api.iconify.design/collection': { uncategorized: Object.keys(icons.icons) },
};
