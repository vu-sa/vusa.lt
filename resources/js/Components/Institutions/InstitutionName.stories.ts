import { trans } from 'laravel-vue-i18n';
import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import InstitutionName from './InstitutionName.vue';

/** Use for institution names in records and collections so archived institutions carry their icon and label. */
const meta = preview.meta({
  title: 'Admin/Institutions/Institution name',
  component: InstitutionName,
  globals: { surface: 'admin' },
  args: { name: 'Senatas' },
});

export default meta;

export const Default = meta.story();

export const ArchivedLink = meta.story({
  args: {
    name: 'Studijų komisija',
    archived: true,
    href: '/mano/institutions/commission',
    external: true,
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const link = canvas.getByRole('link', { name: /Studijų komisija/ });
    await expect(link).toHaveAttribute('target', '_blank');
    await userEvent.hover(link);
    await within(canvasElement.ownerDocument.body).findByRole('tooltip');
  },
});

export const PickerTitle = meta.story({
  args: { name: 'Studijų komisija', archived: true, nativeTitle: true, class: 'font-semibold' },
  render: (args) => ({
    components: { InstitutionName },
    setup: () => ({ args }),
    template: '<button type="button"><InstitutionName v-bind="args" data-picker-name /></button>',
  }),
  play: async ({ canvasElement }) => {
    const picker = within(canvasElement).getByRole('button', { name: /Studijų komisija/ });
    const name = within(picker).getByTitle(trans('institutions.archived_institution'));
    await expect(name).toHaveAttribute('data-picker-name');
    await expect(name).toHaveClass('font-semibold');
  },
});
