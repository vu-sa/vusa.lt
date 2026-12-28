import preview from '#storybook/preview';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { dutyTypes, institutionTypes, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import IndexDomainTypes from './IndexDomainTypes.vue';

const rows = (types: { title: string }[]) =>
  types.map((type) => ({ ...type, title: text(type.title), ...timestamps }));

/** Institution and duty types share one list page. */
const meta = preview.meta({
  ...pageForm({
    pageProps: {
      auth: {
        ...defaultPageProps().auth,
        can: { index: {}, create: { institutionType: true, dutyType: true }, forceDelete: {} },
      },
    },
  }),
  title: 'Admin/Types and categories/Institution and duty type list',
  component: IndexDomainTypes,
  globals: { surface: 'admin' },
  argTypes: {
    typeKind: { control: false },
    types: { control: false },
  },
  args: {
    typeKind: 'institutionType',
    types: rows(institutionTypes) as never,
    deletedCount: 2,
    abilities: { delete: true, restore: true },
  },
});

export default meta;

export const InstitutionTypes = meta.story();

export const DutyTypes = meta.story({
  args: { typeKind: 'dutyType', types: rows(dutyTypes) as never },
});
