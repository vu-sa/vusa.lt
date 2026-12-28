import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, it, expect, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import MeetingAgendaScreen from '@/Components/ActionWindow/screens/MeetingAgendaScreen.vue';
import {
  createActionWindowProvider,
  type ActionWindowContext,
} from '@/Composables/useActionWindow';
import { apiRequest } from '@/Composables/useApi';
import { handoffCase, pendingForCentral } from '@/mocks/agendaHandoffFixtures';
import { publicTemplate, staffEvaluationTemplate } from '@/mocks/agendaTemplates';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useActionWindowData', async (importOriginal) => ({
  ...(await importOriginal<object>()),
  useActionWindowData: () => ({ institutions: { value: [] }, load: vi.fn() }),
}));
vi.mock('@/Composables/useApi', async (importOriginal) => ({
  ...(await importOriginal<object>()),
  apiRequest: vi.fn(),
}));

const answer = (templates: object, pending: object = { items: [], schemas: [] }) => {
  vi.mocked(apiRequest).mockImplementation(((url) =>
    Promise.resolve(
      String(url).includes('pendingAgendaItems') ? { ok: true, data: pending } : templates,
    )) as typeof apiRequest);
};

beforeEach(() => {
  answer({ ok: true, data: [] });
});

const mountScreen = (options: { pendingItemId?: string } = {}) => {
  let window!: ActionWindowContext;

  const wrapper = mount(
    defineComponent({
      setup() {
        window = createActionWindowProvider();
        window.open({
          flow: 'meeting.create',
          institution: { id: '1', name: 'VU SA MIF' },
          ...options,
        });
        window.goTo('meeting.agenda');
        return () => h(MeetingAgendaScreen);
      },
    }),
    { global: { stubs: { ...commonStubs } } },
  );

  return { wrapper, window };
};

const choices = (wrapper: ReturnType<typeof mount>) =>
  wrapper.findAll('[data-slot="action-choice-button"]');

describe('MeetingAgendaScreen.vue', () => {
  it('offers the items waiting for the body first, and keeps their link in the draft', async () => {
    answer({ ok: true, data: [] }, pendingForCentral());
    const { wrapper, window } = mountScreen();
    await flushPromises();

    await wrapper.find('[data-testid="meeting-agenda-pending"]').trigger('click');
    await wrapper.findAll('[data-testid="pending-agenda-add"]')[1]!.trigger('click');
    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('action_window.common.continue'))!
      .trigger('click');

    expect(window.draft.agendaItems).toMatchObject([
      { template: 'staff_evaluation', origin_item_id: handoffCase.facultyItemId, is_private: true },
    ]);
    expect(window.draft.agendaItems[0]?.template_data).toEqual(handoffCase.data);
  });

  it('starts with the item the meeting is being recorded for', async () => {
    answer({ ok: true, data: [] }, pendingForCentral());
    const { wrapper } = mountScreen({ pendingItemId: handoffCase.facultyItemId });
    await flushPromises();

    expect(wrapper.findAll('[data-testid="templated-agenda-row"]')).toHaveLength(1);
  });

  it('asks the server for the templates of a body that is not the caller’s own', async () => {
    answer({ ok: true, data: [staffEvaluationTemplate] });
    const { wrapper, window } = mountScreen();
    await choices(wrapper)[0]!.trigger('click');
    expect(wrapper.find('[data-slot="agenda-items-editor"]').exists()).toBe(false);

    await flushPromises();
    expect(wrapper.find('[data-slot="agenda-items-editor"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="agenda-template-staff_evaluation"]').exists()).toBe(true);

    window.setAgendaItems([
      { title: '', template: 'staff_evaluation', order: 1, is_private: true } as never,
      { title: 'Kiti klausimai', description: '', order: 2, is_private: false },
    ]);
    window.setInstitution({ id: '2', name: 'VU SA GMC' });
    expect(window.draft.agendaItems).toMatchObject([{ title: 'Kiti klausimai', order: 1 }]);
  });

  it('never falls back to the public editor when the templates cannot be read', async () => {
    answer({ ok: false });
    const { wrapper } = mountScreen();
    await choices(wrapper)[0]!.trigger('click');
    await flushPromises();

    expect(wrapper.find('[role="alert"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="agenda-items-editor"]').exists()).toBe(false);
  });

  it('lets a rep mark a row private during creation via its lock button', async () => {
    const { wrapper, window } = mountScreen();
    await choices(wrapper)[0]!.trigger('click');
    await wrapper.find('[data-slot="agenda-items-editor"] input').setValue('Vidaus klausimas');
    expect(wrapper.find('[role="switch"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('meetings.privacy.creation_hint');
    expect(wrapper.find('#agenda-item-public-title').exists()).toBe(false);
    await wrapper.find('[data-action="toggle-private"]').trigger('click');
    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('action_window.common.continue'))!
      .trigger('click');
    expect(window.draft.agendaItems).toEqual([
      { title: 'Vidaus klausimas', description: '', order: 1, is_private: true },
    ]);
  });

  it('carries row privacy on non-always-private templates', async () => {
    answer({ ok: true, data: [publicTemplate] });
    const { wrapper, window } = mountScreen();
    await choices(wrapper)[0]!.trigger('click');
    await flushPromises();

    await wrapper.find('[data-testid="agenda-template-budget"]').trigger('click');
    await wrapper.find('[data-field="year"]').setValue('2027');
    await wrapper.find('[data-action="toggle-private"]').trigger('click');
    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('action_window.common.continue'))!
      .trigger('click');

    expect(window.draft.agendaItems).toMatchObject([{ template: 'budget', is_private: true }]);
  });

  it('offers listing the questions, pasting them later, and skipping', () => {
    const { wrapper } = mountScreen();

    expect(choices(wrapper)).toHaveLength(3);
    expect(wrapper.text()).toContain('action_window.meeting.agenda.bulk');
  });

  it('opens the inline editor for the first choice, without the bulk flag', async () => {
    const { wrapper, window } = mountScreen();

    await choices(wrapper)[0]!.trigger('click');

    expect(wrapper.find('[data-slot="agenda-items-editor"]').exists()).toBe(true);
    expect(window.current.value.id).toBe('meeting.agenda');
    expect(window.draft.meeting.open_bulk_agenda).toBe(false);
  });

  /**
   * The bulk choice records intent only: the whole-timetable editor lives on the
   * meeting page, so the window creates the meeting and the server redirects there.
   */
  it('goes straight to the review with the bulk flag set', async () => {
    const { wrapper, window } = mountScreen();

    await choices(wrapper)[1]!.trigger('click');

    expect(window.draft.meeting.open_bulk_agenda).toBe(true);
    expect(window.draft.agendaItems).toEqual([]);
    expect(window.current.value.id).toBe('meeting.review');
  });

  it('skipping advances without the flag', async () => {
    const { wrapper, window } = mountScreen();

    await choices(wrapper)[2]!.trigger('click');

    expect(window.draft.meeting.open_bulk_agenda).toBe(false);
    expect(window.current.value.id).toBe('meeting.review');
  });

  it('keeps typed questions and clears the flag when the editor is submitted', async () => {
    const { wrapper, window } = mountScreen();

    await choices(wrapper)[0]!.trigger('click');
    await wrapper.find('[data-slot="agenda-items-editor"] input').setValue('Studijų kokybė');
    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('action_window.common.continue'))!
      .trigger('click');

    expect(window.draft.agendaItems).toEqual([
      { title: 'Studijų kokybė', description: '', order: 1, is_private: false },
    ]);
    expect(window.draft.meeting.open_bulk_agenda).toBe(false);
  });

  /**
   * The first row's focus ring is drawn outside its input, and the screen's scroll
   * region clips it. Whether the ring is actually visible needs a real layout engine,
   * so only the padding that leaves room for it is asserted here.
   */
  it("pads the scroll region so the first row's focus ring is not sheared off", () => {
    const { wrapper } = mountScreen();

    const scrollRegion = wrapper.find('[data-slot="action-window-screen"] > div.overflow-y-auto');

    expect(scrollRegion.classes()).toContain('pt-1');
    expect(scrollRegion.classes()).toContain('-mt-1');
  });
});
