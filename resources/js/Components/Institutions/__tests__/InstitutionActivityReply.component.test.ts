import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import InstitutionActivityReply, { type ActivityReplyChoice, type ActivityReplyUntil } from '../InstitutionActivityReply.vue';

const baseText = {
  met_hint: 'Enter meeting details.',
  known_meetings: 'Meetings already recorded',
  meeting_date: 'Date',
  meeting_time: 'Time',
  meeting_type: 'Format',
  remove_meeting: 'Remove row',
  date_hint: '24h format.',
  meeting_time_hint: 'Email needs no time.',
  add_meeting: 'Add a meeting',
  recheck_status: 'Check again',
};

const baseChoices: ActivityReplyChoice[] = [
  { value: 'met', label: 'Add a missing meeting', hint: '', submit: 'Record the meeting' },
  {
    value: 'complete',
    label: 'Everything is recorded',
    hint: 'Confirm all records are complete.',
    submit: 'Everything is recorded',
    disabled: true,
    disabledReason: 'Complete the 2 meetings listed above first.',
    badge: 'Still to complete: 2',
  },
  { value: 'not_mine', label: 'I do not represent this institution', hint: 'Notify coordinator.', submit: 'Tell the coordinator', secondary: true },
];

const mountReply = (overrides: Record<string, unknown> = {}) => mount(InstitutionActivityReply, {
  props: {
    action: '/atsakymas/test',
    csrf: 'token',
    start: '2026-09-01',
    end: '2026-10-18',
    locale: 'en',
    chosen: null,
    choices: baseChoices,
    refreshUrl: '/atsakymas/test?refresh=1',
    types: [{ value: 'in-person', label: 'In person' }, { value: 'email', label: 'Email' }],
    text: baseText,
    errors: {},
    knownDates: [],
    oldMeetings: [],
    ...overrides,
  },
});

describe('InstitutionActivityReply', () => {
  it('renders a locked complete choice with disabled submit, explanation, and recheck link', async () => {
    const wrapper = mountReply({ chosen: 'complete' });

    expect(wrapper.get('[data-slot=choice-disabled-reason]').text()).toBe('Complete the 2 meetings listed above first.');
    expect(wrapper.find('button[type=submit]').exists()).toBe(false);
    expect(wrapper.find('button[disabled]').text()).toContain('Everything is recorded');
    expect(wrapper.get('a[href="/atsakymas/test?refresh=1"]').text()).toContain('Check again');

    const submitEvent = new Event('submit', { cancelable: true });
    wrapper.get('form').element.dispatchEvent(submitEvent);
    expect(submitEvent.defaultPrevented).toBe(true);
  });

  it('collapses an already expanded choice when clicked again', async () => {
    const wrapper = mountReply({ chosen: 'met' });
    const trigger = wrapper.get('button[aria-controls=answer-met]');

    expect(wrapper.find('#answer-met').exists()).toBe(true);
    await trigger.trigger('click');
    expect(wrapper.find('#answer-met').exists()).toBe(false);
    await trigger.trigger('click');
    expect(wrapper.find('#answer-met').exists()).toBe(true);
  });

  it('prevents submitting custom until without a date and hides extension options when cannot extend', async () => {
    const until: ActivityReplyUntil = {
      options: [{ value: '2026-10-18', label: 'Until 2026-10-18' }],
      max: '2026-11-18',
      canExtend: true,
      old: 'custom',
      oldCustom: '',
      text: {
        title: 'No meetings until when?',
        custom: 'Choose a date',
        custom_required: 'Choose the date until which there are no meetings.',
        max_hint: 'Up to three months ahead.',
      },
    };
    const choices: ActivityReplyChoice[] = [
      { value: 'not_met', label: 'No, it did not', hint: 'Confirm no meetings.', submit: 'Confirm' },
    ];

    const wrapper = mountReply({ chosen: 'not_met', choices, until });
    const submitEvent = new Event('submit', { cancelable: true });
    wrapper.get('form').element.dispatchEvent(submitEvent);
    await wrapper.vm.$nextTick();

    expect(submitEvent.defaultPrevented).toBe(true);
    expect(wrapper.get('#until-error').text()).toBe('Choose the date until which there are no meetings.');

    const nonExtendable = mountReply({
      chosen: 'not_met',
      choices,
      until: { ...until, canExtend: false, plannedMeetingNote: 'A meeting is already planned on 2026-10-19.' },
      errors: { until: 'Choose an earlier date.' },
    });
    expect(nonExtendable.text().match(/Choose an earlier date\./g)).toHaveLength(1);
    expect(nonExtendable.find('fieldset').exists()).toBe(false);
    expect(nonExtendable.get('[data-slot=planned-meeting-note]').text()).toBe('A meeting is already planned on 2026-10-19.');
  });
});
