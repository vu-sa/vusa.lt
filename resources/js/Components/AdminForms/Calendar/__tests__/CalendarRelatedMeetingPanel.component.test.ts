import { mount } from '@vue/test-utils';
import { transChoice } from 'laravel-vue-i18n';
import { describe, expect, it } from 'vite-plus/test';

import CalendarRelatedMeetingPanel from '../CalendarRelatedMeetingPanel.vue';

const meeting = {
  id: 'meeting-123',
  type: 'in-person',
  title_noun: 'posėdis',
  is_joint: false,
  institution_name: 'VU SA Valdyba',
  start_time: '2026-05-01 10:00:00',
  trashed: false,
  agenda_items_count: 3,
  documents_count: 2,
};

const mountPanel = (props: Record<string, unknown> = {}) =>
  mount(CalendarRelatedMeetingPanel, {
    props: { meeting, isDraft: false, ...props },
    global: { stubs: { FormPanel: { template: '<div><slot /></div>' } } },
  });

describe('CalendarRelatedMeetingPanel', () => {
  it('links the announced meeting and lists its agenda and documents', () => {
    const wrapper = mountPanel();
    expect(wrapper.get('a').text()).toBe('2026 m. gegužės 1 d. VU SA Valdybos posėdis');
    expect(wrapper.findAll('li').map((item) => item.text())).toEqual([
      'meetings.announce.agenda_items_count',
      'meetings.announce.documents_count',
    ]);
    expect(transChoice).toHaveBeenCalledWith('meetings.announce.agenda_items_count', 3);
    expect(transChoice).toHaveBeenCalledWith('meetings.announce.documents_count', 2);
    expect(wrapper.text()).toContain('meetings.announce.form_alert_published');
  });

  it('lists the bodies of a joint meeting beside its title', () => {
    const wrapper = mountPanel({
      meeting: {
        ...meeting,
        title_noun: 'jungtinis posėdis',
        is_joint: true,
        institution_name: 'VU SA Valdyba, VU SA Taryba',
      },
    });
    expect(wrapper.get('a').text()).toBe('2026 m. gegužės 1 d. jungtinis posėdis');
    expect(wrapper.text()).toContain('VU SA Valdyba, VU SA Taryba');
  });

  it('says what a draft announcement means and flags a trashed meeting', () => {
    const wrapper = mountPanel({ isDraft: true, meeting: { ...meeting, trashed: true } });
    expect(wrapper.text()).toContain('meetings.announce.form_alert_draft');
    expect(wrapper.text()).toContain('meetings.announce.form_alert_trashed');
  });
});
