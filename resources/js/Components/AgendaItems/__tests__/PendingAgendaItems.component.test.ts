import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import AgendaItemJourney from '@/Components/AgendaItems/AgendaItemJourney.vue';
import PendingAgendaItemsSection from '@/Components/AgendaItems/PendingAgendaItemsSection.vue';
import {
  templatedRowsPayload,
  type TemplatedAgendaRow,
} from '@/Components/AgendaItems/templatedAgendaRows';
import TemplatedAgendaRowsEditor from '@/Components/AgendaItems/TemplatedAgendaRowsEditor.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import {
  handoffAtCentral,
  handoffCase,
  handoffFromFaculty,
  handoffMembers,
  pendingForCentral,
  pendingItems,
} from '@/mocks/agendaHandoffFixtures';
import type { AgendaItemHandoff } from '@/Types/PendingAgendaItem';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

describe('waiting agenda items', () => {
  beforeEach(() => vi.clearAllMocks());

  const mountEditor = () => {
    const wrapper = mount(TemplatedAgendaRowsEditor, {
      props: {
        // The body itself offers no template: the waiting items bring theirs.
        schemas: [],
        pending: pendingForCentral(),
        modelValue: [] as TemplatedAgendaRow[],
        'onUpdate:modelValue': (rows: TemplatedAgendaRow[]) =>
          wrapper.setProps({ modelValue: rows }),
      },
    });
    return wrapper;
  };

  it('turns a tapped item into a filled row linked to the earlier one, and brings it back when removed', async () => {
    const wrapper = mountEditor();
    await wrapper.findAll('[data-testid="pending-agenda-add"]')[1]!.trigger('click');

    expect(wrapper.findAll('[data-testid="pending-agenda-add"]')).toHaveLength(1);
    expect(wrapper.find<HTMLInputElement>('[data-field="full_name"]').element.value).toBe(
      handoffCase.data.full_name,
    );
    expect(templatedRowsPayload(wrapper.props('modelValue'))).toMatchObject({
      templates: ['staff_evaluation'],
      originItemIds: [handoffCase.facultyItemId],
    });
    // The server refuses any field beyond the carried ones.
    expect(templatedRowsPayload(wrapper.props('modelValue')).templateData).toEqual([
      handoffCase.data,
    ]);

    await wrapper.find('[data-action="remove-row"]').trigger('click');
    expect(wrapper.findAll('[data-testid="pending-agenda-add"]')).toHaveLength(2);
  });

  it('adds every waiting item once', async () => {
    const wrapper = mountEditor();
    await wrapper.find('[data-testid="pending-agenda-add-all"]').trigger('click');

    expect(templatedRowsPayload(wrapper.props('modelValue')).originItemIds).toEqual(
      pendingItems.map((item) => item.id),
    );
    expect(wrapper.find('[data-slot="pending-agenda-picker"]').exists()).toBe(false);
  });

  it('offers handling only to those who may record the body’s meetings', () => {
    const keys = (
      canHandle: boolean,
      upcomingMeeting: { id: string; start_time: string } | null = null,
    ) =>
      mount(PendingAgendaItemsSection, {
        props: { pending: pendingForCentral({ can_handle: canHandle }), upcomingMeeting },
      })
        .findAllComponents(CollectionRow)
        .map((row) => (row.props('actions') ?? []).map((action) => action.key));

    expect(keys(false)).toEqual([[], ['origin']]);
    expect(keys(true)).toEqual([
      ['record', 'dismiss'],
      ['record', 'origin', 'dismiss'],
    ]);
    expect(keys(true, { id: 'm1', start_time: handoffCase.centralMeeting })[0]).toEqual([
      'add',
      'record',
      'dismiss',
    ]);
  });

  it('dismisses and restores an item for the receiving body', () => {
    const wrapper = mount(PendingAgendaItemsSection, { props: { pending: pendingForCentral() } });
    wrapper.findAllComponents(CollectionRow)[1]!.vm.$emit('select', 'dismiss');
    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('institutions.pendingAgendaItems.dismiss'),
      {},
      expect.objectContaining({ preserveScroll: true }),
    );

    wrapper.findAllComponents(CollectionRow)[0]!.vm.$emit('select', 'record');
    expect(wrapper.emitted('record')).toEqual([[pendingItems[0]]]);
  });

  it('leads to the item’s page here, or to the original for those who only read it', () => {
    const hrefs = (canHandle: boolean) =>
      mount(PendingAgendaItemsSection, {
        props: {
          pending: pendingForCentral({
            items: pendingItems.map((item) => ({ ...item, can_handle: canHandle })),
          }),
        },
      })
        .findAll('a')
        .map((link) => link.attributes('href'));

    expect(hrefs(true)).toEqual([
      expect.stringContaining('institutions.pendingAgendaItems.show'),
      expect.stringContaining('institutions.pendingAgendaItems.show'),
    ]);
    expect(hrefs(false)).toEqual([pendingItems[1]!.url]);
  });

  describe('the item’s journey', () => {
    const journey = (handoff: AgendaItemHandoff, openThread: number | null = null) =>
      mount(AgendaItemJourney, {
        props: { here: { institution: 'Čia', members: handoff.here }, handoff, openThread },
        global: { stubs: { DiscussionPanel: true } },
      });

    it('shows where the item came from and where it goes', () => {
      const earlier = journey(handoffAtCentral);
      expect(earlier.findAll('[data-step]').map((step) => step.attributes('data-step'))).toEqual([
        'from',
        'here',
      ]);
      expect(earlier.text()).toContain('Priimtas');
      expect(earlier.text()).toContain('Už');

      const later = journey(handoffFromFaculty('waiting'));
      expect(later.findAll('[data-step]').map((step) => step.attributes('data-step'))).toEqual([
        'here',
        'to',
      ]);
      expect(later.get('[data-step="to"]').text()).toContain('pending_agenda.title');
    });

    it('shows who sits in each institution', () => {
      const members = journey(handoffAtCentral).findAll(
        '[data-step] [data-slot="journey-members"]',
      );

      expect(members).toHaveLength(2);
      handoffMembers.faculty.forEach(({ name }) => expect(members[0]!.text()).toContain(name));
      handoffMembers.central.forEach(({ name }) => expect(members[1]!.text()).toContain(name));
    });

    it('keeps the conversation closed until it is asked for or a notification links to it', async () => {
      const panel = (wrapper: ReturnType<typeof journey>) =>
        wrapper.findComponent({ name: 'DiscussionPanel' });
      const closed = journey(handoffFromFaculty('decided'));
      expect(panel(closed).exists()).toBe(false);

      await closed.get('[data-testid="handoff-thread-toggle"]').trigger('click');
      expect(panel(closed).props()).toMatchObject({
        commentableType: 'agendaItemHandoff',
        commentableId: '2',
      });
      expect(panel(journey(handoffFromFaculty('decided'), 2)).exists()).toBe(true);

      panel(closed).vm.$emit('count', 5);
      await closed.vm.$nextTick();
      expect(closed.get('[data-testid="handoff-thread-toggle"]').text()).toContain('· 5');
    });
  });
});
