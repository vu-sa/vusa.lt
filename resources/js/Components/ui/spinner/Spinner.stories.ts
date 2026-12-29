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
      <div class="flex items-center gap-6">
        <Spinner class="size-3" />
        <Spinner />
        <Spinner class="size-6" />
        <Spinner class="size-8 text-muted-foreground" />
      </div>
    `,
  }),
});

export const InButton = meta.story({
  render: () => ({
    components: { Button, Spinner },
    template: '<Button type="button" variant="outline" disabled><Spinner />Įkeliama</Button>',
  }),
});
