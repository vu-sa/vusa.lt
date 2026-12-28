import preview from '#storybook/preview';
import { tenants, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import MailingListSheetForm from './MailingListSheetForm.vue';

/** Address, name and owner of a mailing list; members come from its sources. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(MailingListSheetForm, 'Atidaryti formą'),
  title: 'Admin/Institutions/Mailing list form',
  component: MailingListSheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    tenants: tenants as never,
    domain: 'vusa.lt',
    mailingList: null,
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    mailingList: {
      id: 'list-1',
      address: 'atstovai@vusa.lt',
      display_name: 'Studentų atstovai',
      description: 'Visi VU studentų atstovai.',
      tenant: tenants[0],
      ...timestamps,
    } as never,
  },
});
