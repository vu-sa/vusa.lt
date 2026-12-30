import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';

import { Spinner } from '.';

/**
 * A short wait inside a button, a field or a small area. It announces itself as loading.
 * Use a skeleton when content with a known shape is on its way, TopProgressBar for a panel that refreshes.
 */
const meta = preview.meta({
  title: 'Admin UI/Foundations/Spinner',
  component: Spinner,
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="p-6"><story /></div>' })],
  parameters: { controls: { disable: true, include: [] } },
});

export default meta;

export const Sizes = meta.story({
  render: () => ({
    components: { Spinner },
    template: `
      <div class="flex items-center gap-6 text-foreground">
        <Spinner size="xs" />
        <Spinner />
        <Spinner size="md" />
        <Spinner size="lg" />
      </div>
    `,
  }),
});

/** Inherits `currentColor`, so it adapts to muted captions, body ink, or brand accents. */
export const Tones = meta.story({
  render: () => ({
    components: { Spinner },
    template: `
      <div class="flex items-center gap-6">
        <Spinner size="md" class="text-foreground" />
        <Spinner size="md" class="text-muted-foreground" />
        <Spinner size="md" class="text-brand" />
      </div>
    `,
  }),
});

export const InButton = meta.story({
  render: () => ({
    components: { Button, Spinner },
    template: `
      <div class="flex flex-wrap items-center gap-3">
        <Button type="button" variant="outline" disabled><Spinner />Įkeliama</Button>
        <Button type="button" variant="brand" disabled><Spinner />Saugoma</Button>
      </div>
    `,
  }),
});
