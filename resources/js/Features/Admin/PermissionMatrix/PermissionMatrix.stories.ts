import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { grantedIn, permissionCatalog } from '@/mocks/adminToolFixtures';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import PermissionMatrix from './PermissionMatrix.vue';

const sets = {
  Nothing: [],
  Representation: grantedIn('atstovavimas'),
  Website: grantedIn('svetaine'),
  'Everything of the unit': grantedIn(...permissionCatalog.areas),
};

/** What a responsibility lets its holders do, over the real permission catalog. A reader opens on the granted rows. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Access/Permission matrix',
  component: PermissionMatrix,
  globals: { surface: 'admin' },
  parameters: {
    a11y: { test: 'error' },
    controls: { include: ['granted', 'readonly', 'processing'] },
    docs: { story: { inline: false, height: '720px' } },
  },
  argTypes: { granted: { control: 'select', options: Object.keys(sets), mapping: sets } },
  args: {
    catalog: permissionCatalog,
    granted: sets.Representation,
    readonly: false,
    processing: false,
  },
});

export default meta;

export const Editor = meta.story();

/** Typing narrows the rows by resource name. */
export const Search = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.type(canvas.getByRole('searchbox'), 'posėd');
    await expect(canvas.queryByText('Naujienos')).toBeNull();
  },
});

export const Reader = meta.story({ args: { readonly: true } });

export const Phone = meta.story({ ...phoneStory });

export const NoResults = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const search = canvas.getByRole('searchbox');
    await userEvent.type(search, 'zzzzzzz');
    await userEvent.click(await canvas.findByRole('button', { name: /išvalyti filtrus/i }));
    await expect(search).toHaveValue('');
  },
});
