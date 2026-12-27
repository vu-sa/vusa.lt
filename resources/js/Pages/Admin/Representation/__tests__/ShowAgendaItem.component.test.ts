import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { router } from '@inertiajs/vue3';
import * as i18n from 'laravel-vue-i18n';

import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import ShowAgendaItem from '@/Pages/Admin/Representation/ShowAgendaItem.vue';
import { publicTemplate, staffEvaluationTemplate } from '@/mocks/agendaTemplates';
import { commonStubs } from '@/tests/stubs';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => {
  stubGlobal('route', (name?: string, params?: Record<string, string>) => (name === undefined
    ? { current: () => false }
    : `/mocked/${name}${params ? `?${new URLSearchParams(params).toString()}` : ''}`));
});

const stubs = {
  ...commonStubs,
  AgendaItemNotesSidebar: { template: '<div data-testid="notes" />' },
  AgendaItemSheetForm: { name: 'AgendaItemSheetForm', props: ['open', 'form', 'canDelete', 'defaultStartTime', 'focusField', 'templateSchema'], template: '<div data-testid="sheet" :data-open="open" />' },
  AgendaItemTemplateDialog: { name: 'AgendaItemTemplateDialog', props: ['open', 'schemas', 'selected'], emits: ['change'], template: '<div />' },
  AgendaItemTypeDialog: { name: 'AgendaItemTypeDialog', props: ['open', 'form'], template: '<div data-testid="type-dialog" :data-open="open" />' },
  AgendaItemVotesSheetForm: { name: 'AgendaItemVotesSheetForm', props: ['open', 'form'], template: '<div data-testid="votes-sheet" :data-open="open" />' },
  RecordActivity: { name: 'RecordActivity', emits: ['cancelEmpty'], template: '<div data-testid="activity" />' },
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
  meeting: { id: 'meet-1', title: 'Posėdis', start_time: '2026-09-24T10:00:00Z', institutions: [{ id: 'i1', name: 'VU Senatas' }] },
};

const sibling = (id: string, order: number, missing: unknown = null, extra: Record<string, unknown> = {}) => ({
  id,
  title: `Klausimas ${order}`,
  order,
  brought_by_students: false,
  start_time: null,
  end_time: null,
  missing,
  ...extra,
});

const missing = (id: string, position: number) => ({ type: 'agenda_item_vote_missing', agenda_item_id: id, title: 'x', position, missing_fields: ['decision'] });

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
    const ready = { ready: true, confirmed_at: null, confirmed_by: null, passes_to: [{ institution: 'Centrinė komisija', recipients: [{ id: 'u1', name: 'Luna Meilūnaitė', profile_photo_path: null }], already_notified: false }], if_adopted: ['Centrinė komisija'], completes_agenda: null };
    const row = '[data-slot="agenda-item-confirmation"]';

    it('offers to confirm once the item is filled in', async () => {
      expect(createWrapper().find(row).exists()).toBe(false);
      const unfilled = createWrapper({ confirmation: { ...ready, ready: false } }).get(row);
      expect(unfilled.text()).toContain('agenda_confirmation.fill_first');
      expect(unfilled.find('[data-testid="agenda-item-confirm"]').exists()).toBe(false);

      const button = createWrapper({ confirmation: ready }).get('[data-testid="agenda-item-confirm"]');
      expect(button.text()).toBe('agenda_confirmation.confirm_and_pass');
      await button.trigger('click');

      expect(router.post).toHaveBeenCalledWith(expect.stringContaining('/mocked/agendaItems.confirmation.store'), {}, expect.objectContaining({ except: ['goalLinks'] }));
    });

    it.each([
      ['confirming', ready],
      ['undoing', { ...ready, confirmed_at: '2026-12-01T10:00:00Z', confirmed_by: 'Luna Meilūnaitė' }],
    ])('saves a pending answer before %s', async (_, confirmation) => {
      vi.mocked(router.post).mockClear();
      vi.mocked(router.delete).mockClear();
      const wrapper = createWrapper({ confirmation });
      const { form } = wrapper.getComponent({ name: 'AgendaItemSheetForm' }).props() as { form: { isDirty: boolean; patch: unknown } };
      form.isDirty = true;

      await wrapper.findAll(`${row} button`).at(-1)!.trigger('click');

      expect(form.patch).toHaveBeenCalled();
      expect(router.post).not.toHaveBeenCalled();
      expect(router.delete).not.toHaveBeenCalled();
    });

    it('lists what to look over, and what is still empty', () => {
      const agendaItem = {
        ...baseAgendaItem,
        type: 'voting',
        template: 'staff_evaluation',
        template_schema: staffEvaluationTemplate,
        template_data: { full_name: 'Jonas Jonaitis', position: 'professor', procedure: 'attestation' },
        votes: [{ id: 'v1', is_main: true, is_consensus: false, decision: 'positive', student_vote: null, student_benefit: null, title: {}, note: {}, order: 0 }],
      };
      const checks = createWrapper({ agendaItem, confirmation: { ...ready, ready: false } }).findAll(`${row} [data-check]`);

      expect(checks.map(check => [check.attributes('data-check'), check.attributes('data-done')])).toEqual([['details', 'true'], ['votes', 'false'], ['student_position', 'false']]);
      expect(checks[1]!.text()).toContain('agenda_confirmation.check_missing');
      expect(checks[2]!.text()).toContain('agenda_confirmation.check_empty');
    });

    it('shows a top RecordAlert with the one brand confirm action and demotes header edit to outline when ready to confirm', async () => {
      vi.mocked(router.post).mockClear();
      const transSpy = vi.spyOn(i18n, 'trans');
      try {
        const wrapper = createWrapper({ confirmation: ready });
        const alert = wrapper.get('[data-testid="agenda-item-confirm-alert"]');
        const topConfirm = wrapper.get('[data-testid="agenda-item-confirm-top"]');

        expect(alert.text()).toContain('agenda_confirmation.item_alert_pass_title');
        expect(alert.text()).toContain('agenda_confirmation.item_alert_pass_body');
        expect(transSpy).toHaveBeenCalledWith('agenda_confirmation.item_alert_pass_body', { institutions: 'Centrinė komisija' });
        expect(topConfirm.classes()).toContain('bg-brand-fill');
        expect(topConfirm.classes()).toContain('max-sm:w-full');
        expect(wrapper.get('[data-testid="agenda-item-edit"]').classes()).not.toContain('bg-brand-fill');
        expect(wrapper.get('[data-testid="agenda-item-confirm"]').classes()).not.toContain('bg-brand-fill');

        await topConfirm.trigger('click');
        expect(router.post).toHaveBeenCalledWith(expect.stringContaining('/mocked/agendaItems.confirmation.store'), {}, expect.objectContaining({ except: ['goalLinks'] }));

        const withoutPass = createWrapper({ confirmation: { ...ready, passes_to: [] } }).get('[data-testid="agenda-item-confirm-alert"]');
        expect(withoutPass.text()).toContain('agenda_confirmation.item_alert_title');
        expect(withoutPass.text()).not.toContain('agenda_confirmation.item_alert_pass_body');
      }
      finally {
        transSpy.mockRestore();
      }
    });

    it('says who will be told, and warns when nobody will', () => {
      const recipients = (confirmation: unknown) => createWrapper({ confirmation }).get('[data-testid="agenda-item-recipients"]').text();

      expect(recipients(ready)).toContain('Luna Meilūnaitė');
      expect(recipients({ ...ready, passes_to: [{ ...ready.passes_to[0], recipients: [] }] })).toContain('agenda_confirmation.notified_none');
      expect(createWrapper({ confirmation: { ...ready, passes_to: [{ ...ready.passes_to[0], recipients: [] }] } }).get('[data-testid="agenda-item-confirm-alert"]').text()).toContain('agenda_confirmation.notified_none');
      expect(recipients({ ...ready, passes_to: [{ ...ready.passes_to[0], already_notified: true }] })).toContain('agenda_confirmation.notified_already');
      expect(recipients({ ...ready, passes_to: [], completes_agenda: { recipients: [], followers: 3 } })).toContain('agenda_confirmation.agenda_completed');
    });

    it('names the next body before the vote, until the item is refused', () => {
      const line = (decision: string | null) => createWrapper({
        agendaItem: { ...baseAgendaItem, votes: [vote({ decision })] },
        confirmation: { ...ready, ready: false, passes_to: [] },
      }).find('[data-testid="agenda-item-if-adopted"]').exists();

      expect([line(null), line('positive'), line('negative')]).toEqual([true, true, false]);
    });

    it('says who confirmed it and lets only an editor undo that', async () => {
      const confirmation = { ready: true, confirmed_at: '2026-12-01T10:00:00Z', confirmed_by: 'Luna Meilūnaitė', passes_to: [], if_adopted: [], completes_agenda: null };
      const reader = createWrapper({ confirmation, abilities: { update: false, delete: false } });
      expect(reader.get(row).text()).toContain('Luna Meilūnaitė');
      expect(reader.find(`${row} button`).exists()).toBe(false);

      await createWrapper({ confirmation }).get(`${row} button`).trigger('click');
      expect(router.delete).toHaveBeenCalledWith(expect.stringContaining('/mocked/agendaItems.confirmation.destroy'), expect.anything());
    });
  });

  describe('changing the template', () => {
    const templates = [staffEvaluationTemplate, publicTemplate];
    const templated = { ...baseAgendaItem, is_private: true, template: 'staff_evaluation', template_data: { full_name: 'Jonas Jonaitis' }, template_schema: staffEvaluationTemplate };
    const sheet = (wrapper: ReturnType<typeof createWrapper>) => wrapper.findComponent({ name: 'AgendaItemSheetForm' });
    const dialog = (wrapper: ReturnType<typeof createWrapper>) => wrapper.findComponent({ name: 'AgendaItemTemplateDialog' });
    const confirm = (wrapper: ReturnType<typeof createWrapper>) => wrapper.findAllComponents({ name: 'ConfirmDialog' })
      .find(candidate => candidate.props('title') === 'agenda_templates.ui.change_title')!;

    it('shows what the template identifies the item by', () => {
      const facts = createWrapper({ agendaItem: { ...templated, template_data: { full_name: 'Jonas Jonaitis', procedure: 'attestation' } }, meetingAgendaTemplateSchemas: templates })
        .get('[data-testid="agenda-item-template-facts"]');

      expect(facts.findAll('dd').map(value => value.text())).toEqual(['Jonas Jonaitis', '—', 'Atestacija']);
    });

    it('shows the sections of the item’s own template, not the first one’s', () => {
      const wrapper = createWrapper({
        agendaItem: { ...baseAgendaItem, template: 'budget', template_data: { year: '2027', source: 'budget' }, template_schema: publicTemplate },
        meetingAgendaTemplateSchemas: templates,
      });

      expect(wrapper.get('[data-testid="agenda-item-template-group-funding"]').text()).toContain('Biudžeto lėšos');
      expect(wrapper.find('[data-testid="agenda-item-template-group-student_position"]').exists()).toBe(false);
      expect(wrapper.find('[data-testid="agenda-item-description"]').exists()).toBe(false);
      expect(wrapper.text()).toContain('meetings.item.student_position');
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
      const wrapper = createWrapper({ agendaItem: templated, meetingAgendaTemplateSchemas: templates });

      dialog(wrapper).vm.$emit('change', 'budget');
      await wrapper.vm.$nextTick();
      expect(sheet(wrapper).props('open')).toBe(false);
      expect(confirm(wrapper).props('open')).toBe(true);

      confirm(wrapper).vm.$emit('confirm');
      await wrapper.vm.$nextTick();
      expect(sheet(wrapper).props('templateSchema').key).toBe('budget');
    });

    it('puts the saved template back when the sheet closes without a conversion', async () => {
      const wrapper = createWrapper({ agendaItem: templated, meetingAgendaTemplateSchemas: templates });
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

      expect(createWrapper({ agendaItem, meetingAgendaTemplateSchemas: templates }).get(former).text()).toContain('Senas aprašymas');
      expect(createWrapper({ agendaItem, abilities: { update: false, delete: false } }).find(former).exists()).toBe(false);
      expect(createWrapper().find(former).exists()).toBe(false);
    });

    it('opens the first vote of an item whose template made it a voting one, without marking it unsaved', () => {
      const form = sheet(createWrapper({ agendaItem: { ...templated, votes: [] }, meetingAgendaTemplateSchemas: templates })).props('form');

      expect(form.votes).toHaveLength(1);
      expect(form.isDirty).toBeFalsy();
    });

    it('still offers the item its own template after the type dropped it', () => {
      const wrapper = createWrapper({ agendaItem: templated, meetingAgendaTemplateSchemas: [] });
      expect(dialog(wrapper).props('schemas').map((schema: { key: string }) => schema.key)).toEqual(['staff_evaluation']);
    });
  });

  it('names every empty part at the end of the item, each opening its editor', async () => {
    const wrapper = createWrapper({
      agendaItem: { ...baseAgendaItem, description: { lt: '', en: '' } },
      goalsExperiment: true,
      goalLinks: { goals: [], options: [{ id: 'goal-1', title: 'Tikslas', tenant: 'VU SA' }] },
    });
    await wrapper.vm.$nextTick();

    const actions = wrapper.findAll('[data-testid^="record-fill-action-"]');
    const action = (label: string) => actions.find(button => button.text() === label)!;
    const sheet = () => wrapper.findComponent({ name: 'AgendaItemSheetForm' });

    expect(wrapper.find('[data-testid="record-add-menu"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="record-actions"] [data-testid^="record-fill-action-"]').exists()).toBe(false);
    expect(actions.map(button => button.text())).toEqual([
      'Susieti problemą',
      'goals.agenda_item.link',
      'entity_actions.add:comment',
      'meetings.item.student_position_add',
      'meetings.item.description_add',
    ]);
    expect(wrapper.find('[data-fact="time"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="agenda-item-description"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(false);

    await action('entity_actions.add:comment').trigger('click');
    await wrapper.vm.$nextTick();
    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-testid^="record-fill-action-"]').map(button => button.text())).not.toContain('entity_actions.add:comment');

    wrapper.findComponent({ name: 'RecordActivity' }).vm.$emit('cancelEmpty');
    await wrapper.vm.$nextTick();
    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="record-fill-action-comment"]').exists()).toBe(true);

    await action('meetings.item.description_add').trigger('click');
    expect(sheet().props('open')).toBe(true);
    expect(sheet().props('focusField')).toBe('description');

    sheet().vm.$emit('update:open', false);
    await wrapper.vm.$nextTick();
    expect(sheet().props('focusField')).toBeNull();

    await action('meetings.item.student_position_add').trigger('click');
    expect(sheet().props('focusField')).toBe('student_position');

    await action('Susieti problemą').trigger('click');
    expect(wrapper.findComponent({ name: 'ProblemLinkSheet' }).props('open')).toBe(true);

    await action('goals.agenda_item.link').trigger('click');
    expect(wrapper.findComponent({ name: 'AgendaItemGoalsPanel' }).findComponent({ name: 'SheetForm' }).props('open')).toBe(true);
  });

  it('keeps the steps above the tabs and names the additions after the item content', () => {
    const wrapper = createWrapper({
      agendaItem: { ...baseAgendaItem, type: null, votes: [] },
      problems: [{ id: 'p1', title: 'Problema', status: 'open' }],
    });
    const follows = (first: Element, second: Element) => Boolean(first.compareDocumentPosition(second) & Node.DOCUMENT_POSITION_FOLLOWING);
    const typeStep = wrapper.get('[data-testid="record-next-action-change-type"]').element;
    const comment = wrapper.get('[data-testid="record-fill-action-comment"]').element;

    expect(wrapper.find('[data-slot="record-next-actions"]').exists()).toBe(true);
    expect(follows(typeStep, wrapper.get('[data-testid="agenda-item-description"]').element)).toBe(true);
    expect(follows(wrapper.get('[data-testid="agenda-item-description"]').element, comment)).toBe(true);
    expect(typeStep.closest('ul')).not.toBe(comment.closest('ul'));
  });

  describe('context tab and deep links', () => {
    it('hides the tab strip when there is no context and shows Kontekstas with its part count once context exists', () => {
      expect(createWrapper().findAll('[role="tab"]')).toHaveLength(0);

      const withContext = createWrapper({
        problems: [{ id: 'p1', title: 'Problema', status: 'open' }],
        handoff: {
          from: { institution: 'MIF PAK', meeting_date: '2026-10-01', decision: 'positive', student_vote: 'positive', url: null },
          to: [{ institution: 'Centrinė', status: 'waiting', meeting_date: null, decision: null, url: null }],
        },
        goalsExperiment: true,
        goalLinks: { goals: [{ id: 'g1', title: 'Tikslas', status: 'in_progress', tenant: 'VU SA', can_update: true }], options: [] },
      });
      const tabs = withContext.findAll('[role="tab"]');
      expect(tabs).toHaveLength(2);
      expect(tabs[0]!.text()).toContain('meetings.item.tab_item');
      expect(tabs[1]!.text()).toContain('meetings.item.tab_context');
      expect(tabs[1]!.text()).toContain('4');
    });

    it('opens Kontekstas after linking the first problem', async () => {
      const wrapper = createWrapper({ problems: [] });
      expect(wrapper.findAll('[role="tab"]')).toHaveLength(0);

      await wrapper.get('[data-testid="record-fill-action-problem"]').trigger('click');
      await wrapper.setProps({ problems: [{ id: 'p1', title: 'Nauja problema', status: 'open' }] });

      expect(wrapper.findComponent({ name: 'RecordPage' }).props('section')).toBe('context');
    });

    it.each([
      ['?focus=problems', 'context'],
      ['?focus=handoff', 'context'],
      ['#agenda-item-problems', 'context'],
      ['?focus=votes', 'item'],
      ['?focus=confirm', 'item'],
    ])('opens the right tab for deep link %s', async (target, expectedTab) => {
      window.history.replaceState({}, '', `/mano/agendaItems/item-2${target}`);
      const wrapper = createWrapper({
        problems: [{ id: 'p1', title: 'Problema', status: 'open' }],
        handoff: {
          from: { institution: 'MIF PAK', meeting_date: '2026-10-01', decision: 'positive', student_vote: 'positive', url: null },
          to: [],
        },
      });
      await wrapper.vm.$nextTick();

      expect(wrapper.findComponent({ name: 'RecordPage' }).props('section')).toBe(expectedTab);
      wrapper.unmount();
    });
  });

  it('shows comments immediately when the item already has comments', () => {
    const wrapper = createWrapper({ commentsCount: 2 });

    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-testid^="record-fill-action-"]').map(button => button.text())).not.toContain('entity_actions.add:comment');
  });

  it('hides empty parts and the next-actions strip from read-only viewers', async () => {
    const wrapper = createWrapper({
      agendaItem: { ...baseAgendaItem, description: { lt: '', en: '' } },
      readOnly: true,
      abilities: { update: false, delete: false },
    });
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-testid="agenda-item-description"]').exists()).toBe(false);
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
    const wrapper = createWrapper({ publicVisibility: { mode: 'public_page', url: 'https://www.vusa.test/lt/meeting' } });
    const dialog = wrapper.findComponent({ name: 'AgendaItemPublicVisibilityDialog' });
    expect(dialog.props()).toMatchObject({ open: false, mode: 'public_page', isPrivate: false });

    await wrapper.get('[data-testid="agenda-item-visibility-explain"]').trigger('click');

    expect(dialog.props('open')).toBe(true);
  });

  it('renders only the placeholder and parent meeting for a redacted item', () => {
    const wrapper = createWrapper({
      agendaItem: { id: 'item-2', order: 2, title: 'Darbo klausimas', is_private: true, is_redacted: true },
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
    const form = wrapper.findComponent({ name: 'AgendaItemBody' }).props('form') as { votes: Array<{ decision: string | null }> };
    expect(form.votes[0]!.decision).toBe('positive');
  });

  it('reads the same layout as badges for someone who cannot edit', () => {
    const wrapper = createWrapper({ abilities: { update: false, delete: false } });

    expect(wrapper.find('[data-testid="vote-decision-positive"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('Nefiksuota');
    expect(wrapper.text()).toContain('meetings.item.view_only');
    expect(wrapper.find('[data-testid="sheet"]').exists()).toBe(false);
  });

  it('shows "common.choose_type" in next actions only when unset, and a minimal eyebrow button once selected', async () => {
    const unset = createWrapper({ agendaItem: { ...baseAgendaItem, type: null, votes: [] } });
    expect(unset.find('[data-testid="agenda-item-change-type"]').exists()).toBe(false);
    const chooseBtn = unset.get('[data-testid="record-next-action-change-type"]');
    expect(chooseBtn.text()).toBe('common.choose_type');
    expect(chooseBtn.attributes('data-attention')).toBe('true');
    await chooseBtn.trigger('click');
    expect(unset.findComponent({ name: 'AgendaItemTypeDialog' }).props('open')).toBe(true);

    const selected = createWrapper({ agendaItem: { ...baseAgendaItem, type: 'voting', votes: [] } });
    expect(selected.find('[data-testid="record-next-action-change-type"]').exists()).toBe(false);
    await selected.get('[data-testid="agenda-item-change-type"]').trigger('click');
    expect(selected.findComponent({ name: 'AgendaItemTypeDialog' }).props('open')).toBe(true);

    const reader = createWrapper({ agendaItem: { ...baseAgendaItem, type: 'voting', votes: [] }, abilities: { update: false, delete: false } });
    expect(reader.find('[data-testid="record-next-action-change-type"]').exists()).toBe(false);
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

    await wrapper.findAll('button').find(button => button.text().includes('meetings.item.edit'))!.trigger('click');

    expect(wrapper.find('[data-testid="sheet"]').attributes('data-open')).toBe('true');
  });

  it('keeps a single edit entry point, in the header', () => {
    const wrapper = createWrapper();

    expect(wrapper.findAll('button').filter(button => button.text().includes('meetings.item.edit'))).toHaveLength(1);
  });

  it('opens the votes sheet from the vote list', async () => {
    const wrapper = createWrapper();

    await wrapper.findAll('button').find(button => button.text().includes('meetings.item.manage_votes'))!.trigger('click');

    expect(wrapper.find('[data-testid="votes-sheet"]').attributes('data-open')).toBe('true');
  });

  it('renders institution and meeting as non-branded links below the title, and "raised by" as a one-line card only when raised by students', () => {
    const plain = createWrapper();
    expect(plain.get('[data-slot="agenda-item-institutions"]').text()).toContain('VU Senatas');
    expect(plain.get('[data-slot="agenda-item-institutions"] a').classes()).not.toContain('text-brand');
    expect(plain.get('[data-slot="agenda-item-meeting"] a').attributes('href')).toContain('meetings.show');
    expect(plain.get('[data-slot="agenda-item-meeting"] a').classes()).not.toContain('text-brand');
    expect(plain.find('[data-fact="raised-by"]').exists()).toBe(false);

    const raised = createWrapper({ agendaItem: { ...baseAgendaItem, brought_by_students: true } });
    expect(raised.get('[data-fact="raised-by"]').text()).toContain('meetings.item.raised_by_students_fact');
  });

  it('renders meeting representatives in a compact card before borderless visibility', () => {
    const wrapper = createWrapper({
      representatives: [
        { id: 'u1', name: 'Jonas Jonaitis', email: null, phone: null, facebook_url: null, pronouns: null, show_pronouns: false, profile_photo_path: null, profile_photo_focal_point: null },
      ],
    });

    const keys = wrapper.findAll('[data-fact]').map(node => node.attributes('data-fact'));
    expect(keys.indexOf('people')).toBeLessThan(keys.indexOf('visibility'));
    expect(wrapper.get('[data-fact="people"]').text()).toContain('Atstovauja');
    expect(wrapper.get('[data-fact="people"]').text()).toContain('Jonas Jonaitis');
    expect(wrapper.get('[data-fact="visibility"]').classes()).not.toContain('border');
  });

  it('uses brand colour on the voting eyebrow and status colour on non-voting eyebrows, keeping the outcome card only for voting items', () => {
    const voting = createWrapper({
      agendaItem: { ...baseAgendaItem, votes: [vote({ decision: 'positive', student_vote: 'positive' })] },
    });
    expect(voting.get('[data-slot="record-eyebrow"]').text()).toContain('Klausimas su balsavimu');
    expect(voting.get('[data-slot="record-eyebrow"]').classes()).toContain('text-brand');
    expect(voting.get('[data-fact="status"] dd').text()).toBe('Studentų pozicija priimta');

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
    expect(wrapper.find('[data-testid="agenda-item-description"] h2').text()).toBe('meetings.item.description');
  });

  it('names an internal meeting without a public link', () => {
    const visibility = createWrapper().get('[data-fact="visibility"]');

    expect(visibility.find('dd').text()).toContain('meetings.record.internal_only');
    expect(visibility.find('a').exists()).toBe(false);
  });

  it('links the calendar event page when the meeting is shown only through it', () => {
    const visibility = createWrapper({
      publicVisibility: { mode: 'calendar_event', url: 'https://www.vusa.test/lt/kalendorius/2026/posedis' },
      abilities: { update: false, delete: false },
    }).get('[data-fact="visibility"]');

    expect(visibility.find('a').text()).toBe('meetings.record.visible_event');
    expect(visibility.find('a').attributes('href')).toBe('https://www.vusa.test/lt/kalendorius/2026/posedis');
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

    it('suggests the nearest preceding item\'s end time in the sheet, not on the plate', () => {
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
      const wrapper = createWrapper({ agendaItem: { ...baseAgendaItem, start_time: '19:00:00', end_time: '19:30:00' } });

      expect(wrapper.get('[data-slot="agenda-item-plate-time"]').text()).toContain('19:00–19:30');
      expect(wrapper.find('[data-span="minutes"]').exists()).toBe(true);
    });
  });

  describe('navigation', () => {
    it('steps through every item from the identity plate by default', () => {
      const wrapper = createWrapper();

      expect(wrapper.get('[data-testid="agenda-item-position"]').text()).toBe('2/ 3');
      expect(wrapper.get('[data-step="next"]').attributes('href')).toBe('/mocked/agendaItems.show?agendaItem=item-3');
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
      expect(wrapper.get('[data-step="next"]').attributes('href')).toBe('/mocked/agendaItems.show?agendaItem=item-3');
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

it.each([true, false])('opens the agenda edit sheet from action=edit only for editors (%s)', async (allowed) => {
  window.history.replaceState({}, '', '/mano/agendaItems/item-2?action=edit');
  const wrapper = createWrapper({ abilities: { update: allowed, delete: false } });
  await wrapper.vm.$nextTick();
  const sheet = wrapper.findComponent({ name: 'AgendaItemSheetForm' });
  if (allowed) {
    expect(sheet.exists()).toBe(true);
    expect(sheet.props('open')).toBe(true);
    expect(new URLSearchParams(window.location.search).has('action')).toBe(false);
  }
  else {
    expect(sheet.exists()).toBe(false);
  }
  wrapper.unmount();
  window.history.replaceState({}, '', '/');
});
