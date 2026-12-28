import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import InstitutionActivityReply, {
  type ActivityReplyChoice,
  type ActivityReplyUntil,
} from '../InstitutionActivityReply.vue';

const baseText = {
  met_hint: 'Enter meeting details.',
  recent_meetings: 'Latest recorded meetings of your term',
  no_recent_meetings: 'No meetings yet.',
  same_day_meeting: 'Already recorded on this day (:detail).',
  meeting_date: 'Date',
  meeting_time: 'Time',
  meeting_type: 'Format',
  remove_meeting: 'Remove row',
  date_hint: '24h format.',
  meeting_time_hint: 'Email needs no time.',
  add_meeting: 'Add another meeting',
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
  {
    value: 'not_mine',
    label: 'I do not represent this institution',
    hint: 'Notify coordinator.',
    submit: 'Tell the coordinator',
    secondary: true,
  },
];

const mountReply = (overrides: Record<string, unknown> = {}) =>
  mount(InstitutionActivityReply, {
    props: {
      action: '/atsakymas/test',
      csrf: 'token',
      start: '2026-09-01',
      end: '2026-10-18',
      locale: 'en',
      chosen: null,
      choices: baseChoices,
      refreshUrl: '/atsakymas/test?refresh=1',
      types: [
        { value: 'in-person', label: 'In person' },
        { value: 'email', label: 'Email' },
      ],
      text: baseText,
      errors: {},
      knownMeetings: [],
      recentMeetings: [],
      oldMeetings: [],
      ...overrides,
    },
  });

describe('InstitutionActivityReply', () => {
  it('renders a locked complete choice with disabled submit, explanation, and recheck link', async () => {
    const wrapper = mountReply({ chosen: 'complete' });

    expect(wrapper.get('[data-slot=choice-disabled-reason]').text()).toBe(
      'Complete the 2 meetings listed above first.',
    );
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

  it.each([
    ['an empty row', [{}], false],
    ['a row without a time', [{ date: '2026-09-10', type: 'in-person' }], false],
    ['a filled row', [{ date: '2026-09-10', type: 'in-person', time: '09:30' }], true],
    ['a decision by email, which needs no time', [{ date: '2026-09-10', type: 'email' }], true],
    ['a second row still empty', [{ date: '2026-09-10', type: 'email' }, {}], false],
  ])('offers another meeting only once every row is filled: %s', (_label, oldMeetings, offered) => {
    expect(
      mountReply({ chosen: 'met', oldMeetings }).find('[data-slot=add-meeting]').exists(),
    ).toBe(offered);
  });

  it('warns about a meeting recorded on the same day without blocking the reply', () => {
    const wrapper = mountReply({
      chosen: 'met',
      knownMeetings: [
        { date: '2026-09-10', detail: '14:00 · In person' },
        { date: '2026-09-12', detail: 'Email' },
      ],
      oldMeetings: [
        { date: '2026-09-10', type: 'in-person', time: '09:30' },
        { date: '2026-09-11', type: 'email' },
        {},
      ],
    });

    expect(
      wrapper.findAll('[data-slot=same-day-warning]').map((warning) => warning.text()),
    ).toEqual(['Already recorded on this day (14:00 · In person).']);
    expect(wrapper.get('button[type=submit]').attributes('disabled')).toBeUndefined();
  });

  it('lists the latest recorded meetings or says there are none', () => {
    expect(
      mountReply({
        chosen: 'met',
        recentMeetings: [{ date: '2026-08-10', detail: '14:00 · In person' }],
      })
        .get('[data-slot=recent-meetings]')
        .text(),
    ).toContain('2026-08-10');
    expect(mountReply({ chosen: 'met' }).get('[data-slot=recent-meetings]').text()).toBe(
      'No meetings yet.',
    );
  });

  it('hides the add button again after adding an empty row', async () => {
    const wrapper = mountReply({
      chosen: 'met',
      oldMeetings: [{ date: '2026-09-10', type: 'email' }],
    });
    await wrapper.get('[data-slot=add-meeting]').trigger('click');

    expect(wrapper.findAll('fieldset')).toHaveLength(2);
    expect(wrapper.find('[data-slot=add-meeting]').exists()).toBe(false);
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
      {
        value: 'not_met',
        label: 'No, it did not',
        hint: 'Confirm no meetings.',
        submit: 'Confirm',
      },
    ];

    const wrapper = mountReply({ chosen: 'not_met', choices, until });
    const submitEvent = new Event('submit', { cancelable: true });
    wrapper.get('form').element.dispatchEvent(submitEvent);
    await wrapper.vm.$nextTick();

    expect(submitEvent.defaultPrevented).toBe(true);
    expect(wrapper.get('#until-error').text()).toBe(
      'Choose the date until which there are no meetings.',
    );

    const nonExtendable = mountReply({
      chosen: 'not_met',
      choices,
      until: {
        ...until,
        canExtend: false,
        plannedMeetingNote: 'A meeting is already planned on 2026-10-19.',
      },
      errors: { until: 'Choose an earlier date.' },
    });
    expect(nonExtendable.text().match(/Choose an earlier date\./g)).toHaveLength(1);
    expect(nonExtendable.find('fieldset').exists()).toBe(false);
    expect(nonExtendable.get('[data-slot=planned-meeting-note]').text()).toBe(
      'A meeting is already planned on 2026-10-19.',
    );
  });
});
