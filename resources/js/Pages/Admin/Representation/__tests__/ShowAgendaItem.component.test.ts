import { router } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach, afterEach } from 'vite-plus/test';

import { publicTemplate, staffEvaluationTemplate } from '@/mocks/agendaTemplates';
import ShowAgendaItem from '@/Pages/Admin/Representation/ShowAgendaItem.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => {
  stubGlobal('route', (name?: string, params?: Record<string, string>) =>
    name === undefined
      ? { current: () => false }
      : `/mocked/${name}${params ? `?${new URLSearchParams(params).toString()}` : ''}`,
  );
});

const stubs = {
  ...commonStubs,
  AgendaItemNotesSidebar: { template: '<div data-testid="notes" />' },
  AgendaItemSheetForm: {
    name: 'AgendaItemSheetForm',
    props: ['open', 'form', 'canDelete', 'defaultStartTime', 'focusField', 'templateSchema'],
    template: '<div data-testid="sheet" :data-open="open" />',
  },
  AgendaItemTemplateDialog: {
    name: 'AgendaItemTemplateDialog',
    props: ['open', 'schemas', 'selected'],
    emits: ['change'],
    template: '<div />',
  },
  AgendaItemTypeDialog: {
    name: 'AgendaItemTypeDialog',
    props: ['open', 'form'],
    template: '<div data-testid="type-dialog" :data-open="open" />',
  },
  AgendaItemVotesSheetForm: {
    name: 'AgendaItemVotesSheetForm',
    props: ['open', 'form'],
    template: '<div data-testid="votes-sheet" :data-open="open" />',
  },
  RecordActivity: {
    name: 'RecordActivity',
    emits: ['cancelEmpty'],
    template: '<div data-testid="activity" />',
  },
  AdminVotingHelpButton: { template: '<div />' },
  TimePicker: { props: ['modelValue'], template: '<div />' },
};

const vote = (overrides: Record<string, unknown> = {}) => ({
  id: 'v1',
  is_main: true,
  is_consensus: false,
  title: { lt: '', en: '' },
  note: { lt: '', en: '' },
  decision: null,
  student_vote: null,
  student_benefit: null,
  order: 0,
  ...overrides,
});

const baseAgendaItem = {
  id: 'item-2',
  meeting_id: 'meet-1',
  title: { lt: 'Antras klausimas', en: '' },
  order: 2,
  brought_by_students: false,
  type: 'voting',
  student_position: { lt: '', en: '' },
  description: { lt: 'Aprašymas', en: '' },
  start_time: null,
  end_time: null,
  votes: [vote()],
  meeting: {
    id: 'meet-1',
    title: 'Posėdis',
    start_time: '2026-09-24T10:00:00Z',
    institutions: [{ id: 'i1', name: 'VU Senatas' }],
  },
};

const sibling = (
  id: string,
  order: number,
  missing: unknown = null,
  extra: Record<string, unknown> = {},
) => ({
  id,
  title: `Klausimas ${order}`,
  order,
  brought_by_students: false,
  start_time: null,
  end_time: null,
  missing,
  ...extra,
});

const missing = (id: string, position: number) => ({
  type: 'agenda_item_vote_missing',
  agenda_item_id: id,
  title: 'x',
  position,
  missing_fields: ['decision'],
});

const createWrapper = (props: Record<string, unknown> = {}) =>
  mount(ShowAgendaItem, {
    props: {
      agendaItem: baseAgendaItem,
      siblingAgendaItems: [sibling('item-1', 1), sibling('item-2', 2), sibling('item-3', 3)],
      abilities: { update: true, delete: true },
      ...props,
    },
    global: { stubs },
  });

describe('ShowAgendaItem.vue', () => {
  describe('confirming', () => {
    const ready = {
      ready: true,
      confirmed_at: null,
      confirmed_by: null,
      passes_to: [
        {
          institution: 'Centrinė komisija',
          members: [],
          recipients: [{ id: 'u1', name: 'Luna Meilūnaitė', profile_photo_path: null }],
          already_notified: false,
        },
      ],
      if_adopted: [{ institution: 'Centrinė komisija', members: [] }],
      completes_agenda: null,
    };
    const row = '[data-testid="agenda-item-journey"]';

    it('offers to confirm once the item is filled in', async () => {
      expect(createWrapper().find(row).exists()).toBe(false);
      const unfilled = createWrapper({ confirmation: { ...ready, ready: false } }).get(row);
      expect(unfilled.text()).toContain('pending_agenda.if_adopted');
      expect(unfilled.find('[data-testid="agenda-item-confirm"]').exists()).toBe(false);

      const button = createWrapper({ confirmation: ready }).get(
        '[data-testid="agenda-item-confirm"]',
      );
      expect(button.text()).toBe('agenda_confirmation.pass_on');
      await button.trigger('click');

      expect(router.post).toHaveBeenCalledWith(
        expect.stringContaining('/mocked/agendaItems.confirmation.store'),
        {},
        expect.objectContaining({ except: ['goalLinks'] }),
      );
    });

    it.each([
      ['confirming', ready],
      [
        'undoing',
        { ...ready, confirmed_at: '2026-12-01T10:00:00Z', confirmed_by: 'Luna Meilūnaitė' },
      ],
    ])('saves a pending answer before %s', async (_, confirmation) => {
      vi.mocked(router.post).mockClear();
      vi.mocked(router.delete).mockClear();
      const wrapper = createWrapper({ confirmation });
      const { form } = wrapper.getComponent({ name: 'AgendaItemSheetForm' }).props() as {
        form: { isDirty: boolean; patch: unknown };
      };
      form.isDirty = true;

      await wrapper.findAll(`${row} button`).at(-1)!.trigger('click');

      expect(form.patch).toHaveBeenCalled();
      expect(router.post).not.toHaveBeenCalled();
      expect(router.delete).not.toHaveBeenCalled();
    });

    it('lists only what is missing', () => {
      const agendaItem = {
        ...baseAgendaItem,
        type: 'voting',
        template: 'staff_evaluation',
        template_schema: staffEvaluationTemplate,
        template_data: {
          full_name: 'Jonas Jonaitis',
          position: 'professor',
          procedure: 'attestation',
        },
        votes: [
          {
            id: 'v1',
            is_main: true,
            is_consensus: false,
            decision: 'positive',
            student_vote: null,
            student_benefit: null,
            title: {},
            note: {},
            order: 0,
          },
        ],
      };
      const checks = createWrapper({
        agendaItem,
        confirmation: { ...ready, ready: false },
      }).findAll(`${row} [data-check]`);

      expect(checks.map((check) => check.attributes('data-check'))).toEqual([
        'votes',
        'student_position',
      ]);
      expect(checks.map((check) => check.attributes('data-optional'))).toEqual([undefined, 'true']);
      expect(checks[1]!.text()).toContain('0 / 4');
    });

    it('offers one confirm button on the page, the only brand action', () => {
      const wrapper = createWrapper({ confirmation: ready });

      expect(wrapper.findAll('[data-testid^="agenda-item-confirm"]')).toHaveLength(1);
      expect(wrapper.get('[data-testid="agenda-item-confirm"]').classes()).toContain(
        'bg-brand-fill',
      );
      expect(wrapper.get('[data-testid="agenda-item-edit"]').classes()).not.toContain(
        'bg-brand-fill',
      );
      expect(
        createWrapper({ confirmation: { ...ready, passes_to: [] } })
          .get('[data-testid="agenda-item-confirm"]')
          .text(),
      ).toBe('agenda_confirmation.confirm');
    });

    it('says who will be told, and warns when nobody will', () => {
      const journey = (confirmation: unknown) => createWrapper({ confirmation }).get(row).text();

      expect(journey(ready)).toContain('Luna Meilūnaitė');
      expect(
        journey({ ...ready, passes_to: [{ ...ready.passes_to[0], recipients: [] }] }),
      ).toContain('agenda_confirmation.notified_none');
      expect(
        journey({ ...ready, passes_to: [{ ...ready.passes_to[0], already_notified: true }] }),
      ).toContain('agenda_confirmation.notified_already');
      expect(
        journey({ ...ready, passes_to: [], completes_agenda: { recipients: [], followers: 3 } }),
      ).toContain('agenda_confirmation.last_unconfirmed');
    });

    it('does not repeat the members when all of them will be told', () => {
      const [stop] = ready.passes_to;
      const next = (members: unknown[]) =>
        createWrapper({ confirmation: { ...ready, passes_to: [{ ...stop, members }] } }).get(
          `${row} [data-step="next"]`,
        );

      const same = next(stop!.recipients);
      expect(same.text()).toContain('agenda_confirmation.notified_members');
      expect(same.find('[data-slot="labelled-users-fact"]').exists()).toBe(false);
      expect(
        next([...stop!.recipients, { id: 'u2', name: 'Ona Onaitė', profile_photo_path: null }])
          .find('[data-slot="labelled-users-fact"]')
          .exists(),
      ).toBe(true);
    });

    it('says before confirming whether the student position goes along', () => {
      const note = (studentPosition: string) =>
        createWrapper({
          confirmation: ready,
          agendaItem: { ...baseAgendaItem, student_position: { lt: studentPosition, en: '' } },
        })
          .get(row)
          .text();

      expect(note('Pritariame')).toContain('agenda_confirmation.shares ');
      expect(note('')).toContain('agenda_confirmation.shares_vote');
    });

    it('names the next institution before the vote, until the item is refused', () => {
      const named = (decision: string | null) =>
        createWrapper({
          agendaItem: { ...baseAgendaItem, votes: [vote({ decision })] },
          confirmation: { ...ready, ready: false, passes_to: [] },
        })
          .find(`${row} [data-step="next"]`)
          .exists();

      expect([named(null), named('positive'), named('negative')]).toEqual([true, true, false]);
    });

    it('says who confirmed it and lets only an editor undo that', async () => {
      const confirmation = {
        ready: true,
        confirmed_at: '2026-12-01T10:00:00Z',
        confirmed_by: 'Luna Meilūnaitė',
        passes_to: [],
        if_adopted: [],
        completes_agenda: null,
      };
      const reader = createWrapper({ confirmation, abilities: { update: false, delete: false } });
      expect(reader.get(row).text()).toContain('agenda_confirmation.confirmed_by');
      expect(reader.find(`${row} button`).exists()).toBe(false);

      await createWrapper({ confirmation }).get(`${row} button`).trigger('click');
      expect(router.delete).toHaveBeenCalledWith(
        expect.stringContaining('/mocked/agendaItems.confirmation.destroy'),
        expect.anything(),
      );
    });
  });

  describe('changing the template', () => {
    const templates = [staffEvaluationTemplate, publicTemplate];
    const templated = {
      ...baseAgendaItem,
      is_private: true,
      template: 'staff_evaluation',
      template_data: { full_name: 'Jonas Jonaitis' },
      template_schema: staffEvaluationTemplate,
    };
    const sheet = (wrapper: ReturnType<typeof createWrapper>) =>
      wrapper.findComponent({ name: 'AgendaItemSheetForm' });
    const dialog = (wrapper: ReturnType<typeof createWrapper>) =>
      wrapper.findComponent({ name: 'AgendaItemTemplateDialog' });
    const confirm = (wrapper: ReturnType<typeof createWrapper>) =>
      wrapper
        .findAllComponents({ name: 'ConfirmDialog' })
        .find((candidate) => candidate.props('title') === 'agenda_templates.ui.change_title')!;

    it('shows the sections of the item’s own template, not the first one’s', () => {
      const wrapper = createWrapper({
        agendaItem: {
          ...baseAgendaItem,
          template: 'budget',
          template_data: { year: '2027', source: 'budget' },
          template_schema: publicTemplate,
        },
        meetingAgendaTemplateSchemas: templates,
      });

      expect(wrapper.get('[data-testid="agenda-item-part-funding"]').text()).toContain(
        'Biudžeto lėšos',
      );
      expect(wrapper.find('[data-testid="agenda-item-description"]').exists()).toBe(false);
      expect(wrapper.get('[data-testid="agenda-item-part-student_position"]').text()).toContain(
        'meetings.item.student_position_add',
      );
    });

    it('opens the sheet with the chosen template on an ordinary item', async () => {
      const wrapper = createWrapper({ meetingAgendaTemplateSchemas: templates });
      expect(dialog(wrapper).props('selected')).toBeNull();

      dialog(wrapper).vm.$emit('change', 'budget');
      await wrapper.vm.$nextTick();
      expect(sheet(wrapper).props('open')).toBe(true);
      expect(sheet(wrapper).props('templateSchema').key).toBe('budget');
    });

    it('asks before leaving a template, and opens the next one only after that', async () => {
      const wrapper = createWrapper({
        agendaItem: templated,
        meetingAgendaTemplateSchemas: templates,
      });

      dialog(wrapper).vm.$emit('change', 'budget');
      await wrapper.vm.$nextTick();
      expect(sheet(wrapper).props('open')).toBe(false);
      expect(confirm(wrapper).props('open')).toBe(true);

      confirm(wrapper).vm.$emit('confirm');
      await wrapper.vm.$nextTick();
      expect(sheet(wrapper).props('templateSchema').key).toBe('budget');
    });

    it('puts the saved template back when the sheet closes without a conversion', async () => {
      const wrapper = createWrapper({
        agendaItem: templated,
        meetingAgendaTemplateSchemas: templates,
      });
      dialog(wrapper).vm.$emit('change', 'budget');
      await wrapper.vm.$nextTick();
      confirm(wrapper).vm.$emit('confirm');
      await wrapper.vm.$nextTick();
      sheet(wrapper).props('form').template = 'budget';

      sheet(wrapper).vm.$emit('update:open', false);
      await wrapper.vm.$nextTick();
      expect(sheet(wrapper).props('form').template).toBe('staff_evaluation');
      expect(sheet(wrapper).props('form').template_data).toEqual({ full_name: 'Jonas Jonaitis' });
    });

    it('keeps text the template hides readable for editors only', () => {
      const agendaItem = { ...templated, description: { lt: 'Senas aprašymas', en: '' } };
      const former = '[data-testid="agenda-item-former-description"]';

      expect(
        createWrapper({ agendaItem, meetingAgendaTemplateSchemas: templates }).get(former).text(),
      ).toContain('Senas aprašymas');
      expect(
        createWrapper({ agendaItem, abilities: { update: false, delete: false } })
          .find(former)
          .exists(),
      ).toBe(false);
      expect(createWrapper().find(former).exists()).toBe(false);
    });

    it('opens the first vote of an item whose template made it a voting one, without marking it unsaved', () => {
      const form = sheet(
        createWrapper({
          agendaItem: { ...templated, votes: [] },
          meetingAgendaTemplateSchemas: templates,
        }),
      ).props('form');

      expect(form.votes).toHaveLength(1);
      expect(form.isDirty).toBeFalsy();
    });

    it('still offers the item its own template after the type dropped it', () => {
      const wrapper = createWrapper({ agendaItem: templated, meetingAgendaTemplateSchemas: [] });
      expect(
        dialog(wrapper)
          .props('schemas')
          .map((schema: { key: string }) => schema.key),
      ).toEqual(['staff_evaluation']);
    });
  });

  it('names every empty part at the end of the item, each opening its editor', async () => {
    const wrapper = createWrapper({
      goalsExperiment: true,
      goalLinks: { goals: [], options: [{ id: 'goal-1', title: 'Tikslas', tenant: 'VU SA' }] },
    });
    await wrapper.vm.$nextTick();

    const actions = wrapper.findAll('[data-testid^="record-fill-action-"]');
    const action = (label: string) => actions.find((button) => button.text() === label)!;

    expect(wrapper.find('[data-testid="record-add-menu"]').exists()).toBe(false);
    expect(
      wrapper.find('[data-slot="record-actions"] [data-testid^="record-fill-action-"]').exists(),
    ).toBe(false);
    expect(actions.map((button) => button.text())).toEqual([
      'Susieti problemą',
      'goals.agenda_item.link',
      'entity_actions.add:comment',
    ]);
    expect(wrapper.find('[data-fact="time"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(false);

    await action('entity_actions.add:comment').trigger('click');
    await wrapper.vm.$nextTick();
    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(true);
    expect(
      wrapper.findAll('[data-testid^="record-fill-action-"]').map((button) => button.text()),
    ).not.toContain('entity_actions.add:comment');

    wrapper.findComponent({ name: 'RecordActivity' }).vm.$emit('cancelEmpty');
    await wrapper.vm.$nextTick();
    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="record-fill-action-comment"]').exists()).toBe(true);

    await action('Susieti problemą').trigger('click');
    expect(wrapper.findComponent({ name: 'ProblemLinkSheet' }).props('open')).toBe(true);

    await action('goals.agenda_item.link').trigger('click');
    expect(
      wrapper
        .findComponent({ name: 'AgendaItemGoalsPanel' })
        .findComponent({ name: 'SheetForm' })
        .props('open'),
    ).toBe(true);
  });

  it('follows the order a representative asks in', () => {
    const wrapper = createWrapper({
      agendaItem: {
        ...baseAgendaItem,
        votes: [vote({ decision: 'positive', student_vote: 'negative' })],
      },
      problems: [{ id: 'p1', title: 'Problema', status: 'open' }],
    });
    const order = [
      'vote-decision-answer',
      'position-edit-description',
      'position-edit-student_position',
      'agenda-item-problems',
      'record-fill-action-comment',
    ].map((id) => wrapper.get(`[data-testid="${id}"]`).element);

    order.slice(1).forEach((element, index) => {
      expect(
        order[index]!.compareDocumentPosition(element) & Node.DOCUMENT_POSITION_FOLLOWING,
      ).toBeTruthy();
    });
    expect(wrapper.findAll('[role="tab"]')).toHaveLength(0);
  });

  it('asks only for the type until one is chosen, and keeps a text already written', () => {
    const untyped = createWrapper({ agendaItem: { ...baseAgendaItem, type: null, votes: [] } });

    expect(untyped.find('[data-testid="agenda-item-type-voting"]').exists()).toBe(true);
    expect(untyped.find('[data-testid="agenda-item-part-discussion"]').exists()).toBe(true);
    expect(untyped.find('[data-testid="agenda-item-part-student_position"]').exists()).toBe(false);
  });

  it("keeps an ordinary item's two texts in one section, each saved to its own field", async () => {
    const wrapper = createWrapper({
      agendaItem: {
        ...baseAgendaItem,
        description: { lt: '', en: '' },
        student_position: { lt: '', en: '' },
      },
    });
    const part = wrapper.get('[data-testid="agenda-item-part-discussion"]');
    expect(part.findAll('[data-field]').map((field) => field.attributes('data-field'))).toEqual([
      'description',
      'student_position',
    ]);
    expect(wrapper.find('[data-testid="position-progress"]').exists()).toBe(false);

    await part.get('[data-testid="position-edit-student_position"]').trigger('click');
    const input = part.get('textarea');
    const hint = part.get(`#${input.attributes('aria-describedby')}`);
    expect(
      input.element.compareDocumentPosition(hint.element) & Node.DOCUMENT_POSITION_FOLLOWING,
    ).toBeTruthy();
    await input.setValue('Pritariame');

    const { form } = wrapper.getComponent({ name: 'AgendaItemSheetForm' }).props() as unknown as {
      form: { description: { lt: string }; student_position: { lt: string } };
    };
    expect([form.description.lt, form.student_position.lt]).toEqual(['', 'Pritariame']);
  });

  describe('student position', () => {
    const templated = {
      ...baseAgendaItem,
      is_private: true,
      template: 'staff_evaluation',
      template_schema: staffEvaluationTemplate,
      template_data: { full_name: 'Jonas Jonaitis', student_opinion: 'Pritariame' },
    };
    const part = '[data-testid="agenda-item-part-student_position"]';

    it('lists every field to an editor and only the written ones to a reader', () => {
      const editor = createWrapper({ agendaItem: templated }).get(part);
      expect(editor.findAll('[data-field]')).toHaveLength(4);
      expect(editor.findAll('[data-slot="position-shared"]')).toHaveLength(2);
      expect(editor.get('[data-testid="position-progress"]').text()).toBe('1 / 4');

      const reader = createWrapper({
        agendaItem: templated,
        abilities: { update: false, delete: false },
      }).get(part);
      expect(reader.findAll('[data-field]').map((field) => field.attributes('data-field'))).toEqual(
        ['student_opinion'],
      );
      expect(reader.find('button').exists()).toBe(false);
    });

    it('writes a field in place without touching the others', async () => {
      const wrapper = createWrapper({ agendaItem: templated });
      await wrapper.get(`${part} [data-testid="position-edit-student_grounds"]`).trigger('click');
      await wrapper.get(`${part} textarea`).setValue('Apklausa');

      const { form } = wrapper.getComponent({ name: 'AgendaItemSheetForm' }).props() as {
        form: { template_data: Record<string, string> };
      };
      expect(form.template_data).toEqual({
        full_name: 'Jonas Jonaitis',
        student_opinion: 'Pritariame',
        student_grounds: 'Apklausa',
      });
    });

    it('asks before a change takes the confirmation back', async () => {
      const confirmation = {
        ready: true,
        confirmed_at: '2026-12-01T10:00:00Z',
        confirmed_by: 'Luna Meilūnaitė',
        passes_to: [],
        if_adopted: [],
        completes_agenda: null,
      };
      const wrapper = createWrapper({ agendaItem: templated, confirmation });
      await wrapper.get(`${part} [data-testid="position-edit-student_grounds"]`).trigger('click');
      expect(wrapper.find(`${part} textarea`).exists()).toBe(false);

      wrapper
        .findAllComponents({ name: 'ConfirmDialog' })
        .find((dialog) => dialog.props('title') === 'agenda_confirmation.reopen_title')!
        .vm.$emit('confirm');
      await wrapper.vm.$nextTick();
      expect(wrapper.find(`${part} textarea`).exists()).toBe(true);
    });
  });

  it.each([
    ['?focus=problems', 'agenda-item-problems'],
    ['?tab=context', 'agenda-item-problems'],
    ['#agenda-item-problems', 'agenda-item-problems'],
    ['?focus=votes', 'agenda-item-votes'],
    ['?focus=handoff', 'agenda-item-journey'],
  ])('scrolls an old link %s to the part it names', async (target, id) => {
    window.history.replaceState({}, '', `/mano/agendaItems/item-2${target}`);
    const scrolled: string[] = [];
    const original = Element.prototype.scrollIntoView;
    Element.prototype.scrollIntoView = function scrollIntoView() {
      scrolled.push(this.id);
    };
    const wrapper = mount(ShowAgendaItem, {
      attachTo: document.body,
      props: {
        agendaItem: baseAgendaItem,
        siblingAgendaItems: [],
        abilities: { update: true, delete: true },
        problems: [{ id: 'p1', title: 'Problema', status: 'open' }],
        handoff: {
          from: {
            institution: 'MIF PAK',
            members: [],
            meeting_date: '2026-10-01',
            decision: 'positive',
            student_vote: 'positive',
            student_position: [],
            url: null,
            thread: null,
          },
          to: [],
        },
      } as never,
      global: { stubs },
    });
    await flushPromises();
    wrapper.unmount();
    Element.prototype.scrollIntoView = original;

    expect(scrolled).toEqual([id]);
  });

  it('shows comments immediately when the item already has comments', () => {
    const wrapper = createWrapper({ commentsCount: 2 });

    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(true);
    expect(
      wrapper.findAll('[data-testid^="record-fill-action-"]').map((button) => button.text()),
    ).not.toContain('entity_actions.add:comment');
  });

  it('hides empty parts and the next-actions strip from read-only viewers', async () => {
    const wrapper = createWrapper({
      agendaItem: { ...baseAgendaItem, description: { lt: '', en: '' } },
      readOnly: true,
      abilities: { update: false, delete: false },
    });
    await wrapper.vm.$nextTick();

    expect(wrapper.text()).not.toContain('meetings.item.description');
    expect(wrapper.find('[data-slot="record-next-action-list"]').exists()).toBe(false);
  });

  it('opens visibility editing focused on privacy from the visibility icon button', async () => {
    const wrapper = createWrapper();
    const action = wrapper.get('[data-testid="agenda-item-edit-visibility"]');
    await action.trigger('click');
    const sheet = wrapper.findComponent({ name: 'AgendaItemSheetForm' });
    expect(sheet.props('open')).toBe(true);
    expect(sheet.props('focusField')).toBe('privacy');
  });

  it('explains what is public from the visibility fact', async () => {
    const wrapper = createWrapper({
      publicVisibility: { mode: 'public_page', url: 'https://www.vusa.test/lt/meeting' },
    });
    const dialog = wrapper.findComponent({ name: 'AgendaItemPublicVisibilityDialog' });
    expect(dialog.props()).toMatchObject({ open: false, mode: 'public_page', isPrivate: false });

    await wrapper.get('[data-testid="agenda-item-visibility-explain"]').trigger('click');

    expect(dialog.props('open')).toBe(true);
  });

  it('renders only the placeholder and parent meeting for a redacted item', () => {
    const wrapper = createWrapper({
      agendaItem: {
        id: 'item-2',
        order: 2,
        title: 'Darbo klausimas',
        is_private: true,
        is_redacted: true,
      },
      meetingContext: { id: 'meet-1', title: 'Posėdis', start_time: '2026-09-24T10:00:00Z' },
      readOnly: true,
      isRedacted: true,
      abilities: { update: false, delete: false },
    });
    expect(wrapper.find('[data-testid="agenda-item-private-placeholder"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Darbo klausimas');
    expect(wrapper.findComponent({ name: 'AgendaItemBody' }).exists()).toBe(false);
    expect(wrapper.find('[data-testid="notes"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="sheet"]').exists()).toBe(false);
  });

  beforeEach(() => {
    vi.clearAllMocks();
    window.history.replaceState({}, '', '/');
  });

  it('records an outcome with one tap, without an edit mode', async () => {
    const wrapper = createWrapper();

    expect(wrapper.text()).not.toContain('REDAGUOJI');
    await wrapper.find('[data-testid="vote-decision-positive"]').trigger('click');

    // The mocked useForm is not reactive, so assert on what autosave will send.
    const form = wrapper.findComponent({ name: 'AgendaItemBody' }).props('form') as {
      votes: Array<{ decision: string | null }>;
    };
    expect(form.votes[0]!.decision).toBe('positive');
  });

  it('reads the same layout as badges for someone who cannot edit', () => {
    const wrapper = createWrapper({ abilities: { update: false, delete: false } });

    expect(wrapper.find('[data-testid="vote-decision-positive"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('Nefiksuota');
    expect(wrapper.text()).toContain('meetings.item.view_only');
    expect(wrapper.find('[data-testid="sheet"]').exists()).toBe(false);
  });

  it('asks for the type on the page while it is unset, and offers a small eyebrow button after that', async () => {
    const unset = createWrapper({ agendaItem: { ...baseAgendaItem, type: null, votes: [] } });
    expect(unset.find('[data-testid="agenda-item-change-type"]').exists()).toBe(false);
    await unset.get('[data-testid="agenda-item-type-informational"]').trigger('click');
    expect(
      (unset.getComponent({ name: 'AgendaItemBody' }).props('form') as { type: string }).type,
    ).toBe('informational');

    const selected = createWrapper({
      agendaItem: { ...baseAgendaItem, type: 'voting', votes: [] },
    });
    expect(selected.find('[data-testid="agenda-item-type-voting"]').exists()).toBe(false);
    await selected.get('[data-testid="agenda-item-change-type"]').trigger('click');
    expect(selected.findComponent({ name: 'AgendaItemTypeDialog' }).props('open')).toBe(true);

    const reader = createWrapper({
      agendaItem: { ...baseAgendaItem, type: 'voting', votes: [] },
      abilities: { update: false, delete: false },
    });
    expect(reader.find('[data-testid="agenda-item-type-voting"]').exists()).toBe(false);
    expect(reader.find('[data-testid="agenda-item-change-type"]').exists()).toBe(false);
  });

  it('opens the type window when the meeting checklist links here for a missing type', () => {
    window.history.replaceState({}, '', '?focus=type');
    const wrapper = createWrapper({ agendaItem: { ...baseAgendaItem, type: null, votes: [] } });
    window.history.replaceState({}, '', '/');

    expect(wrapper.findComponent({ name: 'AgendaItemTypeDialog' }).props('open')).toBe(true);
  });

  it('opens the text sheet from the primary action', async () => {
    const wrapper = createWrapper();

    await wrapper.get('[data-testid="agenda-item-edit"]').trigger('click');

    expect(wrapper.find('[data-testid="sheet"]').attributes('data-open')).toBe('true');
  });

  it('keeps a single edit entry point, in the header', () => {
    const wrapper = createWrapper();

    expect(
      wrapper.findAll('button').filter((button) => button.text() === 'common.edit'),
    ).toHaveLength(1);
  });

  it('opens the votes sheet from the vote list', async () => {
    const wrapper = createWrapper();

    wrapper.getComponent({ name: 'AgendaItemBody' }).vm.$emit('manageVotes');
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-testid="votes-sheet"]').attributes('data-open')).toBe('true');
  });

  it('renders institution and meeting as non-branded links below the title, and "raised by" as a one-line card only when raised by students', () => {
    const plain = createWrapper();
    expect(plain.get('[data-slot="agenda-item-institutions"]').text()).toContain('VU Senatas');
    expect(plain.get('[data-slot="agenda-item-institutions"] a').classes()).not.toContain(
      'text-brand',
    );
    expect(plain.get('[data-slot="agenda-item-meeting"] a').attributes('href')).toContain(
      'meetings.show',
    );
    expect(plain.get('[data-slot="agenda-item-meeting"] a').classes()).not.toContain('text-brand');
    expect(plain.find('[data-fact="raised-by"]').exists()).toBe(false);

    const raised = createWrapper({ agendaItem: { ...baseAgendaItem, brought_by_students: true } });
    expect(raised.get('[data-fact="raised-by"]').text()).toContain(
      'meetings.item.raised_by_students_fact',
    );
  });

  it('renders meeting representatives in a compact card before borderless visibility', () => {
    const wrapper = createWrapper({
      representatives: [
        {
          id: 'u1',
          name: 'Jonas Jonaitis',
          email: null,
          phone: null,
          facebook_url: null,
          pronouns: null,
          show_pronouns: false,
          profile_photo_path: null,
          profile_photo_focal_point: null,
        },
      ],
    });

    const keys = wrapper.findAll('[data-fact]').map((node) => node.attributes('data-fact'));
    expect(keys.indexOf('people')).toBeLessThan(keys.indexOf('visibility'));
    expect(wrapper.get('[data-fact="people"]').text()).toContain('Atstovauja');
    expect(wrapper.get('[data-fact="people"]').text()).toContain('Jonas Jonaitis');
    expect(wrapper.get('[data-fact="visibility"]').classes()).not.toContain('border');
  });

  it('uses brand colour on the voting eyebrow and status colour on non-voting eyebrows, keeping the outcome card only for voting items', () => {
    const voting = createWrapper({
      agendaItem: {
        ...baseAgendaItem,
        votes: [vote({ decision: 'positive', student_vote: 'positive' })],
      },
    });
    expect(voting.get('[data-slot="record-eyebrow"]').text()).toContain('Klausimas su balsavimu');
    expect(voting.get('[data-slot="record-eyebrow"]').classes()).toContain('text-brand');
    expect(voting.get('[data-fact="status"] dd').text()).toBe('meetings.matches_student_vote');

    const discussion = createWrapper({
      agendaItem: { ...baseAgendaItem, type: 'informational', votes: [] },
    });
    expect(discussion.get('[data-slot="record-eyebrow"]').text()).toContain('Aptarimas');
    expect(discussion.get('[data-slot="record-eyebrow"]').classes()).toContain('text-status-info');
    expect(discussion.find('[data-fact="status"]').exists()).toBe(false);
  });

  it('shows public visibility with a public link even for editors, and only once outside the description', () => {
    const wrapper = createWrapper({
      publicVisibility: { mode: 'public_page', url: 'https://www.vusa.test/lt/meeting' },
    });
    const visibility = wrapper.get('[data-fact="visibility"]');
    const link = visibility.find('a');

    expect(visibility.find('dt').text()).toBe('Matomumas');
    expect(link.text()).toBe('meetings.record.visible_public');
    expect(link.attributes('href')).toBe('https://www.vusa.test/lt/meeting');
    expect(link.attributes('target')).toBe('_blank');
    expect(link.attributes('rel')).toBe('noopener noreferrer');
    expect(link.find('svg').exists()).toBe(true);
    expect(wrapper.find('[data-testid="agenda-item-part-discussion"] h2').text()).toBe(
      'meetings.item.discussion',
    );
  });

  it('names an internal meeting without a public link', () => {
    const visibility = createWrapper().get('[data-fact="visibility"]');

    expect(visibility.find('dd').text()).toContain('meetings.record.internal_only');
    expect(visibility.find('a').exists()).toBe(false);
  });

  it('links the calendar event page when the meeting is shown only through it', () => {
    const visibility = createWrapper({
      publicVisibility: {
        mode: 'calendar_event',
        url: 'https://www.vusa.test/lt/kalendorius/2026/posedis',
      },
      abilities: { update: false, delete: false },
    }).get('[data-fact="visibility"]');

    expect(visibility.find('a').text()).toBe('meetings.record.visible_event');
    expect(visibility.find('a').attributes('href')).toBe(
      'https://www.vusa.test/lt/kalendorius/2026/posedis',
    );
  });

  it('labels a decision-only vote as decided for an internal body, not "Nėra balsavimo rezultato"', () => {
    const wrapper = createWrapper({
      agendaItem: { ...baseAgendaItem, votes: [vote({ decision: 'positive' })] },
      requiresStudentPerspective: false,
    });

    expect(wrapper.get('[data-fact="status"] dd').text()).toBe('Priimtas');
  });

  it('still shows "Nėra balsavimo rezultato" for an external body decision without a student vote', () => {
    const wrapper = createWrapper({
      agendaItem: { ...baseAgendaItem, votes: [vote({ decision: 'positive' })] },
    });

    expect(wrapper.get('[data-fact="status"] dd').text()).toBe('Nėra balsavimo rezultato');
  });

  describe('start time suggestion', () => {
    const suggestion = (wrapper: ReturnType<typeof mount>) =>
      wrapper.findComponent({ name: 'AgendaItemSheetForm' }).props('defaultStartTime');

    it("suggests the nearest preceding item's end time in the sheet, not on the plate", () => {
      const wrapper = createWrapper({
        siblingAgendaItems: [
          sibling('item-1', 1, null, { end_time: '18:30:00' }),
          sibling('item-2', 2),
          sibling('item-3', 3, null, { end_time: '20:00:00' }),
        ],
      });

      expect(suggestion(wrapper)).toBe('18:30');
      expect(wrapper.find('[data-slot="agenda-item-plate-time"]').exists()).toBe(false);
    });

    it('shows the saved time range on the identity plate clock', () => {
      const wrapper = createWrapper({
        agendaItem: { ...baseAgendaItem, start_time: '19:00:00', end_time: '19:30:00' },
      });

      expect(wrapper.get('[data-slot="agenda-item-plate-time"]').text()).toContain('19:00–19:30');
      expect(wrapper.find('[data-span="minutes"]').exists()).toBe(true);
    });
  });

  describe('navigation', () => {
    it('steps through every item from the identity plate by default', () => {
      const wrapper = createWrapper();

      expect(wrapper.get('[data-testid="agenda-item-position"]').text()).toBe('2/ 3');
      expect(wrapper.get('[data-step="next"]').attributes('href')).toBe(
        '/mocked/agendaItems.show?agendaItem=item-3',
      );
    });

    it('steps through every item, incomplete or not, even from an old walk-through link', () => {
      window.history.replaceState({}, '', '/?walk=missing');
      const wrapper = createWrapper({
        siblingAgendaItems: [
          sibling('item-1', 1, missing('item-1', 1)),
          sibling('item-2', 2, missing('item-2', 2)),
          sibling('item-3', 3),
        ],
      });

      expect(wrapper.get('[data-testid="agenda-item-position"]').text()).toBe('2/ 3');
      expect(wrapper.get('[data-step="next"]').attributes('href')).toBe(
        '/mocked/agendaItems.show?agendaItem=item-3',
      );
    });
  });

  it('leads the facts with the status, once', () => {
    const wrapper = createWrapper();

    expect(wrapper.findAll('[data-fact]')[0]!.attributes('data-fact')).toBe('status');
    expect(wrapper.findAll('[data-fact="status"]')).toHaveLength(1);
    expect(wrapper.get('[data-fact="status"]').attributes('data-status-role')).toBeTruthy();
  });

  it('builds the title from the Lithuanian text, not the translation map', () => {
    const wrapper = createWrapper({
      agendaItem: { ...baseAgendaItem, title: { lt: 'Stipendijos', en: 'Scholarships' } },
    });

    expect(wrapper.find('h1').text()).toBe('Stipendijos');
  });

  it('accepts a plain-string title as the Lithuanian translation', () => {
    const wrapper = createWrapper({ agendaItem: { ...baseAgendaItem, title: 'Senas klausimas' } });

    expect(wrapper.find('h1').text()).toBe('Senas klausimas');
  });
});

it.each([true, false])(
  'opens the agenda edit sheet from action=edit only for editors (%s)',
  async (allowed) => {
    window.history.replaceState({}, '', '/mano/agendaItems/item-2?action=edit');
    const wrapper = createWrapper({ abilities: { update: allowed, delete: false } });
    await wrapper.vm.$nextTick();
    const sheet = wrapper.findComponent({ name: 'AgendaItemSheetForm' });
    if (allowed) {
      expect(sheet.exists()).toBe(true);
      expect(sheet.props('open')).toBe(true);
      expect(new URLSearchParams(window.location.search).has('action')).toBe(false);
    } else {
      expect(sheet.exists()).toBe(false);
    }
    wrapper.unmount();
    window.history.replaceState({}, '', '/');
  },
);
