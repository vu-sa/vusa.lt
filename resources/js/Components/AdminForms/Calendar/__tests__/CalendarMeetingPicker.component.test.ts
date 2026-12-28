import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';

import CalendarMeetingPicker from '../CalendarMeetingPicker.vue';

const mountPicker = (raw: Record<string, unknown> | null) =>
  mount(CalendarMeetingPicker, {
    props: {
      isDraft: true,
      modelValue:
        raw && ({ recordId: 'meeting-1', title: raw.title, raw } as unknown as NormalizedSearchHit),
    },
    global: {
      stubs: {
        FormPanel: { template: '<div><slot /></div>' },
        CollectionSelectDialog: { template: '<div><slot name="trigger" /></div>' },
      },
    },
  });

describe('CalendarMeetingPicker', () => {
  it('names the chosen meeting as its own page does', () => {
    const wrapper = mountPicker({
      title: '2026 spalio 14 d. 19.00 val. posėdis',
      start_time_formatted: '2026-10-14 19:00',
      type: 'in-person',
      institution_names: ['VU SA Valdyba'],
    });

    expect(wrapper.get('#meeting_id').text()).toBe('2026 m. spalio 14 d. VU SA Valdybos posėdis');
    expect(wrapper.text()).toContain('meetings.announce.form_alert_draft');
  });

  it('explains nothing about visibility until a meeting is chosen', () => {
    expect(mountPicker(null).text()).not.toContain('form_alert');
  });
});
