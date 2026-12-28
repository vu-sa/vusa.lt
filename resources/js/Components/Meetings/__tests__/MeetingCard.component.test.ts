import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import MeetingCard from '../MeetingCard.vue';
import { titleWithoutGeneratedDate } from '../meetingTitle';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => vi.useFakeTimers({ toFake: ['Date'], now: new Date(2026, 10, 26, 12) }));
afterEach(() => vi.useRealTimers());

describe('titleWithoutGeneratedDate', () => {
  it.each([
    ['2026 balandžio 23 d. 15.00 val. posėdis', 'Posėdis'],
    ['2026 gegužės 04 d. sprendimas el. paštu', 'Sprendimas el. paštu'],
    ['23 April 2026 15.00 sitting', 'Sitting'],
    ['Metinė ataskaitinė konferencija', 'Metinė ataskaitinė konferencija'],
  ])('reduces "%s" to "%s"', (title, expected) => {
    expect(titleWithoutGeneratedDate(title)).toBe(expected);
  });

  it('has nothing to show for an empty title', () => {
    expect(titleWithoutGeneratedDate('  ')).toBeNull();
  });
});

describe('MeetingCard', () => {
  const meeting = {
    id: 'm1',
    title: '2026 balandžio 23 d. 15.00 val. posėdis',
    start_time: '2026-04-23 15:00:00',
    agenda_items_count: 4,
    outcome: {
      completion_status: 'complete',
      vote_alignment_status: 'mixed',
      outcome_aligned: 2,
      outcome_misaligned: 1,
      outcome_discussed: 1,
    },
    has_protocol: true,
    has_report: false,
  };

  it('links to the meeting and does not repeat the date the plate already shows', () => {
    const wrapper = mount(MeetingCard, { props: { meeting, href: '/mano/meetings/m1' } });

    expect(wrapper.get('a').attributes('href')).toBe('/mano/meetings/m1');
    expect(wrapper.text()).toContain('Posėdis');
    expect(wrapper.text()).not.toContain('balandžio 23 d.');
    expect(wrapper.get('time').attributes('datetime')).toBe(meeting.start_time);
  });

  it('says how it went as the meetings list does, and which documents it has', () => {
    const wrapper = mount(MeetingCard, { props: { meeting, href: '/mano/meetings/m1' } });

    expect(wrapper.find('[data-slot="meeting-outcome"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="meeting-completion"]').exists()).toBe(true);
    expect(wrapper.get('[data-slot="meeting-card-documents"]').text()).toContain('Protokolas');
    expect(wrapper.text()).not.toContain('Ataskaita');
  });

  it('names a meeting with its own title by that title, and a remote one as remote', () => {
    const custom = mount(MeetingCard, {
      props: { meeting: { ...meeting, title: 'Metinė konferencija' }, href: '/m' },
    });
    const remote = mount(MeetingCard, {
      props: { meeting: { ...meeting, type: 'remote' }, href: '/m' },
    });

    expect(custom.text()).toContain('Metinė konferencija');
    expect(remote.text()).toContain('Nuotolinis posėdis');
  });

  it('marks a meeting still to come', () => {
    const upcoming = mount(MeetingCard, {
      props: { meeting: { ...meeting, start_time: '2999-01-01 10:00:00' }, href: '/m' },
    });
    const past = mount(MeetingCard, { props: { meeting, href: '/m' } });

    expect(upcoming.find('[data-slot="meeting-card-upcoming"]').exists()).toBe(true);
    expect(upcoming.find('[data-slot="meeting-outcome"]').exists()).toBe(false);
    expect(upcoming.text()).toContain('meetings.card.agenda_items');
    expect(past.find('[data-slot="meeting-card-upcoming"]').exists()).toBe(false);
  });
});

it('shows a separate year only for meetings outside the current year', () => {
  const year = new Date().getFullYear();
  const make = (value: number) =>
    mount(MeetingCard, {
      props: {
        meeting: { id: '1', title: 'Meeting', start_time: `${value}-06-01 12:00:00` },
        href: '/m',
      },
    });
  expect(
    make(year - 1)
      .get('[data-slot="meeting-card-year"]')
      .text(),
  ).toContain(String(year - 1));
  expect(make(year).find('[data-slot="meeting-card-year"]').exists()).toBe(false);
});
