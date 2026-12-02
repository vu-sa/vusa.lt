import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';

/**
 * The admin canvas: shared paper/ink/brand palette plus `[data-surface="admin"]` rules from
 * `resources/css/admin/surface.css`. Switch Theme in the toolbar to compare both modes.
 */
const meta = preview.meta({
  title: 'Admin/Surface',
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
});

export default meta;

/** Core ground, elevated card, popover, and tinted edit-mode surfaces side by side. */
export const Surfaces = meta.story({
  render: () => ({
    template: `
      <div class="grid gap-6 bg-background p-6 text-foreground md:grid-cols-2">
        <div class="space-y-2 border border-border p-4">
          <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">bg-background</p>
          <p class="text-sm">Warm paper (light) / near-black (dark) canvas with hairline borders.</p>
        </div>
        <div class="space-y-2 border border-border bg-card p-4 text-card-foreground">
          <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">bg-card</p>
          <p class="text-sm">Elevated panel surface — hairline bordered, soft admin corners.</p>
        </div>
        <div class="space-y-2 border border-border bg-popover p-4 text-popover-foreground">
          <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">bg-popover</p>
          <p class="text-sm">Dropdowns, dialogs, and command palette teleport onto this surface.</p>
        </div>
        <div class="space-y-2 border border-border bg-secondary p-4 text-secondary-foreground">
          <p class="text-xs font-medium uppercase tracking-wide">Redaguoji · bg-secondary</p>
          <p class="text-sm">Tinted edit-mode canvas so editing never looks like viewing.</p>
        </div>
      </div>
    `,
  }),
});

export const Hairlines = meta.story({
  render: () => ({
    template: `
      <div class="divide-y divide-border border-y border-border bg-background">
        <div class="p-3 text-sm">Row one</div>
        <div class="p-3 text-sm">Row two</div>
        <div class="p-3 text-sm">Row three</div>
      </div>
    `,
  }),
});

export const InputsAndButtons = meta.story({
  render: () => ({
    components: { Button, Input },
    template: `
      <div class="flex max-w-sm flex-col gap-3 bg-background p-6">
        <Input placeholder="Pavadinimas" />
        <div class="flex gap-2">
          <Button variant="brand">Išsaugoti</Button>
          <Button variant="outline">Atšaukti</Button>
        </div>
      </div>
    `,
  }),
});

/** Typeface and radius tokens under `[data-surface="admin"]`. */
export const TypeAndRadius = meta.story({
  render: () => ({
    template: `
      <div class="space-y-6 bg-background p-6 text-foreground">
        <div>
          <p class="text-2xl font-bold">Atkinson Hyperlegible Next</p>
          <p class="text-sm text-muted-foreground">Set on the root so teleported dialogs, popovers, and toasts inherit it.</p>
        </div>
        <div class="flex items-center gap-4">
          <div class="h-14 w-14 rounded-md border border-border bg-card" />
          <div class="h-14 w-14 rounded-xl border border-border bg-card" />
          <p class="text-sm text-muted-foreground">Soft admin radius scale vs public zeroed corners.</p>
        </div>
      </div>
    `,
  }),
});
