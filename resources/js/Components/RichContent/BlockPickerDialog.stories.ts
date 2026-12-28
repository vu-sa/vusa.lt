import { expect, screen, userEvent } from 'storybook/test';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import BlockPickerDialog from './BlockPickerDialog.vue';

/** Every block an author can add, with a sample of how it looks on the site. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(BlockPickerDialog, 'Pridėti bloką'),
  title: 'Admin UI/Text editors/Block picker',
  component: BlockPickerDialog,
  tags: ['play-fn'],
  globals: { surface: 'admin' },
  parameters: {
    a11y: { test: 'error' },
    controls: { include: ['insertLabel'] },
    docs: { story: { inline: false, height: '720px' } },
  },
  argTypes: { insertLabel: { control: 'text' } },
  args: { open: false },
});

export default meta;

export const AllBlocks = meta.story();

export const Search = meta.story({
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    await userEvent.type(screen.getByRole('searchbox'), 'zzz');
    await expect(screen.queryAllByTestId('block-picker-item')).toHaveLength(0);
  },
});

export const Phone = meta.story({ ...phoneStory });
