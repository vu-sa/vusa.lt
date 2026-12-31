import { Filter, Search } from '@lucide/vue';
import { expect } from 'storybook/test';

import preview from '#storybook/preview';
import RecordAlert from '@/Components/Patterns/RecordAlert.vue';
import { Alert, AlertDescription, AlertTitle } from '@/Components/ui/alert';
import { Button } from '@/Components/ui/button';
import { controlVariants } from '@/Components/ui/control';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { Input } from '@/Components/ui/input';

/**
 * Every named surface side by side. Pick one by what the element is: `bg-field` to type or pick in,
 * `u-control` to press, `u-panel` for a box on the page, `u-inset` for a quiet area inside a box, a
 * notice tone for a message, `bg-popover` for what floats. Values live in `admin/surface.css`.
 */
const meta = preview.meta({
  title: 'Admin UI/Foundations/Surfaces',
  // Pinned, so the toolbar's sky does not decide what a plain or a winter ground shows.
  globals: { surface: 'admin', background: 'plain' },
  parameters: { controls: { disable: true } },
  render: () => ({
    components: {
      Alert,
      AlertDescription,
      AlertTitle,
      Button,
      Filter,
      Input,
      RecordAlert,
      Search,
      SegmentedToggle,
    },
    setup: () => ({
      controlVariants,
      views: [
        { value: 'rows', label: 'Eilutės' },
        { value: 'table', label: 'Lentelė' },
      ],
    }),
    template: `
      <div class="grid max-w-4xl gap-8 p-6 md:grid-cols-2">
        <section class="space-y-3">
          <h2 class="text-sm font-semibold">Laukai ir valdikliai</h2>
          <Input aria-label="Laukas" model-value="Laukas" data-surface-name="field" />
          <div class="flex flex-wrap items-center gap-2">
            <Button variant="outline" data-surface-name="button">Mygtukas</Button>
            <button type="button" :class="controlVariants({ voice: 'sentence' })" data-surface-name="control"><Filter class="size-4" aria-hidden="true" /> Filtrai</button>
            <SegmentedToggle model-value="rows" :options="views" label="Rodinys" />
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button type="button" :class="controlVariants({ size: 'sm', voice: 'sentence' })">Be balsavimų</button>
            <button type="button" aria-pressed="true" :class="controlVariants({ size: 'sm', voice: 'sentence', active: true })">Mano institucijos</button>
            <span class="rounded-sm u-tag px-2 py-0.5 text-xs text-muted-foreground tabular-nums" data-surface-name="tag">12</span>
          </div>
        </section>

        <section class="space-y-3">
          <h2 class="text-sm font-semibold">Dėžutės</h2>
          <div class="u-panel space-y-3 p-4 text-sm" data-surface-name="panel">
            <p>Skydelis puslapyje</p>
            <div class="u-inset p-3 text-muted-foreground" data-surface-name="inset">Tyli sritis skydelyje</div>
            <Input aria-label="Laukas skydelyje" model-value="Laukas skydelyje" />
          </div>
          <div class="rounded-lg border border-border bg-popover p-4 text-sm">Iššokantis langas</div>
        </section>

        <section class="space-y-3 md:col-span-2">
          <h2 class="text-sm font-semibold">Pranešimai</h2>
          <RecordAlert title="Trūksta sprendimo">Papildyk darbotvarkės klausimą.</RecordAlert>
          <div class="grid gap-3 md:grid-cols-2">
            <Alert><AlertTitle>Neutralus</AlertTitle><AlertDescription>Paaiškinimas.</AlertDescription></Alert>
            <Alert variant="info"><AlertTitle>Informacija</AlertTitle><AlertDescription>Paaiškinimas.</AlertDescription></Alert>
            <Alert variant="success"><AlertTitle>Atlikta</AlertTitle><AlertDescription>Paaiškinimas.</AlertDescription></Alert>
            <Alert variant="attention"><AlertTitle>Įspėjimas</AlertTitle><AlertDescription>Paaiškinimas.</AlertDescription></Alert>
            <Alert variant="destructive"><AlertTitle>Klaida</AlertTitle><AlertDescription>Paaiškinimas.</AlertDescription></Alert>
          </div>
        </section>
      </div>
    `,
  }),
});

export default meta;

export const Plain = meta.story({
  play: async ({ canvasElement }) => {
    for (const name of ['field', 'button', 'control', 'panel', 'tag']) {
      const surface = canvasElement.querySelector<HTMLElement>(`[data-surface-name="${name}"]`)!;
      await expect(getComputedStyle(surface).backdropFilter).toContain('blur');
    }
  },
});

export const Winter = meta.story({ globals: { background: 'winter' } });

/** Rows in a list are separated by hairlines, not boxes. */
export const Hairlines = meta.story({
  render: () => ({
    template: `
      <div class="divide-y divide-border border-y border-border">
        <div class="p-3 text-sm">Pirma eilutė</div>
        <div class="p-3 text-sm">Antra eilutė</div>
        <div class="p-3 text-sm">Trečia eilutė</div>
      </div>
    `,
  }),
});
