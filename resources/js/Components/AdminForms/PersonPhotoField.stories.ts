import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { personPhotoRoutes, personPhotos } from '@/mocks/personPhotoFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import type { ImageData } from '@/Types/media';

import PersonPhotoField from './PersonPhotoField.vue';

/** One photo of a person. Its window offers the photos they already have and takes new ones. */
const meta = preview.meta({
  title: 'Admin UI/Form fields/Person photo field',
  component: PersonPhotoField,
  decorators: [formStage({ apiRoutes: personPhotoRoutes })],
  globals: { surface: 'admin' },
  args: { userId: 'user-1', image: personPhotos[0] },
  render: (args) => ({
    components: { PersonPhotoField },
    setup: () => ({ args, image: ref<ImageData | null>(args.image ?? null) }),
    template:
      '<div class="max-w-sm p-4"><PersonPhotoField v-model:image="image" :user-id="args.userId" /></div>',
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { image: null } });

const openWindow = async (canvasElement: HTMLElement, name = 'Keisti nuotrauką') => {
  await userEvent.click(await within(canvasElement).findByRole('button', { name }));

  return within(await screen.findByRole('dialog'));
};

export const Choosing = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const dialog = await openWindow(canvasElement);
    const tiles = await dialog.findAllByRole('button', { name: /^Nuotrauka/ });
    await expect(tiles).toHaveLength(3);
    await expect(tiles[0]).toHaveAttribute('aria-pressed', 'true');

    await userEvent.click(tiles[2]!);
    await waitFor(() => expect(dialog.getByText('Niekur nenaudojama')).toBeVisible());
    await userEvent.click(dialog.getByRole('button', { name: 'Pasirinkti' }));
    // Reka UI keeps the dialog mounted until its 200ms exit animation fires `animationend`.
    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull(), { timeout: 3000 });
    await expect(canvasElement.querySelector('img')).toHaveAttribute('src', personPhotos[2]!.url);
  },
});

/** The window as it opens, with the current photo picked. */
export const Window = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const dialog = await openWindow(canvasElement);
    await dialog.findByText(/^Naudojama: Profilis/);
  },
});

export const WindowPhone = Window.extend({ ...phoneStory });

/** A person being created has no photos yet, so the window only takes an upload. */
export const EmptyLibrary = meta.story({
  args: { image: null, userId: null },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const dialog = await openWindow(canvasElement, 'Pasirinkti nuotrauką');
    const add = dialog.getByRole('button', { name: 'Įkelti nuotrauką' });
    await waitFor(() => expect(add).toBeVisible());
    await expect(dialog.getByRole('button', { name: 'Pasirinkti' })).toBeDisabled();
  },
});

/** Inside a sheet the window replaces the form, and Escape goes back to it. */
export const InSheet = meta.story({
  render: (args) => ({
    components: { PersonPhotoField, SheetForm },
    setup: () => ({ args, open: ref(false), image: ref<ImageData | null>(args.image ?? null) }),
    template: `
      <button type="button" class="m-4 underline" @click="open = true">Atidaryti</button>
      <SheetForm v-model:open="open" title="Priskyrimas">
        <PersonPhotoField v-model:image="image" :user-id="args.userId" title="Papildoma nuotrauka" />
      </SheetForm>`,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await userEvent.click(within(canvasElement).getByRole('button', { name: 'Atidaryti' }));
    const sheet = within(await screen.findByRole('dialog'));
    const change = await sheet.findByRole('button', { name: 'Keisti nuotrauką' });
    await userEvent.click(change);
    await expect(await sheet.findByRole('button', { name: 'Atgal' })).toHaveFocus();
    await expect(change).not.toBeVisible();

    await userEvent.keyboard('{Escape}');
    await waitFor(() => expect(change).toBeVisible());
    await expect(change).toHaveFocus();

    await userEvent.click(change);
    await sheet.findByRole('heading', { name: 'Papildoma nuotrauka' });
  },
});

export const InSheetPhone = InSheet.extend({ ...phoneStory });
