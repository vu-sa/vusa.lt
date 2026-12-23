import preview from '#storybook/preview';
import { ModelEnum } from '@/Types/enums';
import { pageForm } from '@/mocks/formStory';

import IndexTypes from './IndexTypes.vue';

/** Directory of every type and category list the user may open. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Collections/Types and categories/Directory',
  component: IndexTypes,
  globals: { surface: 'admin' },
  args: {
    destinations: [
      ['instituciju_tipai', 'institutionTypes', ModelEnum.INSTITUTION_TYPE],
      ['pareigybiu_tipai', 'dutyTypes', ModelEnum.DUTY_TYPE],
      ['renginiu_tipai', 'eventTypes', ModelEnum.EVENT_TYPE],
      ['problemu_kategorijos', 'problemCategories', null],
      ['kategorijos', 'resourceCategories', null],
    ].map(([key, routeName, entityType]) => ({
      key,
      label: `shell.sections.${key}`,
      description: `shell.section_descriptions.${key}`,
      routeName: `${routeName}.index`,
      routeParams: {},
      entityType,
      collectionActions: [],
      matches: [`${routeName}.*`],
    })) as never,
  },
});

export default meta;

export const Directory = meta.story();
