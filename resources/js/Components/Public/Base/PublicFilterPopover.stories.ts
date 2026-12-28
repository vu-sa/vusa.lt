import { useArgs } from 'storybook/preview-api';
import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { filterPopoverOptions } from '@/mocks/publicContentFixtures';

import PublicFilterPopover from './PublicFilterPopover.vue';

/** Public multi-select filter trigger and popover with select-all and clear actions. */
const meta = preview.meta({
  title: 'Public/Base/Filter popover',
  component: PublicFilterPopover,
  globals: { surface: 'public' },
  argTypes: {
    label: { control: 'text' },
    searchable: { control: 'boolean' },
    searchPlaceholder: { control: 'text' },
  },
  args: {
    label: 'Padalinys',
    options: filterPopoverOptions,
    selected: [],
    searchable: false,
    searchPlaceholder: 'Ieškoti padalinio...',
  },
  parameters: {
    controls: { include: ['label', 'searchable', 'searchPlaceholder'] },
  },
  render: (args) => {
    const [, updateArgs] = useArgs();

    return {
      components: { PublicFilterPopover },
      setup() {
        function toggle(value: string): void {
          const next = args.selected.includes(value)
            ? args.selected.filter((item) => item !== value)
            : [...args.selected, value];
          Object.assign(args, { selected: next });
          updateArgs({ selected: next });
        }

        function clear(): void {
          Object.assign(args, { selected: [] });
          updateArgs({ selected: [] });
        }

        return { args, toggle, clear };
      },
      template: `
        <div class="p-6">
          <PublicFilterPopover
            :label="args.label"
            :options="args.options"
            :selected="args.selected"
            :searchable="args.searchable"
            :search-placeholder="args.searchPlaceholder"
            @toggle="toggle"
            @clear="clear"
          />
        </div>
      `,
    };
  },
});

export default meta;

export const Default = meta.story();

export const WithSelection = meta.story({
  args: {
    selected: ['mif', 'fsf'],
    searchable: true,
  },
  parameters: {
    docs: { story: { inline: false, height: '420px' } },
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await userEvent.click(await within(canvasElement).findByRole('button', { name: /Padalinys/ }));
    const body = within(document.body);
    await userEvent.click(await body.findByRole('checkbox', { name: /VU SA IF/ }));
    const count = await body.findByText('(3)');
    await waitFor(() => expect(count).toBeVisible());
    await userEvent.click(await body.findByRole('button', { name: 'Išvalyti' }));
    await waitFor(() =>
      expect(body.queryByRole('button', { name: 'Išvalyti' })).not.toBeInTheDocument(),
    );
  },
});

export const Phone = meta.story({
  ...phoneStory,
  tags: ['variant'],
  args: {
    selected: ['mif'],
    searchable: true,
  },
});
