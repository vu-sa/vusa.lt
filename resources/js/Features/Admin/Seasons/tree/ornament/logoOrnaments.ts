import { computed, shallowReactive, toValue, watchEffect, type MaybeRefOrGetter } from 'vue';

import type { LogoOrnamentKind } from './types';

// `logos/` is generated from public/logos/emblems: a small trace per colour plus the plywood cut around it.
export interface LogoOrnamentShape {
  width: number;
  height: number;
  /** Top of the cut where the screw eye goes in. */
  hang: number;
  /** Column of the screw eye when it is not the middle (default width / 2). */
  hangX?: number;
  /** A picture of the logo drawn instead of `paths`, for detail too fine to trace (the Kendo crest). */
  raster?: string;
  outline: string;
  /** Paint the logo with this gradient instead of its flat colours. */
  gradient?: readonly string[];
  paths: { d: string; fill: string }[];
}

const loaders = import.meta.glob<LogoOrnamentShape>('./logos/*.ts', { import: 'default' });
const loaded = shallowReactive(new Map<LogoOrnamentKind, LogoOrnamentShape>());

/** Traces are heavy, so each logo loads when it is first drawn and is empty until then. */
export function useLogoShape(kind: MaybeRefOrGetter<LogoOrnamentKind | undefined>) {
  watchEffect(() => {
    const wanted = toValue(kind);
    if (!wanted || loaded.has(wanted)) {
      return;
    }
    loaders[`./logos/${wanted}.ts`]?.()
      .then((shape) => loaded.set(wanted, shape))
      .catch((error: unknown) => console.warn(`Could not load ${wanted}`, error));
  });

  return computed(() => {
    const wanted = toValue(kind);

    return wanted && loaded.get(wanted);
  });
}
