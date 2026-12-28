import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import AddAgendaItemsSheet from '@/Components/Meetings/AddAgendaItemsSheet.vue';
import { handoffCase, pendingForCentral } from '@/mocks/agendaHandoffFixtures';
import { publicTemplate, staffEvaluationTemplate } from '@/mocks/agendaTemplates';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const SheetFormStub = {
  name: 'SheetForm',
  props: ['open', 'disabled', 'saveLabel'],
  emits: ['submit', 'cancel', 'update:open'],
  template:
    '<form @submit.prevent="$emit(\'submit\')"><slot /><button class="save" type="submit">{{ saveLabel }}</button></form>',
};

const mountSheet = (props: Record<string, unknown> = {}) =>
  mount(AddAgendaItemsSheet, {
    props: { open: true, meetingId: 'm1', ...props },
    global: { stubs: { ...commonStubs, SheetForm: SheetFormStub } },
  });

describe('AddAgendaItemsSheet', () => {
  beforeEach(() => vi.clearAllMocks());

  it('preserves privacy when using an earlier agenda as a template', async () => {
    const wrapper = mountSheet({
      initialMode: 'previous',
      recentAgendas: [
        {
          id: 'old',
          start_time: '2026-05-01T10:00:00Z',
          institution_name: 'VU Senatas',
          agenda_items: [
            { title: 'Vidaus klausimas', is_private: true },
            { title: 'Viešas klausimas', is_private: false },
          ],
        },
      ],
    });
    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('VU Senatas'))!
      .trigger('click');
    await wrapper.find('form').trigger('submit');
    expect(router.post).toHaveBeenCalledWith(
      expect.any(String),
      expect.objectContaining({
        agendaItemTitles: ['Vidaus klausimas', 'Viešas klausimas'],
        privateFlags: [true, false],
      }),
      expect.anything(),
    );
  });

  it('preserves privacy when using an earlier agenda on a meeting with waiting items', async () => {
    const wrapper = mountSheet({
      initialMode: 'previous',
      pending: pendingForCentral(),
      recentAgendas: [
        {
          id: 'old',
          start_time: '2026-05-01T10:00:00Z',
          institution_name: 'VU Senatas',
          agenda_items: [
            { title: 'Vidaus klausimas', is_private: true },
            { title: 'Viešas klausimas', is_private: false },
          ],
        },
      ],
    });
    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('VU Senatas'))!
      .trigger('click');
    await wrapper.find('form').trigger('submit');
    expect(router.post).toHaveBeenCalledWith(
      expect.any(String),
      expect.objectContaining({
        agendaItemTitles: ['Vidaus klausimas', 'Viešas klausimas'],
        privateFlags: [true, false],
      }),
      expect.anything(),
    );
  });

  it('adds a pasted timetable with its times and optional paste-all privacy checkbox', async () => {
    const wrapper = mountSheet({ initialMode: 'paste' });

    expect(wrapper.find('[role="switch"]').exists()).toBe(false);
    await wrapper
      .find('#agenda-paste')
      .setValue('1. 10.00–10.30 Studijų tvarka\n2. Kiti klausimai');
    await wrapper.find('[data-testid="agenda-paste-private"]').trigger('click');
    await wrapper.find('form').trigger('submit');

    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('agendaItems.store'),
      {
        meeting_id: 'm1',
        agendaItemTitles: ['Studijų tvarka', 'Kiti klausimai'],
        privateFlags: [true, true],
        startTimes: ['10:00', null],
        endTimes: ['10:30', null],
      },
      expect.anything(),
    );
  });

  it('sends aligned privateFlags for mixed templated and plain rows', async () => {
    const wrapper = mountSheet({
      agendaTemplateSchemas: [staffEvaluationTemplate, publicTemplate],
    });

    await wrapper.find('[data-testid="agenda-template-budget"]').trigger('click');
    await wrapper.find('[data-testid="agenda-template-plain"]').trigger('click');
    const rows = wrapper.findAll('[data-testid="templated-agenda-row"]');
    await rows[0]!.find('[data-field="year"]').setValue('2027');
    await rows[0]!.find('[data-action="toggle-private"]').trigger('click');
    await rows[1]!.find('input').setValue('Viešas klausimas');
    await wrapper.find('form').trigger('submit');

    expect(router.post).toHaveBeenCalledWith(
      expect.any(String),
      expect.objectContaining({
        agendaItemTitles: [null, 'Viešas klausimas'],
        templates: ['budget', null],
        privateFlags: [true, false],
      }),
      expect.anything(),
    );
  });

  it('turns pasted lines into template rows to check, never straight into public titles', async () => {
    const wrapper = mountSheet({
      initialMode: 'paste',
      agendaTemplateSchemas: [staffEvaluationTemplate],
    });

    await wrapper.find('#agenda-paste').setValue('10.00 Jonas Jonaitis, docentas, atestacija');
    await wrapper.find('form').trigger('submit');

    expect(router.post).not.toHaveBeenCalled();
    expect(wrapper.findAll('[data-testid="templated-agenda-row"]')).toHaveLength(1);

    await wrapper.find('form').trigger('submit');
    expect(router.post).toHaveBeenCalledWith(
      expect.any(String),
      expect.objectContaining({
        agendaItemTitles: [null],
        templates: ['staff_evaluation'],
        templateData: [
          expect.objectContaining({
            full_name: 'Jonas Jonaitis',
            position: 'Docentas',
            procedure: 'attestation',
          }),
        ],
        startTimes: ['10:00'],
      }),
      expect.anything(),
    );
  });

  it('suggests a line the template can read and shows what each pasted line filled in', async () => {
    const wrapper = mountSheet({
      initialMode: 'paste',
      agendaTemplateSchemas: [staffEvaluationTemplate],
    });
    const paste = wrapper.find('#agenda-paste');
    const recognised = () =>
      wrapper.findAll('[data-testid="agenda-paste-recognised"]').map((row) => row.text());

    await paste.setValue(paste.attributes('placeholder'));
    expect(recognised()).toEqual(['Minerva Makgonagal · Profesorius · Atestacija']);

    await paste.setValue('Jonas Jonaitis, docentas');
    expect(recognised()).toEqual(['Jonas Jonaitis · Docentas · Procedūra?']);
  });

  it('starts with the requested waiting item once the deferred list arrives, keeping a line already typed', async () => {
    const wrapper = mountSheet({ initialPendingId: handoffCase.facultyItemId });
    await wrapper.find('[data-slot="agenda-items-editor"] input').setValue('Kiti klausimai');
    await wrapper.setProps({ pending: pendingForCentral() });
    await wrapper.find('form').trigger('submit');

    const payload = vi.mocked(router.post).mock.calls[0]![1] as Record<string, unknown[]>;
    expect(payload.originItemIds).toHaveLength(2);
    expect(payload.originItemIds).toContain(handoffCase.facultyItemId);
    expect(payload.agendaItemTitles).toContain('Kiti klausimai');
  });

  it('fetches earlier agendas only when that mode is opened', async () => {
    const wrapper = mountSheet();
    expect(router.reload).not.toHaveBeenCalled();

    await wrapper.find('[data-testid="agenda-add-mode-previous"]').trigger('click');

    expect(router.reload).toHaveBeenCalledWith(
      expect.objectContaining({ only: ['recentAgendas'] }),
    );
  });

  /** A template is a starting point: it lands in the editable list, not on the agenda. */
  it('turns a picked earlier agenda into editable lines', async () => {
    const wrapper = mountSheet({
      initialMode: 'previous',
      recentAgendas: [
        {
          id: 'old',
          start_time: '2026-05-01T10:00:00Z',
          institution_name: 'VU Senatas',
          agenda_items: ['Biudžetas', 'Kita'],
        },
      ],
    });

    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('VU Senatas'))!
      .trigger('click');

    const inputs = wrapper.findAll('[data-slot="agenda-items-editor"] input');
    expect(inputs.map((input) => (input.element as HTMLInputElement).value)).toEqual([
      'Biudžetas',
      'Kita',
    ]);
    expect(router.post).not.toHaveBeenCalled();
  });
});
