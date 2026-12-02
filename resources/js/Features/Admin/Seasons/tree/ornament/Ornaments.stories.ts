import { expect, waitFor } from 'storybook/test';

import preview from '#storybook/preview';

import OrnamentPreview from '../panel/OrnamentPreview.vue';

import OrnamentCard from './OrnamentCard.vue';
import { ornamentText } from './ornamentText';
import { BORDERS, CORDS, FINISHES, PREMIUM_TIERS } from './premium';
import { sampleAdventRoster } from './sampleAdventRoster';
import { sampleEmblems } from './sampleEmblems';
import TreeOrnament from './TreeOrnament.vue';
import { LOGO_KINDS, OPEN_LOGO_KINDS, ORNAMENT_CATEGORIES } from './types';

/** Advent ornament collection: open roster, calendar doors, logo cutouts, materials, and earned looks. */
const meta = preview.meta({
  title: 'Admin/Seasons/Eglutė/Žaisliukai',
  component: OrnamentPreview,
  subcomponents: { TreeOrnament, OrnamentCard },
  tags: ['seasonal'],
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
});

export default meta;

const ornamentName = (kind: string) => ornamentText(kind, 'kind', sampleEmblems);

/** The ornaments available to everyone, grouped as in the picker. */
export const Collection = meta.story({
  render: () => ({
    components: { OrnamentPreview },
    setup: () => ({ ornamentName, categories: ORNAMENT_CATEGORIES }),
    template: `
      <div class="flex flex-col gap-6 p-6">
        <section v-for="category in categories" :key="category.key">
          <h3 class="mb-2 text-xs font-semibold">{{ $t('season.tree.category_' + category.key) }}</h3>
          <div class="grid grid-cols-[repeat(auto-fill,minmax(7rem,1fr))] gap-3">
            <figure v-for="kind in category.kinds" :key="kind" :data-kind="kind" class="flex flex-col items-center gap-1 border border-border bg-background p-2">
              <OrnamentPreview :kind class="size-24" />
              <figcaption class="text-center text-xs text-muted-foreground">{{ ornamentName(kind) }}</figcaption>
            </figure>
          </div>
        </section>
      </div>`,
  }),
  play: async ({ canvasElement }) => {
    for (const kind of OPEN_LOGO_KINDS) {
      await waitFor(() => expect(canvasElement.querySelector(`[data-kind="${kind}"] [data-logo="${kind}"]`)).not.toBeNull());
    }
  },
});

export const CalendarOrder = meta.story({
  name: 'Kalendoriaus eilė',
  render: () => ({
    components: { OrnamentPreview },
    setup: () => ({ ornamentName, roster: sampleAdventRoster }),
    template: `
      <ol class="grid grid-cols-[repeat(auto-fill,minmax(7rem,1fr))] gap-3 p-6">
        <li v-for="(kind, index) in roster" :key="index" class="flex flex-col items-center gap-1 border border-border bg-background p-2">
          <span class="font-semibold tabular-nums">{{ index + 1 }}</span>
          <OrnamentPreview v-if="kind" :kind class="size-24" />
          <span v-else aria-hidden="true" class="grid size-24 place-items-center text-muted-foreground">—</span>
          <span class="text-center text-xs text-muted-foreground">{{ kind ? ornamentName(kind) : $t('season.tree.coming_soon') }}</span>
        </li>
      </ol>`,
  }),
});

/** VU SA logo cut-outs large and at tree scale. */
export const LogoCutouts = meta.story({
  render: () => ({
    components: { TreeOrnament },
    setup: () => ({ ornamentName, kinds: LOGO_KINDS }),
    template: `
      <div class="flex flex-col gap-6 bg-muted/40 p-6">
        <div class="flex flex-wrap gap-4">
          <svg v-for="kind in kinds" :key="kind" viewBox="-36 -6 72 72" class="size-40" role="img" :aria-label="ornamentName(kind)">
            <TreeOrnament :anchor="{ x: 0, y: -6 }" :thread="6" :kind :radius="24" />
          </svg>
        </div>
        <div class="flex flex-wrap gap-2">
          <svg v-for="kind in kinds" :key="kind" viewBox="-36 -6 72 72" class="size-14" role="img" :aria-label="ornamentName(kind)">
            <TreeOrnament :anchor="{ x: 0, y: -6 }" :thread="6" :kind :radius="24" />
          </svg>
        </div>
      </div>`,
  }),
});

/** Classic ornaments up close: glass, straw, paper, felt, glaze, and wood. */
export const Materials = meta.story({
  render: () => ({
    components: { TreeOrnament },
    setup: () => ({ ornamentName, kinds: ['bulb', 'straw', 'straw-tall', 'straw-garden', 'paper-star', 'felt-mitten', 'ceramic-bell', 'wood-bird'] as const }),
    template: `
      <div class="flex flex-wrap gap-4 bg-muted/40 p-6">
        <svg v-for="kind in kinds" :key="kind" viewBox="-40 -6 80 96" class="h-56 w-48" role="img" :aria-label="ornamentName(kind)">
          <TreeOrnament :anchor="{ x: 0, y: -6 }" :thread="6" :kind color="#3f86c9" :radius="26" />
        </svg>
      </div>`,
  }),
});

const tierOf = (group: Record<string, readonly string[]>, look: string) => Object.keys(group).find(tier => group[tier]!.includes(look));

/** Earned looks side by side: materials, strings, and card borders with their unlock tiers. */
export const PremiumLooks = meta.story({
  render: () => ({
    components: { TreeOrnament, OrnamentCard },
    setup: () => ({
      ornamentName,
      logos: ['logo-turtle', 'logo-knf', 'logo-fiesta', 'logo-vm-sa', 'logo-coins'] as const,
      FINISHES,
      CORDS,
      BORDERS,
      tier: (group: 'finish' | 'cord' | 'border', look: string) => tierOf(PREMIUM_TIERS[group], look),
    }),
    template: `
      <div class="flex flex-col gap-8 bg-muted/40 p-6">
        <section>
          <h3 class="mb-3 text-xs font-semibold">{{ $t('season.tree.category_vusa') }}</h3>
          <div class="grid grid-cols-[repeat(5,minmax(0,9rem))] gap-x-3 gap-y-1">
            <figure v-for="finish in FINISHES" :key="finish" class="m-0 text-center">
              <figcaption class="text-xs font-semibold">{{ $t('season.tree.finish_' + finish) }}</figcaption>
              <p class="text-[0.7rem] text-muted-foreground">{{ $t('season.tree.tier_' + tier('finish', finish)) }}</p>
            </figure>
            <template v-for="kind in logos" :key="kind">
              <svg v-for="finish in FINISHES" :key="kind + finish" viewBox="-36 -6 72 72" class="size-36 overflow-visible" role="img" :aria-label="ornamentName(kind) + ', ' + $t('season.tree.finish_' + finish)">
                <TreeOrnament :anchor="{ x: 0, y: -6 }" :thread="6" :kind :finish :radius="24" />
              </svg>
            </template>
          </div>
        </section>
        <section>
          <div class="flex flex-wrap gap-3">
            <figure v-for="cord in CORDS" :key="cord" class="m-0 w-36 text-center">
              <svg viewBox="-36 -4 72 104" class="h-48 w-36" role="img" :aria-label="$t('season.tree.cord_' + cord)">
                <path d="M-36 1Q0 -3 36 2" fill="none" style="stroke: var(--season-bark)" stroke-width="2.4" stroke-linecap="round" />
                <TreeOrnament :anchor="{ x: 0, y: 0 }" :thread="36" kind="logo-tspmi" :cord :radius="22" />
              </svg>
              <figcaption class="text-xs font-semibold">{{ $t('season.tree.cord_' + cord) }}</figcaption>
              <p class="text-[0.7rem] text-muted-foreground">{{ $t('season.tree.tier_' + tier('cord', cord)) }}</p>
            </figure>
          </div>
        </section>
        <section class="flex flex-wrap gap-4">
          <figure v-for="border in BORDERS" :key="border" class="m-0 w-64">
            <div class="relative h-40">
              <OrnamentCard :name="ornamentName('logo-turtle')" tenant="VU SA MIF" hung-at="2026-12-03T10:00:00+02:00" greeting="Gražių švenčių visiems!" :x="128" :y="160" :border />
            </div>
            <figcaption class="text-center text-xs font-semibold">{{ $t('season.tree.border_' + border) }}</figcaption>
            <p class="text-center text-[0.7rem] text-muted-foreground">{{ $t('season.tree.tier_' + tier('border', border)) }}</p>
          </figure>
        </section>
      </div>`,
  }),
});

export const CollectionDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { surface: 'admin', theme: 'dark' },
  render: Collection.input.render,
});

export const LogoCutoutsDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { surface: 'admin', theme: 'dark' },
  render: LogoCutouts.input.render,
});

export const MaterialsDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { surface: 'admin', theme: 'dark' },
  render: Materials.input.render,
});

export const PremiumLooksDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { surface: 'admin', theme: 'dark' },
  render: PremiumLooks.input.render,
});
