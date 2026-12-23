import { expect, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import DesignTokens from '@/Components/Shared/DesignTokens.vue';

/**
 * Every colour, typeface and corner in Mano VU SA, read from `resources/css`. Swatches paint with the
 * page's own variables, so switch Theme in the toolbar to see the dark values.
 */
const meta = preview.meta({
  title: 'Admin/Design tokens',
  component: DesignTokens,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, controls: { disable: true } },
});

export default meta;

export const Colours = meta.story({
  args: { show: 'colours' },
  play: async ({ canvasElement }) => {
    // A token the sheet cannot paint would leave a see-through swatch.
    await waitFor(() => expect(canvasElement.querySelectorAll('[data-token]').length).toBeGreaterThan(50));
    const unpainted = [...canvasElement.querySelectorAll<HTMLElement>('[data-token]')]
      .filter(swatch => getComputedStyle(swatch).backgroundColor === 'rgba(0, 0, 0, 0)')
      .map(swatch => swatch.dataset.token);
    await expect(unpainted).toEqual([]);
  },
});

export const TypeAndCorners = meta.story({ args: { show: 'type' } });

/** Tinted badge, icon and word, never colour alone. Real text, so axe holds every role to 4.5:1. */
export const Statuses = meta.story({
  render: () => ({
    template: `
      <div class="flex flex-col gap-3 bg-background p-6">
        <div class="inline-flex w-fit items-center gap-1.5 border border-status-neutral-border bg-status-neutral-surface px-2 py-1 text-sm font-medium text-status-neutral">
          <span aria-hidden="true">●</span> Juodraštis
        </div>
        <div class="inline-flex w-fit items-center gap-1.5 border border-status-info-border bg-status-info-surface px-2 py-1 text-sm font-medium text-status-info">
          <span aria-hidden="true">●</span> Suplanuota
        </div>
        <div class="inline-flex w-fit items-center gap-1.5 border border-status-progress-border bg-status-progress-surface px-2 py-1 text-sm font-medium text-status-progress">
          <span aria-hidden="true">●</span> Vyksta
        </div>
        <div class="inline-flex w-fit items-center gap-1.5 border border-status-attention-border bg-status-attention-surface px-2 py-1 text-sm font-medium text-status-attention">
          <span aria-hidden="true">▲</span> Laukia veiksmo
        </div>
        <div class="inline-flex w-fit items-center gap-1.5 border border-status-success-border bg-status-success-surface px-2 py-1 text-sm font-medium text-status-success">
          <span aria-hidden="true">✓</span> Atlikta
        </div>
        <div class="inline-flex w-fit items-center gap-1.5 border border-status-danger-border bg-status-danger-surface px-2 py-1 text-sm font-medium text-status-danger">
          <span aria-hidden="true">✕</span> Atmesta
        </div>
      </div>
    `,
  }),
});

/** Eight primary entity categories from the registry, rendered in category colour so 4.5:1 applies. */
export const Categories = meta.story({
  render: () => ({
    template: `
      <div class="grid grid-cols-2 gap-3 bg-background p-6 sm:grid-cols-4">
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-1" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-1">Forma</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-2" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-2">Rezervacija</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-3" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-3">Posėdis</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-4" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-4">Pareigybė</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-5" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-5">Naujiena</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-6" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-6">Užduotis</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-7" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-7">Dokumentas</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-8" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-8">Institucija</span>
        </div>
      </div>
    `,
  }),
});

/** Automated dark-mode contrast check for status roles on the admin surface. */
export const StatusesDarkCheck = Statuses.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});

/** Automated dark-mode contrast check for entity categories on the admin surface. */
export const CategoriesDarkCheck = Categories.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
