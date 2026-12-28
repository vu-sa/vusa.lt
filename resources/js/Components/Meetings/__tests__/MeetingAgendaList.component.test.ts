import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, it, expect, vi } from 'vite-plus/test';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { commonStubs } from '@/tests/stubs';
import { AgendaItemType } from '@/Types/enums';
import type { AgendaListItem, FullAgendaItem, MeetingVote } from '@/Types/MeetingPage';

import MeetingAgendaList from '../MeetingAgendaList.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const baseStubs = {
  ...commonStubs,
  // Visual children we don't need to exercise here
  AdminVotingHelpButton: { template: '<div />' },
};

const makeVote = (overrides: Partial<MeetingVote> = {}): MeetingVote => ({
  id: 'v1',
  is_main: true,
  is_consensus: false,
  student_vote: null,
  decision: null,
  student_benefit: null,
  ...overrides,
});

const makeItem = (overrides: Partial<FullAgendaItem> = {}): FullAgendaItem => ({
  id: 'item-1',
  title: 'Test agenda item',
  order: 1,
  brought_by_students: false,
  is_private: false,
  start_time: null,
  end_time: null,
  comments_count: 0,
  has_notes: false,
  type: AgendaItemType.Voting,
  votes: [],
  can: { update: true, delete: true },
  ...overrides,
});

describe('MeetingAgendaList', () => {
  it('links every row to the agenda item record', () => {
    const wrapper = mount(MeetingAgendaList, {
      props: { agendaItems: [makeItem()], meetingId: 'm1' },
      global: { stubs: baseStubs },
    });

    const link = wrapper.find('a');
    expect(link.attributes('href')).toContain('agendaItems.show');
    expect(wrapper.text()).toContain('Test agenda item');
  });

  it('names what a partly filled item still needs, as its status may already look done', () => {
    const wrapper = mount(MeetingAgendaList, {
      props: {
        agendaItems: [makeItem(), makeItem({ id: 'item-2', order: 2, type: null })],
        meetingId: 'm1',
        missingActions: [
          {
            type: 'agenda_item_vote_missing',
            agenda_item_id: 'item-1',
            title: 'Test agenda item',
            position: 1,
            missing_fields: ['student_vote'],
          },
          {
            type: 'agenda_item_type_missing',
            agenda_item_id: 'item-2',
            title: 'Test agenda item',
            position: 2,
          },
        ],
      },
      global: { stubs: baseStubs },
    });

    expect(wrapper.findAll('[data-slot="agenda-missing"]')).toHaveLength(1);
    expect(wrapper.findAll('li')[0]!.find('[data-slot="agenda-missing"]').exists()).toBe(true);
  });

  it('offers editing only on items the user may update, beside the record link', async () => {
    const editable = makeItem({ can: { update: true, delete: true } });
    const wrapper = mount(MeetingAgendaList, {
      props: {
        agendaItems: [
          editable,
          makeItem({ id: 'item-2', order: 2, can: { update: false, delete: false } }),
        ],
        meetingId: 'm1',
      },
      global: { stubs: baseStubs },
    });

    const [first, second] = wrapper.findAllComponents(CollectionRow);
    expect(first!.props('actions')).toEqual([
      expect.objectContaining({ key: 'edit', primary: true, loading: false }),
    ]);
    expect(second!.props('actions')).toEqual([]);

    first!.vm.$emit('select', 'edit');
    expect(wrapper.emitted('edit')?.[0]).toEqual([expect.objectContaining({ id: editable.id })]);
  });

  it('sends a confirmed item to its page to edit, where the confirmation is asked about', () => {
    const wrapper = mount(MeetingAgendaList, {
      props: { agendaItems: [makeItem({ confirmed: true })], meetingId: 'm1' },
      global: { stubs: baseStubs },
    });

    expect(wrapper.getComponent(CollectionRow).props('actions')?.[0]).toMatchObject({
      key: 'edit',
      href: expect.stringContaining('agendaItems.show'),
    });
  });

  it('marks the item whose editor is loading', () => {
    const wrapper = mount(MeetingAgendaList, {
      props: { agendaItems: [makeItem()], meetingId: 'm1', loadingItemId: 'item-1' },
      global: { stubs: baseStubs },
    });

    expect(wrapper.getComponent(CollectionRow).props('actions')).toEqual([
      expect.objectContaining({ loading: true }),
    ]);
  });

  /** Deleting lives in the item's ⋯ now; the list only orders and adds. */
  it('has no delete control, and saves a changed order from the ordering mode', async () => {
    const wrapper = mount(MeetingAgendaList, {
      props: {
        agendaItems: [makeItem(), makeItem({ id: 'item-2', order: 2 })],
        meetingId: 'm1',
        canReorder: true,
      },
      global: { stubs: baseStubs },
    });

    expect(wrapper.find('[aria-label="Šalinti"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="sortable-row-list"]').exists()).toBe(false);

    const button = (label: string) =>
      wrapper.findAll('button').find((candidate) => candidate.text().includes(label))!;
    await button('Keisti tvarką').trigger('click');

    expect(wrapper.find('[data-slot="sortable-row-list"]').exists()).toBe(true);
    expect(wrapper.find('a').exists()).toBe(false);
    expect(button('Išsaugoti tvarką').attributes('disabled')).toBeDefined();

    await wrapper.findAll('[aria-label="Perkelti žemiau"]')[0]!.trigger('click');
    await button('Išsaugoti tvarką').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      expect.anything(),
      {
        meeting_id: 'm1',
        agenda_items: [
          { id: 'item-2', order: 1 },
          { id: 'item-1', order: 2 },
        ],
      },
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('frames an empty agenda as its own panel', () => {
    const wrapper = mount(MeetingAgendaList, {
      props: { agendaItems: [], meetingId: 'm1' },
      global: { stubs: baseStubs },
    });

    expect(wrapper.get('[data-slot="empty-state"]').classes()).toContain('u-panel');
  });

  /** A compact coloured word, not a boxed badge or a "Trūksta: …" line under every title. */
  it("shows each item's status as one compact word", () => {
    const wrapper = mount(MeetingAgendaList, {
      props: { agendaItems: [makeItem({ type: null })], meetingId: 'm1' },
      global: { stubs: baseStubs },
    });

    expect(wrapper.find('[data-slot="agenda-status"]').text()).toBe('Nepažymėtas');
    expect(wrapper.find('[data-slot="status-badge"]').exists()).toBe(false);
  });

  /** A pasted agenda is the usual way an empty meeting gets filled, so it leads. */
  it('offers pasting first, then line-by-line, from the empty state', async () => {
    const wrapper = mount(MeetingAgendaList, {
      props: { agendaItems: [], meetingId: 'm1', canAdd: true },
      global: { stubs: baseStubs },
    });

    const buttons = wrapper.findAll('button');
    await buttons
      .find((button) => button.text().includes('meetings.agenda.paste_agenda'))!
      .trigger('click');
    await buttons
      .find((button) => button.text().includes('meetings.agenda.add_one_by_one'))!
      .trigger('click');

    expect(wrapper.emitted('add')).toEqual([['paste'], ['lines']]);
  });

  it('offers no add affordance to someone who cannot add', () => {
    const wrapper = mount(MeetingAgendaList, {
      props: { agendaItems: [], meetingId: 'm1' },
      global: { stubs: baseStubs },
    });

    expect(wrapper.text()).not.toContain('meetings.agenda.paste_agenda');
    expect(wrapper.text()).toContain('meetings.agenda.empty_readonly');
  });

  it('shows the vote count label only when there is more than one vote', () => {
    const single = mount(MeetingAgendaList, {
      props: {
        agendaItems: [
          makeItem({ votes: [makeVote({ id: 'v1', is_main: true, decision: 'positive' })] }),
        ],
        meetingId: 'm1',
      },
      global: { stubs: baseStubs },
    });
    expect(single.text()).not.toContain('balsavimai');

    const multiple = mount(MeetingAgendaList, {
      props: {
        agendaItems: [
          makeItem({
            votes: [
              makeVote({ id: 'v1', is_main: true, decision: 'positive' }),
              makeVote({ id: 'v2', is_main: false, decision: 'negative' }),
            ],
          }),
        ],
        meetingId: 'm1',
      },
      global: { stubs: baseStubs },
    });
    expect(multiple.text()).toContain('balsavimai');
  });

  /**
   * The marker used to be a coloured dot, which read as a warning on every item the
   * collaborative editor had ever been opened on. `has_notes` now means real content.
   */
  it('marks notes with a neutral icon, only when the item has them', () => {
    const without = mount(MeetingAgendaList, {
      props: { agendaItems: [makeItem()], meetingId: 'm1' },
      global: { stubs: baseStubs },
    });
    expect(without.find('[aria-label="Yra pastabų"]').exists()).toBe(false);

    const withNotes = mount(MeetingAgendaList, {
      props: { agendaItems: [makeItem({ has_notes: true })], meetingId: 'm1' },
      global: { stubs: baseStubs },
    });
    expect(withNotes.find('[aria-label="Yra pastabų"]').exists()).toBe(true);
  });

  it('marks description and student position with their section icons when present', () => {
    const without = mount(MeetingAgendaList, {
      props: { agendaItems: [makeItem()], meetingId: 'm1' },
      global: { stubs: baseStubs },
    });
    expect(without.find('[aria-label="meetings.item.description"]').exists()).toBe(false);
    expect(without.find('[aria-label="meetings.item.student_position"]').exists()).toBe(false);

    const filled = mount(MeetingAgendaList, {
      props: {
        agendaItems: [
          makeItem({ description: 'Diskutuota', position_progress: { written: 1, total: 4 } }),
        ],
        meetingId: 'm1',
      },
      global: { stubs: baseStubs },
    });
    expect(filled.find('[aria-label="meetings.item.description"]').exists()).toBe(true);
    expect(filled.find('[aria-label="meetings.item.student_position"]').exists()).toBe(true);
  });

  it('counts a decision-only vote as discussed for an internal body', () => {
    const items = [
      makeItem({ votes: [makeVote({ id: 'v1', is_main: true, decision: 'positive' })] }),
      makeItem({ id: 'item-2', order: 2, votes: [] }),
    ];

    const internal = mount(MeetingAgendaList, {
      props: { agendaItems: items, meetingId: 'm1', requiresStudentPerspective: false },
      global: { stubs: baseStubs },
    });
    expect(internal.find('[data-slot="agenda-status"]').text()).toBe('Priimtas');

    // External bodies still wait for the student perspective before calling a vote discussed
    const external = mount(MeetingAgendaList, {
      props: { agendaItems: items, meetingId: 'm1' },
      global: { stubs: baseStubs },
    });
    expect(external.find('[data-slot="agenda-status"]').text()).not.toBe('Priimtas');
  });

  describe('opened rows', () => {
    const open = (wrapper: ReturnType<typeof mount>, id = 'item-1') =>
      wrapper.get(`[data-testid="agenda-row-toggle-${id}"]`).trigger('click');
    const answered = makeVote({ decision: 'positive', student_vote: 'positive' });
    const list = (agendaItems: AgendaListItem[], props: Record<string, unknown> = {}) =>
      mount(MeetingAgendaList, {
        props: { agendaItems, meetingId: 'm1', ...props },
        global: { stubs: baseStubs },
      });

    it('lets an editor record the vote, and shows an answered or confirmed one as text', async () => {
      const wrapper = list([
        makeItem({ votes: [makeVote()] }),
        makeItem({ id: 'item-2', order: 2, votes: [answered] }),
        makeItem({ id: 'item-3', order: 3, votes: [answered], confirmed: true }),
      ]);
      await wrapper.get('[data-testid="agenda-toggle-all"]').trigger('click');
      const [first, second, third] = wrapper.findAll('[data-slot="agenda-item-row-details"]');

      expect(first!.find('[data-testid="vote-decision-positive"]').exists()).toBe(true);
      expect(first!.find('[data-testid="vote-student_benefit-positive"]').exists()).toBe(false);
      expect(second!.findAll('button').map((button) => button.attributes('data-testid'))).toEqual([
        'agenda-row-change-votes',
      ]);
      expect(third!.find('button').exists()).toBe(false);
    });

    it('asks for a missing type, and only of an editor', async () => {
      const untyped = makeItem({ type: null });
      const editor = list([untyped]);
      await open(editor);
      expect(editor.find('[data-testid="agenda-item-type-voting"]').exists()).toBe(true);

      const reader = list([{ ...untyped, can: { update: false, delete: false } }]);
      await open(reader);
      expect(reader.find('[data-testid="agenda-item-type-voting"]').exists()).toBe(false);
      expect(reader.text()).toContain('meetings.agenda.nothing_recorded');
    });

    it('opens nothing for a hidden item or an empty break', () => {
      const wrapper = list([
        {
          id: 'item-1',
          order: 1,
          is_private: true,
          is_redacted: true,
          title: 'Vidinis klausimas',
          can: { update: false, delete: false },
        },
        makeItem({ id: 'item-2', order: 2, type: AgendaItemType.Break }),
      ]);

      expect(wrapper.find('[data-testid^="agenda-row-toggle-"]').exists()).toBe(false);
    });

    it('starts at the first item to record once the meeting was held', () => {
      const items = [
        makeItem({ votes: [answered] }),
        makeItem({ id: 'item-2', order: 2, votes: [makeVote()] }),
      ];
      const missingActions = [
        {
          type: 'agenda_item_vote_missing',
          agenda_item_id: 'item-2',
          title: 'x',
          position: 2,
          missing_fields: ['decision'],
        },
      ];

      expect(
        list(items, { missingActions, held: true }).findAll(
          '[data-slot="agenda-item-row-details"]',
        ),
      ).toHaveLength(1);
      expect(
        list(items, { missingActions }).findAll('[data-slot="agenda-item-row-details"]'),
      ).toHaveLength(0);
    });

    it('keeps the choices when a colleague removes the only vote', async () => {
      const wrapper = mount(MeetingAgendaList, {
        props: { agendaItems: [makeItem({ votes: [makeVote()] })], meetingId: 'm1' },
        global: { stubs: baseStubs },
      });
      await wrapper.get('[data-testid="agenda-row-toggle-item-1"]').trigger('click');
      await wrapper.setProps({ agendaItems: [makeItem({ votes: [] })] });

      expect(
        wrapper.find('[data-slot="agenda-item-row-details"] [data-row] [aria-pressed]').exists(),
      ).toBe(true);
    });

    it('closes for ordering', async () => {
      const wrapper = list(
        [makeItem({ votes: [answered] }), makeItem({ id: 'item-2', order: 2 })],
        { canReorder: true },
      );
      await open(wrapper);
      await wrapper
        .findAll('button')
        .find((button) => button.text() === 'Keisti tvarką')!
        .trigger('click');

      expect(wrapper.find('[data-slot="agenda-item-row-details"]').exists()).toBe(false);
      expect(wrapper.find('[data-testid^="agenda-row-toggle-"]').exists()).toBe(false);
    });
  });
});
