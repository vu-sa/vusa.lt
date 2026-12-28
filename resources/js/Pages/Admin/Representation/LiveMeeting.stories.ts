import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { liveRecordStage, type LiveEdit } from '@/mocks/liveRecord';
import { inDocsFrame } from '@/mocks/overlayStory';
import { STORY_MEETING_ID } from '@/Pages/Admin/recordPageStory';
import { AgendaItemType } from '@/Types/enums';
import type {
  AgendaListItem,
  FullAgendaItem,
  MeetingCompletion,
  MeetingRecord,
} from '@/Types/MeetingPage';

import meetingPage from './ShowMeeting.stories';
import ShowMeeting from './ShowMeeting.vue';

interface MeetingProps {
  meeting: MeetingRecord;
  completion: MeetingCompletion;
}

const ona = { id: 'ona', name: 'Ona Petraitytė' };
const jonas = { id: 'jonas', name: 'Jonas Jonaitis' };

const agenda =
  (change: (items: AgendaListItem[]) => AgendaListItem[]) =>
  (props: MeetingProps): MeetingProps => ({
    ...props,
    meeting: { ...props.meeting, agenda_items: change(props.meeting.agenda_items) },
  });
const changeItem = (id: string, changes: Partial<FullAgendaItem>) =>
  agenda((items) =>
    items.map((item) => (item.id === id ? ({ ...item, ...changes } as AgendaListItem) : item)),
  );

const vote: LiveEdit<MeetingProps> = {
  label: 'Ona records a vote',
  actor: ona,
  apply: (props) => ({
    ...changeItem('item-2', {
      votes: [
        {
          is_main: true,
          is_consensus: false,
          student_vote: 'positive',
          decision: 'positive',
          student_benefit: 'positive',
        },
      ],
    })(props),
    completion: {
      ...props.completion,
      missingActions: props.completion.missingActions.filter(
        (action) => !('agenda_item_id' in action) || action.agenda_item_id !== 'item-2',
      ),
    },
  }),
};
const rename: LiveEdit<MeetingProps> = {
  label: 'Jonas renames an item',
  actor: jonas,
  apply: changeItem('item-4', { title: 'Dėl bendrabučių vietų' }),
};
const add: LiveEdit<MeetingProps> = {
  label: 'Ona adds an item',
  actor: ona,
  apply: agenda((items) => [
    ...items,
    {
      ...items.at(-1),
      id: `item-new-${items.length}`,
      order: items.length + 1,
      title: 'Dėl egzaminų sesijos datų',
      type: AgendaItemType.Informational,
    } as AgendaListItem,
  ]),
};
const remove: LiveEdit<MeetingProps> = {
  label: 'Jonas removes the first item',
  actor: jonas,
  apply: agenda((items) => items.filter((item) => item.id !== 'item-1')),
};
const move: LiveEdit<MeetingProps> = {
  label: 'Ona moves the last item to the top',
  actor: ona,
  apply: agenda((items) => {
    const last = items.reduce((a, b) => (b.order > a.order ? b : a));

    return items.map((item) => ({ ...item, order: item === last ? 1 : item.order + 1 }));
  }),
};
const deleteMeeting: LiveEdit<MeetingProps> = {
  label: 'Ona deletes the meeting',
  actor: ona,
  deletes: true,
};

const EDITS = [vote, rename, add, move, remove, deleteMeeting];
/**
 * Your meeting page while two colleagues work on the same meeting. Press a button in the top bar to make one of
 * their changes: a chip above the title names
 * them and counts what they did, and the row shows it: a new one opens, a moved one slides, an edited one marks the part that differs. To see how it waits
 * for you, press "Play all", then open "Pridėti klausimų" and start typing. The page stays still until you close it.
 */
const meta = preview.meta({
  title: 'Admin/Meetings/Meeting live changes',
  component: ShowMeeting as Component,
  globals: { surface: 'admin' },
  parameters: {
    layout: 'fullscreen',
    controls: { disable: true },
    docs: { story: { inline: false, height: '720px' } },
  },
  tags: ['record-page'],
  render: (_args, context) => {
    type RenderParameters = Parameters<NonNullable<typeof meetingPage.input.render>>;
    const page = meetingPage.input.render!(
      { ...meetingPage.input.args, state: 'missing_votes' } as RenderParameters[0],
      context as unknown as RenderParameters[1],
    ) as object;

    return liveRecordStage(page, `records.meeting.${STORY_MEETING_ID}`, EDITS);
  },
});

export default meta;

const press = (canvasElement: HTMLElement, label: string) =>
  within(canvasElement).getByText(label).closest('button')!.click();
const mark = (canvasElement: HTMLElement) =>
  canvasElement.querySelector('[data-slot="live-update-mark"]');

/** Try it yourself. */
export const SomeoneElseEdits = meta.story({ name: 'Someone else edits' });

export const VoteAppears = meta.story({
  name: 'A vote appears',
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await waitFor(() => expect(mark(canvasElement)).not.toBeNull());
    press(canvasElement, vote.label);
    await waitFor(() => expect(mark(canvasElement)).toHaveTextContent(ona.name));
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-testid="live-state"]')).toHaveTextContent(
        'up to date',
      ),
    );
  },
});

export const ItemMoves = meta.story({
  name: 'An item moves',
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await waitFor(() => expect(mark(canvasElement)).not.toBeNull());
    press(canvasElement, move.label);
    const rows = () => [
      ...canvasElement.querySelectorAll<HTMLElement>(
        '[data-slot="meeting-agenda-list"] [data-row-key]',
      ),
    ];
    await waitFor(() => expect(rows()[0]).toHaveAttribute('data-row-key', 'item-4'));
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches)
      await expect(rows()[0]!.getAnimations().length).toBeGreaterThan(0);
    await expect(canvasElement.querySelector('[data-tally="moved"]')).toHaveTextContent('1');
  },
});

export const ItemRemoved = meta.story({
  name: 'An item is removed',
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await waitFor(() => expect(mark(canvasElement)).not.toBeNull());
    press(canvasElement, remove.label);
    await waitFor(() => expect(canvasElement.querySelector('[data-row-key="item-1"]')).toBeNull());
    // The closing copy leaves nothing behind; an open row lists its votes in `li` too.
    await waitFor(
      () =>
        expect(
          canvasElement.querySelectorAll('[data-slot="meeting-agenda-list"] li:not(li li)'),
        ).toHaveLength(3),
      { timeout: 3000 },
    );
    await expect(
      canvasElement.querySelectorAll('[data-slot="agenda-item-row-details"] li'),
    ).toHaveLength(1);
    await expect(canvasElement.querySelector('[data-tally="removed"]')).toHaveTextContent('1');
  },
});

/** Close the sheet to let the waiting change in. */
export const WaitsWhileYouType = meta.story({
  name: 'Waits while you type',
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click(
      (await within(canvasElement).findAllByRole('button', { name: /Pridėti klausimų/ }))[0]!,
    );
    await screen.findByRole('dialog');
    press(canvasElement, rename.label);
    await waitFor(() => expect(mark(canvasElement)).toHaveTextContent('yra pakeitimų'));
    await expect(within(canvasElement).queryByText('Dėl bendrabučių vietų')).toBeNull();
  },
});

export const MeetingDeleted = meta.story({
  name: 'The meeting is deleted',
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await waitFor(() => expect(mark(canvasElement)).not.toBeNull());
    press(canvasElement, deleteMeeting.label);
    await waitFor(() => expect(mark(canvasElement)).toHaveTextContent('ištrinta'));
    await expect(
      within(canvasElement).getAllByText('Dėl stipendijų tvarkos').length,
    ).toBeGreaterThan(0);
  },
});
