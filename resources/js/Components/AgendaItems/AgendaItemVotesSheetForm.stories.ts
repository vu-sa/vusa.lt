import { useForm } from '@inertiajs/vue3';
import { expect, screen, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { agendaItemFormData } from '@/Composables/useAgendaItemAutosave';
import { agendaItem, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';

import AgendaItemVotesSheetForm from './AgendaItemVotesSheetForm.vue';

type StoryProps = Omit<InstanceType<typeof AgendaItemVotesSheetForm>['$props'], 'form'>;

/** Votes of one agenda item: titles, notes, order and the main one. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(AgendaItemVotesSheetForm, 'Redaguoti balsavimus', () => ({
    form: useForm(agendaItemFormData(agendaItem)),
  })),
  title: 'Admin/Meetings/Votes form',
  component: AgendaItemVotesSheetForm as new () => { $props: StoryProps },
  globals: { surface: 'admin' },
  args: {
    open: false,
    saveThen: (callback) => callback(),
    createdAt: timestamps.created_at,
    updatedAt: timestamps.updated_at,
  },
});

export default meta;

export const Default = meta.story();

export const EditVotesWithoutSaving = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await openOverlay({ canvasElement });
    const dialog = within(screen.getByRole('dialog'));
    const makeMain = dialog.getByRole('button', { name: 'Žymėti pagrindiniu' });
    await userEvent.click(makeMain);
    await expect(makeMain).toHaveAttribute('aria-pressed', 'true');
    await expect(screen.getByRole('dialog')).toBeVisible();

    await userEvent.click(dialog.getAllByRole('button', { name: 'Šalinti balsavimą' })[0]!);
    await expect(screen.getByRole('dialog')).toBeVisible();
    await expect(dialog.getAllByRole('button', { name: 'Šalinti balsavimą' })).toHaveLength(1);
  },
});
