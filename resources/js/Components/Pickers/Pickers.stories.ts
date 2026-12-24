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
  title: 'Admin/Forms/Building blocks/Search pickers',
  component: CollectionSelectDialog,
  subcomponents: { MultiCollectionSelectDialog, InlineCollectionSelect, PeopleSearchField },
  globals: { surface: 'admin' },
  parameters: {
    a11y: { test: 'error' },
    controls: { include: ['collection', 'multiple', 'title', 'description', 'confirmLabel', 'allowEmpty'] },
    docs: { story: { inline: false, height: '640px' } },
  },
  argTypes: { collection: { control: 'select', options: ['institutions', 'duties', 'meetings'] } },
  args: { open: false, collection: 'institutions', multiple: false, title: 'Pasirink instituciją', allowEmpty: false },
});

export default meta;

export const OneRecord = meta.story({ ...overlayStory(CollectionSelectDialog, 'Pasirinkti') });

/** The choice survives a new search. */
export const SeveralRecords = meta.story({
  ...overlayStory(CollectionSelectDialog, 'Pasirinkti'),
  args: { multiple: true, title: 'Pasirink institucijas' },
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    await userEvent.click((await screen.findAllByRole('checkbox'))[0]!);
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
    template: '<div class="max-w-xl"><InlineCollectionSelect collection="duties" confirm-label="Pridėti" multiple /></div>',
  }),
});

export const People = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { PeopleSearchField },
    setup: () => ({ chosen: ref<MemberHit[]>([{ id: 'user-9', name: 'Ona Onaitė' }]) }),
    template: '<div class="max-w-md"><PeopleSearchField v-model="chosen" aria-label="Žmonės" /></div>',
  }),
});

export const OneRecordPhone = OneRecord.extend({ ...phoneStory });
