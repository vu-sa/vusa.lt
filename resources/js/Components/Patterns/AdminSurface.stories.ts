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
