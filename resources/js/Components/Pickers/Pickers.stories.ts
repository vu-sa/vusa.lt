import { expect, screen, userEvent } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, OverlayTrigger, overlayStory } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import CollectionSelectDialog from './CollectionSelectDialog.vue';
import InlineCollectionSelect from './InlineCollectionSelect.vue';
import MultiCollectionSelectDialog from './MultiCollectionSelectDialog.vue';
import PeopleSearchField from './PeopleSearchField.vue';
import type { MemberHit } from './UserSearchField.vue';

/** Pickers that search the index instead of loading every record with the page. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin UI/Form fields/Search pickers',
  component: CollectionSelectDialog,
  subcomponents: { MultiCollectionSelectDialog, InlineCollectionSelect, PeopleSearchField },
  globals: { surface: 'admin' },
  parameters: {
    a11y: { test: 'error' },
    controls: { include: ['multiple', 'title', 'description', 'confirmLabel', 'allowEmpty'] },
    docs: { story: { inline: false, height: '640px' } },
  },
  args: {
    open: false,
    collection: 'institutions',
    multiple: false,
    title: 'Pasirink instituciją',
    allowEmpty: false,
  },
});

export default meta;

export const OneRecord = meta.story({ ...overlayStory(CollectionSelectDialog, 'Pasirinkti') });

/** The choice survives a new search. */
export const SeveralRecords = meta.story({
  ...overlayStory(CollectionSelectDialog, 'Pasirinkti'),
  args: { multiple: true, title: 'Pasirink institucijas' },
  globals: { viewport: { value: 'desktop', isRotated: false } },
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const [first, second, third] = await screen.findAllByRole('checkbox');
    await userEvent.click(first!);
    await userEvent.keyboard('{ArrowDown}');
    await expect(second).toHaveFocus();
    await userEvent.keyboard('[Space]');
    await expect(second).toBeChecked();
    await userEvent.keyboard('{Enter}');
    await expect(second).not.toBeChecked();
    await userEvent.keyboard('{ArrowDown}');
    await expect(third).toHaveFocus();
    await userEvent.keyboard('{ArrowUp}');
    await expect(second).toHaveFocus();
    await expect(
      await screen.findByRole('heading', { name: second!.getAttribute('aria-label')! }),
    ).toBeVisible();
    await expect(
      await screen.findByRole('link', { name: 'Atidaryti instituciją' }),
    ).toHaveAttribute('target', '_blank');
    await expect(await screen.findByText(/^1 pasirinkt/)).toBeVisible();
    await userEvent.type(screen.getByRole('searchbox'), 'istorijos');
    await expect((await screen.findAllByText('Istorijos SPK'))[0]).toBeVisible();
    await expect(screen.getByText(/^1 pasirinkt/)).toBeVisible();
  },
});

export const SeveralKinds = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { MultiCollectionSelectDialog, OverlayTrigger },
    template: `
      <OverlayTrigger label="Susieti įrašus" v-slot="{ open, setOpen }">
        <MultiCollectionSelectDialog :open :collections="['institutions', 'meetings']" title="Susieti įrašus" multiple @update:open="setOpen" />
      </OverlayTrigger>`,
  }),
  play: openOverlay,
});

export const Inline = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { InlineCollectionSelect },
    template:
      '<div class="max-w-xl"><InlineCollectionSelect collection="duties" confirm-label="Pridėti" multiple /></div>',
  }),
});

export const People = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { PeopleSearchField },
    setup: () => ({ chosen: ref<MemberHit[]>([{ id: 'user-9', name: 'Ona Onaitė' }]) }),
    template:
      '<div class="max-w-md"><PeopleSearchField v-model="chosen" aria-label="Žmonės" /></div>',
  }),
});

/** Former members stay out of the results until asked for. */
export const FormerPeople = People.extend({
  play: async ({ canvas }) => {
    await userEvent.type(canvas.getByRole('combobox'), 'ieva');
    await expect(await canvas.findByRole('option', { name: /Ieva Petrauskaitė/ })).toBeVisible();
    await expect(canvas.queryByRole('option', { name: /Ieva Buvusi/ })).toBeNull();

    await userEvent.click(await canvas.findByRole('option', { name: 'Rodyti buvusius · 1' }));
    await expect(await canvas.findByRole('option', { name: /Ieva Buvusi/ })).toBeVisible();
    await expect(canvas.queryByRole('option', { name: /Rodyti buvusius/ })).toBeNull();
  },
});

export const OneRecordPhone = OneRecord.extend({
  ...phoneStory,
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const row = await screen.findByRole('radio', { name: 'MIF taryba' });
    await userEvent.click(row);
    await expect(row).toBeVisible();
    await expect(row).toBeChecked();
    await expect(screen.queryByRole('button', { name: 'Atgal į sąrašą' })).toBeNull();

    const details = screen.getByRole('button', { name: 'Peržiūrėti „MIF taryba“' });
    await userEvent.click(details);
    const back = screen.getByRole('button', { name: 'Atgal į sąrašą' });
    await expect(back).toHaveFocus();
    await expect(
      await screen.findByRole('link', { name: 'Atidaryti instituciją' }),
    ).toHaveAttribute('rel', 'noopener noreferrer');
    await userEvent.click(back);
    await expect(details).toHaveFocus();
    await expect(row).toBeChecked();
  },
});
