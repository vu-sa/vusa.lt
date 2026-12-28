import { defineAsyncComponent, type Component } from 'vue';

import type { AppBackground } from '@/Types/enums';

export type BackgroundChoice = `${AppBackground}`;
export type BackgroundKey = Exclude<BackgroundChoice, 'auto'>;

export interface Background {
  key: BackgroundKey;
  /** The picture behind the page (props: `SceneProps`); none on plain paper. Rain and snow fall only over a scene. */
  scene: Component | null;
  /** Snow may fall here without a break, whatever the weather. */
  constantSnow: boolean;
}

/**
 * Every background a person can pick, in the order the page offers them. A new one needs a case in
 * `App\Enums\AppBackground`, a name under `appearance.background` and an entry here; it need not belong to a season.
 */
export const BACKGROUNDS: Record<BackgroundKey, Background> = {
  plain: { key: 'plain', scene: null, constantSnow: false },
  winter: {
    key: 'winter',
    scene: defineAsyncComponent(() => import('./scenes/WinterScene.vue')),
    constantSnow: true,
  },
};

/** What Automatinis shows while a season runs; plain paper at any other time. */
const AUTOMATIC: Partial<Record<string, BackgroundKey>> = { advent: 'winter' };

export function resolveBackground(choice: BackgroundChoice, season: string | null): Background {
  const key = choice === 'auto' ? (AUTOMATIC[season ?? ''] ?? 'plain') : choice;

  return BACKGROUNDS[key] ?? BACKGROUNDS.plain;
}
