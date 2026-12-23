<template>
  <div ref="root" class="grid gap-10 bg-background p-6 text-foreground">
    <template v-if="show === 'colours'">
      <section v-for="group in colourGroups" :key="group.title" class="grid gap-3">
        <h2 class="text-lg font-semibold">
          {{ group.title }}
        </h2>
        <ul class="grid grid-cols-[repeat(auto-fill,minmax(9rem,1fr))] gap-x-4 gap-y-5">
          <li v-for="name in group.names" :key="name" class="min-w-0">
            <!-- Translucent tokens show the checks through them. -->
            <div class="h-14 border border-border bg-[repeating-conic-gradient(var(--muted)_0_25%,var(--card)_0_50%)] bg-size-[1rem_1rem]">
              <div class="size-full" :data-token="name" :style="{ background: paint(name) }" />
            </div>
            <p class="mt-1.5 font-mono text-xs font-medium wrap-anywhere">
              --{{ name }}
            </p>
            <p class="font-mono text-xs text-muted-foreground wrap-anywhere">
              {{ values[name] }}
            </p>
          </li>
        </ul>
      </section>
    </template>

    <template v-else>
      <section class="grid gap-3">
        <h2 class="text-lg font-semibold">
          Typefaces
        </h2>
        <ul class="divide-y divide-border border-y border-border">
          <li v-for="name in namesOf(/^font-/)" :key="name" class="grid gap-1 py-4">
            <p class="text-2xl" :style="{ fontFamily: paint(name) }">
              Ąžuolas, čempionė ir šešios žąsys
            </p>
            <p class="font-mono text-xs text-muted-foreground wrap-anywhere">
              --{{ name }}: {{ declared.get(name) }}
            </p>
          </li>
        </ul>
      </section>

      <section class="grid gap-3">
        <h2 class="text-lg font-semibold">
          Weights
        </h2>
        <ul class="divide-y divide-border border-y border-border">
          <li v-for="name in namesOf(/-weight$/)" :key="name" class="grid gap-1 py-4">
            <p class="text-xl" :data-token="name" :style="{ fontWeight: paint(name) }">
              Studentų atstovybė
            </p>
            <p class="font-mono text-xs text-muted-foreground">
              --{{ name }}: {{ values[name] }}
            </p>
          </li>
        </ul>
      </section>

      <section class="grid gap-3">
        <h2 class="text-lg font-semibold">
          Corners
        </h2>
        <ul class="flex flex-wrap gap-6">
          <li v-for="name in namesOf(/^radius-/)" :key="name" class="grid gap-1.5">
            <div class="size-20 border border-foreground bg-card" :data-token="name" :style="{ borderRadius: paint(name) }" />
            <p class="font-mono text-xs font-medium">
              --{{ name }}
            </p>
            <p class="font-mono text-xs text-muted-foreground">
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
defineProps<{ show: 'colours' | 'type' }>();

/** The first declaration of each token; Tailwind leaves unused `@theme inline` ones out of the page. */
const declared = new Map<string, string>();
for (const [, name = '', value = ''] of [surfacePalette, baseTokens, designTokens, seasonTokens, adminSurface].join('\n').matchAll(/^\s*--([\w-]+):\s*([^;]+);/gm)) {
  if (!declared.has(name)) {
    declared.set(name, value);
  }
}

const namesOf = (pattern: RegExp) => [...declared.keys()].filter(name => pattern.test(name));
const paint = (name: string) => `var(--${name}, ${declared.get(name)})`;

const GROUPS: [string, RegExp][] = [
  ['Brand', /^(brand|color-vusa-)/],
  ['Statuses', /^status-/],
  ['Categories', /^cat-/],
  ['Charts', /^chart-/],
  ['Winter season', /^season-/],
];

// `--color-brand: var(--brand)` only hands a token to Tailwind, and `--button-*` belongs to one component.
const colours = [...declared].filter(([name, value]) =>
  (/^(oklch|color-mix)\(/.test(value) || name === 'border-opaque') && !name.startsWith('button-')).map(([name]) => name);
const colourGroups = [
  { title: 'Ground, ink and lines', names: colours.filter(name => !GROUPS.some(([, pattern]) => pattern.test(name))) },
  ...GROUPS.map(([title, pattern]) => ({ title, names: colours.filter(name => pattern.test(name)) })),
];

const root = useTemplateRef('root');
const values = ref<Record<string, string>>({});

function readValues() {
  const next: Record<string, string> = {};
  root.value?.querySelectorAll<HTMLElement>('[data-token]').forEach((element) => {
    const style = getComputedStyle(element);
    const name = element.dataset.token!;
    next[name] = name.startsWith('radius-') ? style.borderRadius : name.endsWith('-weight') ? style.fontWeight : style.backgroundColor.replaceAll(/\d+\.\d{4,}/g, number => String(Number(Number(number).toFixed(3))));
  });
  values.value = next;
}

onMounted(readValues);
useMutationObserver(() => document.documentElement, readValues, { attributeFilter: ['class', 'data-surface'] });
</script>
