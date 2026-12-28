import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import AgendaItemSheetForm from '@/Components/AgendaItems/AgendaItemSheetForm.vue';
import { publicTemplate, staffEvaluationTemplate } from '@/mocks/agendaTemplates';
import { commonStubs, stubSheetForm } from '@/tests/stubs';

import { createAgendaItemForm } from './createAgendaItemForm';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

function factory(props: Record<string, unknown> = {}) {
  const form = createAgendaItemForm({
    title: { lt: 'Stipendijos', en: '' },
    is_private: false,
    public_title: { lt: '', en: '' },
    brought_by_students: false,
    description: { lt: '', en: '' },
    student_position: { lt: '', en: '' },
    votes: [{ id: 'v1', is_main: true, title: { lt: '', en: '' }, note: { lt: '', en: '' } }],
  });
  const saveThen = vi.fn((callback: () => void) => callback());
  const wrapper = mount(AgendaItemSheetForm, {
    props: { open: true, form, saveThen, ...props },
    global: {
      stubs: { ...commonStubs, SheetForm: stubSheetForm, LocaleFlag: { template: '<span />' } },
    },
  });

  return { wrapper, form, saveThen };
}

describe('AgendaItemSheetForm', () => {
  it('takes the type and fixed answers from the template', async () => {
    const { wrapper, form } = factory({ templateSchema: staffEvaluationTemplate });
    const select = wrapper.get<HTMLSelectElement>('select#agenda-item-sheet-type');

    expect(select.element.value).toBe('voting');
    expect(select.find('option[value="break"]').exists()).toBe(false);
    expect(wrapper.text()).not.toContain('meetings.item.brought_by_students');

    form.brought_by_students = true;
    await wrapper.setProps({ open: false });
    await wrapper.setProps({ open: true });
    await wrapper.get('form').trigger('submit');
    expect(form.brought_by_students).toBe(false);
  });

  it('asks what the template does not answer', () => {
    const { wrapper } = factory({ templateSchema: publicTemplate });

    expect(wrapper.get<HTMLSelectElement>('select#agenda-item-sheet-type').element.value).toBe('');
    expect(wrapper.text()).toContain('meetings.item.brought_by_students');
  });

  it('edits the type with the rest of the item, only applying it on save', async () => {
    const { wrapper, form } = factory();

    await wrapper.get('select#agenda-item-sheet-type').setValue('break');
    expect(form.type).toBeUndefined();

    await wrapper.get('form').trigger('submit');
    expect(form.type).toBe('break');
  });

  it('explains the selected visibility and future publication of a private meeting', async () => {
    const { wrapper } = factory({ isPublic: false });
    expect(wrapper.text()).toContain('meetings.privacy.disabled_lead');
    const details = wrapper.find('[data-testid="agenda-item-privacy-details"]');
    expect(details.element.tagName).toBe('DETAILS');
    expect(details.attributes('open')).toBeUndefined();
    expect(details.find('summary').text()).toContain('meetings.privacy.details_label');
    expect(details.text()).toContain('meetings.privacy.nonpublic_hint');
    await wrapper.get('#agenda-item-private').trigger('click');
    await wrapper.vm.$nextTick();
    expect(wrapper.text()).toContain('meetings.privacy.enabled_lead');
    expect(wrapper.text()).not.toContain('meetings.privacy.disabled_lead');
    await wrapper.setProps({ isPublic: true });
    expect(wrapper.text()).not.toContain('meetings.privacy.nonpublic_hint');
  });

  it('saves privacy with the draft and never previews the original title', async () => {
    const { wrapper, form } = factory({ order: 3 });
    await wrapper.get('#agenda-item-private').trigger('click');
    await wrapper.vm.$nextTick();

    const preview = wrapper.find('[data-testid="agenda-item-public-preview"]');
    expect(preview.text()).toContain('3.');
    expect(preview.text()).toContain('meetings.privacy.hidden_title');
    expect(preview.text()).not.toContain('Stipendijos');
    expect(preview.text()).not.toContain('meetings.privacy.internal_only');
    expect(form.is_private).toBe(false);
    expect(wrapper.text()).toContain('meetings.privacy.audience');
    expect(wrapper.text()).toContain('meetings.privacy.no_personal_data');

    await wrapper.find('#agenda-item-public-title').setValue('Darbo klausimas');
    await wrapper.find('[data-testid="form-locale-en"]').trigger('click');
    await wrapper.find('#agenda-item-public-title').setValue('Working item');
    await wrapper.find('form').trigger('submit');
    expect(form.is_private).toBe(true);
    expect(form.public_title).toEqual({ lt: 'Darbo klausimas', en: 'Working item' });
  });

  it('discarding the privacy draft leaves the saved visibility untouched', async () => {
    const { wrapper, form } = factory();
    await wrapper.get('#agenda-item-private').trigger('click');
    await wrapper.vm.$nextTick();
    wrapper.findComponent({ name: 'SheetForm' }).vm.$emit('cancel');
    await wrapper.vm.$nextTick();
    expect(form.is_private).toBe(false);
    expect(wrapper.find('#agenda-item-public-title').exists()).toBe(false);
  });

  /** The page autosaves every change; typing must not, so the sheet writes a draft back on Išsaugoti. */
  it('leaves the live form alone until saved, then writes back and closes', async () => {
    const { wrapper, form, saveThen } = factory();

    await wrapper.find('#agenda-item-description').setValue('Naujas aprašymas');
    expect(form.description.lt).toBe('');
    expect(wrapper.findComponent({ name: 'SheetForm' }).props('dirty')).toBe(true);

    await wrapper.find('form').trigger('submit');

    expect(form.description.lt).toBe('Naujas aprašymas');
    expect(saveThen).toHaveBeenCalledOnce();
    expect(wrapper.emitted('update:open')).toEqual([[false]]);
  });

  it('writes the English translation after switching language', async () => {
    const { wrapper, form } = factory();

    await wrapper.find('[data-testid="form-locale-en"]').trigger('click');
    await wrapper.find('#agenda-item-title').setValue('Scholarships');
    await wrapper.find('form').trigger('submit');

    expect(form.title).toEqual({ lt: 'Stipendijos', en: 'Scholarships' });
  });

  it('opens the time suggestions at the meeting, and the end ones at the chosen start', async () => {
    const { wrapper } = factory({ meetingStartTime: '14:00' });
    const [start, end] = wrapper.findAllComponents({ name: 'TimePicker' });

    expect(start!.props('suggestFrom')).toEqual({ hour: 14, minute: 0 });
    expect(start!.props('minuteStep')).toBe(15);
    expect(end!.props('minuteStep')).toBe(15);

    await wrapper.find('input#agenda-item-start-time').setValue('15:10');

    expect(end!.props('suggestFrom')).toEqual({ hour: 15, minute: 10 });
  });

  it("prefers the previous item's end over the meeting start, and falls back to the morning", () => {
    const following = factory({ meetingStartTime: '14:00', defaultStartTime: '15:30' }).wrapper;
    expect(following.findComponent({ name: 'TimePicker' }).props('suggestFrom')).toEqual({
      hour: 15,
      minute: 30,
    });

    const unknown = factory().wrapper;
    expect(unknown.findComponent({ name: 'TimePicker' }).props('suggestFrom')).toEqual({
      hour: 8,
      minute: 0,
    });
  });

  it('never saves the suggested start time on its own', async () => {
    const { wrapper, form } = factory({ defaultStartTime: '15:30' });

    await wrapper.find('#agenda-item-description').setValue('Aprašymas');
    await wrapper.find('form').trigger('submit');

    expect(form.start_time ?? null).toBeNull();
  });

  it('forwards the privacy checkbox id as initialFocus when opened for visibility editing', () => {
    const { wrapper } = factory({ focusField: 'privacy' });

    expect(wrapper.findComponent({ name: 'SheetForm' }).props('initialFocus')).toBe(
      'agenda-item-private',
    );
  });
});
