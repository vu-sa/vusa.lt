<template>
  <div ref="root" class="grid gap-10 bg-background p-6 text-foreground">
    <template v-if="show === 'colours'">
      <section v-for="group in colourGroups" :key="group.title" class="grid gap-3">
        <h2 class="text-lg font-semibold">
          {{ group.title }}
        </h2>
        <p class="max-w-prose text-sm text-muted-foreground">
          {{ group.purpose }}
        </p>
        <ul class="grid grid-cols-[repeat(auto-fill,minmax(9rem,1fr))] gap-x-4 gap-y-5">
          <li v-for="name in group.names" :key="name" class="min-w-0">
            <!-- Translucent tokens show the checks through them. -->
            <div
              class="h-14 border border-border bg-[repeating-conic-gradient(var(--muted)_0_25%,var(--card)_0_50%)] bg-size-[1rem_1rem]"
            >
              <div
                class="size-full"
                :data-token="name"
                :style="{ background: paint(name), color: paint(`${name}-ink`) }"
              >
                <span
                  v-if="declared.has(`${name}-ink`)"
                  class="flex size-full items-center justify-center text-sm font-semibold tabular-nums"
                  >24</span
                >
              </div>
            </div>
            <p class="mt-1.5 text-xs font-medium wrap-anywhere">--{{ name }}</p>
            <p class="text-xs wrap-anywhere text-muted-foreground">
              {{ values[name] }}
            </p>
          </li>
        </ul>
      </section>
    </template>

    <template v-else>
      <section class="grid gap-3">
        <h2 class="text-lg font-semibold">Typefaces</h2>
        <ul class="divide-y divide-border border-y border-border">
          <li v-for="name in typefaces" :key="name" class="grid gap-1 py-4">
            <p class="text-2xl" :style="{ fontFamily: paint(name) }">
              Ąžuolas, čempionė ir šešios žąsys
            </p>
            <p class="text-xs wrap-anywhere text-muted-foreground">
              --{{ name }}: {{ declared.get(name) }}
            </p>
          </li>
        </ul>
      </section>

      <section class="grid gap-3">
        <h2 class="text-lg font-semibold">Sizes</h2>
        <ul class="divide-y divide-border border-y border-border">
          <li
            v-for="[name, use] in SIZES"
            :key="name"
            class="grid gap-1 py-3 sm:grid-cols-[8rem_minmax(0,1fr)_16rem] sm:items-baseline"
          >
            <p class="text-xs text-muted-foreground">
              {{ name }}
            </p>
            <p :class="name">Studentų atstovybė</p>
            <p class="text-xs text-muted-foreground">
              {{ use }}
            </p>
          </li>
        </ul>
      </section>

      <section class="grid gap-3">
        <h2 class="text-lg font-semibold">Labels</h2>
        <p class="max-w-prose text-sm text-muted-foreground">
          One weight for buttons, tags, field names and small uppercase labels. u-caps adds the
          uppercase and the spacing.
        </p>
        <ul class="divide-y divide-border border-y border-border">
          <li v-for="name in namesOf(/-weight$/)" :key="name" class="grid gap-1 py-4">
            <p class="text-xl" :data-token="name" :style="{ fontWeight: paint(name) }">
              Studentų atstovybė
            </p>
            <p class="text-xs text-muted-foreground">--{{ name }}: {{ values[name] }}</p>
          </li>
          <li class="grid gap-1 py-4">
            <p class="text-xs u-caps">Studentų atstovybė</p>
            <p class="text-xs text-muted-foreground">u-caps</p>
          </li>
        </ul>
      </section>

      <section class="grid gap-3">
        <h2 class="text-lg font-semibold">Corners</h2>
        <ul class="flex flex-wrap gap-6">
          <li v-for="name in namesOf(/^radius-/)" :key="name" class="grid gap-1.5">
            <div
              class="size-20 border border-foreground bg-card"
              :data-token="name"
              :style="{ borderRadius: paint(name) }"
            />
            <p class="text-xs font-medium">--{{ name }}</p>
            <p class="text-xs text-muted-foreground">
              {{ values[name] }}
            </p>
          </li>
        </ul>
      </section>
    </template>
  </div>
</template>

<script setup lang="ts">
import { useMutationObserver } from '@vueuse/core';
import { onMounted, ref, useTemplateRef } from 'vue';

import adminSurface from '../../../css/admin/surface.css?raw';
import baseTokens from '../../../css/theme/base-tokens.css?raw';
import designTokens from '../../../css/theme/design-tokens.css?raw';
import seasonTokens from '../../../css/theme/season-tokens.css?raw';
import surfacePalette from '../../../css/theme/surface-palette.css?raw';

/** Storybook's token sheet: names come from the CSS files, values from what the browser paints. */
const props = defineProps<{ show: 'colours' | 'type'; surface: 'admin' | 'public' }>();

/** The first declaration of each token; Tailwind leaves unused `@theme inline` ones out of the page. */
const declared = new Map<string, string>();
for (const [, name = '', value = ''] of [
  surfacePalette,
  baseTokens,
  designTokens,
  seasonTokens,
  adminSurface,
]
  .join('\n')
  .matchAll(/^\s*--([\w-]+):\s*([^;]+);/gm)) {
  if (!declared.has(name)) {
    declared.set(name, value);
  }
}

const namesOf = (pattern: RegExp) => [...declared.keys()].filter((name) => pattern.test(name));
const paint = (name: string) => `var(--${name}, ${declared.get(name)})`;

/** Each size with what it is for; the scale is Tailwind's, with `text-2xs` added. */
const SIZES = [
  ['text-2xs', 'Tags, column heads, small labels'],
  ['text-xs', 'Secondary facts, hints, buttons'],
  ['text-sm', 'Body text in admin'],
  ['text-base', 'Body text on public pages'],
  ['text-lg', 'Section titles'],
  ['text-2xl', 'Page titles on a phone'],
  ['text-4xl', 'Public headlines'],
] as const;

interface ColourGroup {
  title: string;
  purpose: string;
  pattern: RegExp;
  adminOnly?: boolean;
}

const GROUPS: ColourGroup[] = [
  {
    title: 'Brand',
    purpose:
      'Red on light, amber on dark. A solid fill is the one main action of a region; fixed and amber keep their colour in both themes.',
    pattern: /^brand/,
  },
  {
    title: 'Statuses',
    purpose:
      'A state, always with an icon and a word. Used through StatusBadge, StatusText and StatusMark.',
    pattern: /^status-/,
  },
  {
    title: 'Categories',
    purpose:
      'What kind of record it is, on a small mark. Painted a little greyer than here, through EntityTypeMark.',
    pattern: /^cat-/,
    adminOnly: true,
  },
  {
    title: 'Charts',
    purpose:
      'Solid marks with the ink drawn on them. good, mid and bad judge; a to e only tell series apart.',
    pattern: /^plot-/,
    adminOnly: true,
  },
  {
    title: 'University',
    purpose: 'Bodies VU SA delegates into, beside its own in brand.',
    pattern: /^university$/,
    adminOnly: true,
  },
  {
    title: 'Winter season',
    purpose: 'The tree, the decorations and the hat on the loader. Nothing else.',
    pattern: /^season-/,
    adminOnly: true,
  },
];

const onThisSurface = ({ adminOnly }: ColourGroup) => props.surface === 'admin' || !adminOnly;

// `--color-brand: var(--brand)` only hands a token to Tailwind, and `--button-*` belongs to one component.
const colours = [...declared]
  .filter(
    ([name, value]) =>
      (/^(oklch|color-mix|#)/.test(value) || name === 'border-opaque') &&
      !name.startsWith('button-') &&
      !name.endsWith('-ink'),
  )
  .map(([name]) => name);
const colourGroups = [
  {
    title: 'Ground, ink and lines',
    purpose:
      'Paper, ink and hairlines. --accent is --secondary under the name shadcn hovers use, never the brand.',
    names: colours.filter((name) => !GROUPS.some(({ pattern }) => pattern.test(name))),
  },
  ...GROUPS.filter(onThisSurface).map(({ title, purpose, pattern }) => ({
    title,
    purpose,
    names: colours.filter((name) => pattern.test(name)),
  })),
];

const typefaces = namesOf(/^font-/).filter(
  (name) => props.surface === 'admin' || name !== 'font-mono',
);

const root = useTemplateRef('root');
const values = ref<Record<string, string>>({});

function readValues() {
  const next: Record<string, string> = {};
  root.value?.querySelectorAll<HTMLElement>('[data-token]').forEach((element) => {
    const style = getComputedStyle(element);
    const name = element.dataset.token!;
    next[name] = name.startsWith('radius-')
      ? style.borderRadius
      : name.endsWith('-weight')
        ? style.fontWeight
        : style.backgroundColor.replaceAll(/\d+\.\d{4,}/g, (number) =>
            String(Number(Number(number).toFixed(3))),
          );
  });
  values.value = next;
}

onMounted(readValues);
useMutationObserver(() => document.documentElement, readValues, {
  attributeFilter: ['class', 'data-surface'],
});
</script>
