import preview from '#storybook/preview';

/**
 * The colour system (.ai/rules/css.md) — six status roles + eight entity categories.
 *
 * `a11y: { test: 'error' }` is the validation mechanism itself: every role renders as real text on
 * its real surface, so axe's `color-contrast` rule asserts the 4.5:1 requirement in a real browser.
 */
const meta = preview.meta({
  title: 'Shared/Colour System',
  parameters: { a11y: { test: 'error' } },
});

export default meta;

/** One row per status role: tinted badge + icon + word (never colour alone). */
export const StatusRoles = meta.story({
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
          <span class="text-sm font-medium text-cat-1">Posėdis</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-2" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-2">Rezervacija</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="h-3 w-3 shrink-0 bg-cat-3" aria-hidden="true" />
          <span class="text-sm font-medium text-cat-3">Narys</span>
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
          <span class="text-sm font-medium text-cat-6">Renginys</span>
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
export const StatusRolesDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { surface: 'admin', theme: 'dark' },
  render: StatusRoles.input.render,
});

/** Automated dark-mode contrast check for entity categories on the admin surface. */
export const CategoriesDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { surface: 'admin', theme: 'dark' },
  render: Categories.input.render,
});
