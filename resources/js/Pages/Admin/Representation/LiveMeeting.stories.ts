import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { computed, defineComponent, h, onScopeDispose, provide, ref, type PropType } from 'vue';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { createLiveRecord, type LiveEdit } from '@/mocks/liveRecord';
import { inDocsFrame } from '@/mocks/overlayStory';
import { RECORD_PROPS_PATCH, STORY_MEETING_ID } from '@/Pages/Admin/recordPageStory';
import { liveUpdatesHeld } from '@/Plugins/inertiaLive';
import { AgendaItemType } from '@/Types/enums';
import type { AgendaListItem, FullAgendaItem, MeetingCompletion, MeetingRecord } from '@/Types/MeetingPage';

import meetingPage from './ShowMeeting.stories';

interface MeetingProps {
  meeting: MeetingRecord;
  completion: MeetingCompletion;
}

const ona = { id: 'ona', name: 'Ona Petraitytė' };
const jonas = { id: 'jonas', name: 'Jonas Jonaitis' };

const agenda = (change: (items: AgendaListItem[]) => AgendaListItem[]) => (props: MeetingProps): MeetingProps => ({
  ...props,
  meeting: { ...props.meeting, agenda_items: change(props.meeting.agenda_items) },
});
const changeItem = (id: string, changes: Partial<FullAgendaItem>) => agenda(items => items.map(item => (item.id === id ? { ...item, ...changes } as AgendaListItem : item)));

const vote: LiveEdit<MeetingProps> = {
  label: 'Ona records a vote',
  actor: ona,
  apply: props => ({
    ...changeItem('item-2', { votes: [{ is_main: true, is_consensus: false, student_vote: 'positive', decision: 'positive', student_benefit: 'positive' }] })(props),
    completion: { ...props.completion, missingActions: props.completion.missingActions.filter(action => !('agenda_item_id' in action) || action.agenda_item_id !== 'item-2') },
  }),
};
const rename: LiveEdit<MeetingProps> = { label: 'Jonas renames an item', actor: jonas, apply: changeItem('item-4', { title: 'Dėl bendrabučių vietų' }) };
const add: LiveEdit<MeetingProps> = {
  label: 'Ona adds an item',
  actor: ona,
  apply: agenda(items => [...items, { ...items.at(-1), id: `item-new-${items.length}`, order: items.length + 1, title: 'Dėl egzaminų sesijos datų', type: AgendaItemType.Informational } as AgendaListItem]),
};
const remove: LiveEdit<MeetingProps> = { label: 'Jonas removes the first item', actor: jonas, apply: agenda(items => items.slice(1)) };
const deleteMeeting: LiveEdit<MeetingProps> = { label: 'Ona deletes the meeting', actor: ona, deletes: true };

const EDITS = [vote, rename, add, remove, deleteMeeting];
const PLAY_EVERY_MS = 4000;

const LiveMeeting = defineComponent({
  props: { page: { type: Object as PropType<object>, required: true } },
  emits: ['restart'],
  setup(props, { emit }) {
    const record = createLiveRecord<MeetingProps>(`records.meeting.${STORY_MEETING_ID}`);
    provide(RECORD_PROPS_PATCH, pageProps => record.pageProps(pageProps as unknown as MeetingProps) as unknown as Record<string, unknown>);

    const playing = ref(false);
    let timer: ReturnType<typeof setInterval> | undefined;
    const stop = () => {
      clearInterval(timer);
      playing.value = false;
    };
    onScopeDispose(stop);

    const deleted = computed(() => record.saved.value.some(edit => edit.deletes));
    const save = (edit: LiveEdit<MeetingProps>) => {
      record.save(edit);
      if (deleted.value) stop();
    };
    const next = () => {
      const edit = EDITS.find(candidate => !record.saved.value.includes(candidate));
      if (edit) save(edit);
    };
    const play = () => {
      playing.value = true;
      timer = setInterval(next, PLAY_EVERY_MS);
    };
    const pageState = computed(() => {
      if (deleted.value) return 'record deleted';
      if (liveUpdatesHeld.value) return 'waiting until you finish';

      return record.loaded.value < record.saved.value.length ? 'refreshing' : 'up to date';
    });

    return () => h('div', [
      // Pressing a button here is someone else's click, so it leaves your focus where it was.
      h('section', { 'aria-label': 'Other people', 'class': 'border-b border-border bg-card px-4 py-3 text-sm text-foreground', 'onMousedown': (event: MouseEvent) => event.preventDefault() }, [
        h('div', { class: 'flex flex-wrap items-center gap-2' }, [
          h(Button, { voice: 'sentence', disabled: playing.value || deleted.value, onClick: play }, () => 'Play all, one every 4 s'),
          ...EDITS.map(edit => h(Button, { key: edit.label, variant: 'outline', voice: 'sentence', disabled: deleted.value || record.saved.value.includes(edit), onClick: () => save(edit) }, () => edit.label)),
          h(Button, { variant: 'ghost', voice: 'sentence', onClick: () => emit('restart') }, () => 'Start over'),
        ]),
        h('p', { 'class': 'mt-2 tabular-nums', 'data-testid': 'live-state' }, `Saved by others ${record.saved.value.length} · Your page: ${pageState.value}`),
      ]),
      h(props.page),
    ]);
  },
});

/**
 * Your meeting page while two colleagues work on the same meeting. Press a button in the top bar to make one of
 * their changes: a line above the title names them, and the changed row is tinted for a moment. To see how it waits
 * for you, press "Play all", then open "Pridėti punktų" and start typing. The page stays still until you close it.
 */
const meta = preview.meta({
  title: 'Admin/Record pages/Meeting, live changes',
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen', controls: { disable: true } },
  tags: ['record-page', '!autodocs'],
  render: (_args, context) => {
    type RenderParameters = Parameters<NonNullable<typeof meetingPage.input.render>>;
    const page = meetingPage.input.render!({ ...meetingPage.input.args, state: 'missing_votes' } as RenderParameters[0], context as unknown as RenderParameters[1]) as object;

    return {
      setup() {
        const round = ref(0);

        return () => h(LiveMeeting, { key: round.value, page, onRestart: () => round.value++ });
      },
    };
  },
});

export default meta;

const press = (canvasElement: HTMLElement, label: string) => within(canvasElement).getByText(label).closest('button')!.click();
const mark = (canvasElement: HTMLElement) => canvasElement.querySelector('[data-slot="live-update-mark"]');

/** Try it yourself. */
export const SomeoneElseEdits = meta.story({ name: 'Someone else edits' });

export const VoteAppears = meta.story({
  name: 'A vote appears',
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await waitFor(() => expect(mark(canvasElement)).not.toBeNull());
    press(canvasElement, vote.label);
    await waitFor(() => expect(mark(canvasElement)).toHaveTextContent(ona.name));
    await waitFor(() => expect(canvasElement.querySelector('[data-testid="live-state"]')).toHaveTextContent('up to date'));
  },
});

/** Close the sheet to let the waiting change in. */
export const WaitsWhileYouType = meta.story({
  name: 'Waits while you type',
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click((await within(canvasElement).findAllByRole('button', { name: /Pridėti punktų/ }))[0]!);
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
    await expect(within(canvasElement).getAllByText('Dėl stipendijų tvarkos').length).toBeGreaterThan(0);
  },
});
