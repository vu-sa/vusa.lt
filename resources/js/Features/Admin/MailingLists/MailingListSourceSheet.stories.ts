import { screen, userEvent } from 'storybook/test';

import preview from '#storybook/preview';
import { dutyTypes, institutionTypes, responsibilities, tenants } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';

import MailingListSourceSheet from './MailingListSourceSheet.vue';

/** Where a mailing list takes its members from. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(MailingListSourceSheet, 'Pridėti šaltinį'),
  title: 'Admin/Institutions/Mailing list source',
  component: MailingListSourceSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    mailingListId: 'list-1',
    options: {
      globalScope: true,
      tenants: tenants as never,
      institutionTypes,
      dutyTypes,
      institutions: [{ id: 'inst-1', name: 'MIF taryba' }],
      mailingLists: [{ id: 'list-2', address: 'koordinatoriai@vusa.lt' }],
      responsibilities: responsibilities.map((item) => ({ ...item, purpose: null })),
    },
  },
});

export default meta;

export const Default = meta.story();

export const Loading = meta.story({ args: { options: null } });

export const LoadingFailed = meta.story({ args: { options: null, loadFailed: true } });

const openWithType = (type: string) => async (context: { canvasElement: HTMLElement }) => {
  await openOverlay(context);
  if (!inDocsFrame()) {
    await userEvent.selectOptions(await screen.findByTestId('source-type'), type);
  }
};

/** Whoever holds the duty at the time gets the mail. */
export const ByDuty = meta.story({ play: openWithType('duty') });

/** Someone outside the platform, until a date. */
export const ByEmail = meta.story({ play: openWithType('email') });
