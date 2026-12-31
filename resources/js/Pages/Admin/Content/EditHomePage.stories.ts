import { trans } from 'laravel-vue-i18n';
import { expect, screen, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { content, tenants } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';

import EditHomePage from './EditHomePage.vue';

/** Content blocks of a unit’s home page. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Content/Home page form',
  component: EditHomePage,
  globals: { surface: 'admin' },
  argTypes: {
    locale: { control: false },
    content: { control: false },
  },
  args: {
    tenant: tenants[2] as never,
    content: content as never,
    locale: 'lt',
  },
});

export default meta;

export const Default = meta.story();

/** Switching the language with unsaved text asks first. */
export const UnsavedLanguageSwitch = meta.story({
  play: async () => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(await screen.findByRole('button', { name: 'Redaguoti turinį' }));
    const editor = await waitFor(() => {
      const element = document.querySelector<HTMLElement>('[role="dialog"] .ProseMirror');
      expect(element).toBeVisible();
      return element!;
    });
    await userEvent.click(editor);
    await userEvent.keyboard('Naujas sakinys. ');
    await userEvent.click(screen.getByTitle(trans('common.close')));
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument(), {
      timeout: 3000,
    });
    await userEvent.click(screen.getByTestId('form-locale-en'));

    await expect(await screen.findByRole('alertdialog')).toHaveTextContent('Palikti neišsaugojus?');
  },
});
