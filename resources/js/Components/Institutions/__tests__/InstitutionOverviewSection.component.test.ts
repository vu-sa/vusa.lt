import { mount } from '@vue/test-utils';
import { describe, it, expect } from 'vite-plus/test';

import InstitutionOverviewSection from '../InstitutionOverviewSection.vue';

// Stub render-heavy leaf components; their modules are still imported (and thus
// compiled) by the section, so this also acts as a compile smoke-test.
const stubs = {
  UsersAvatarGroup: true,
  InstitutionDutiesSection: {
    props: ['duties', 'canCreate'],
    template: '<div data-testid="duties" :data-can-create="canCreate">{{ duties.length }}</div>',
  },
};

type InstitutionProp = InstanceType<typeof InstitutionOverviewSection>['$props']['institution'];
type OverviewProp = InstanceType<typeof InstitutionOverviewSection>['$props']['overview'];

const makeInstitution = (overrides: Record<string, unknown> = {}): InstitutionProp =>
  ({
    id: '1',
    name: 'Test Institution',
    short_name: 'TI',
    description: 'A short description.',
    types: [],
    managers: [],
    secretaries: [],
    sharepointPath: null,
    duties_count: 1,
    meetings_count: 0,
    tasks_count: 0,
    related_institutions_count: 0,
    comments_count: 0,
    meeting_periodicity_days: 30,
    ...overrides,
  }) as unknown as InstitutionProp;

const makeOverview = (overrides: Record<string, unknown> = {}): OverviewProp =>
  ({
    current_users: [{ id: 1, name: 'Alice' }],
    duties: [{ id: 'd1', name: 'Chair', current_users: [{ id: 1, name: 'Alice' }] }],
    recentMeetings: [],
    meetings_count: 0,
    recentComments: [],
    activity_status: {
      status: 'healthy',
      requires_action: false,
      priority: 0,
      periodicity_days: 30,
      effective_days_since_activity: 10,
      progress_percentage: 33,
      last_activity_type: 'meeting',
      last_activity_at: '2025-11-01T10:00:00.000Z',
      last_meeting_at: '2025-11-01T10:00:00.000Z',
      next_meeting_at: null,
      active_check_in_until: null,
    },
    ...overrides,
  }) as unknown as OverviewProp;

describe('InstitutionOverviewSection', () => {
  it("leaves the status and the day counter to the record's status card", () => {
    const wrapper = mount(InstitutionOverviewSection, {
      props: { institution: makeInstitution(), overview: makeOverview() },
      global: { stubs },
    });

    expect(wrapper.find('[data-slot="status-badge"]').exists()).toBe(false);
    expect(wrapper.text()).not.toContain('10 d. / 30 d.');
    expect(wrapper.text()).not.toContain('Paskutinis susitikimas');
  });

  it('keeps the activity action out of the overview even when overdue', () => {
    const wrapper = mount(InstitutionOverviewSection, {
      props: {
        institution: makeInstitution(),
        overview: makeOverview({
          activity_status: {
            ...makeOverview().activity_status,
            status: 'overdue',
            requires_action: true,
            priority: 50,
            effective_days_since_activity: 35,
            progress_percentage: 117,
          },
        }),
      },
      global: { stubs },
    });

    expect(wrapper.find('[data-testid="institution-activity"]').exists()).toBe(false);
    expect(wrapper.text()).not.toContain('action_window.report.title');
  });

  it('shows a framed empty state for meetings and offers recording only when permitted', async () => {
    const reader = mount(InstitutionOverviewSection, {
      props: { institution: makeInstitution(), overview: makeOverview(), canRecordMeeting: false },
      global: { stubs },
    });

    expect(reader.get('[data-testid="institution-meetings-empty"]').text()).toContain(
      'entity_actions.none:meeting',
    );
    expect(reader.get('[data-testid="institution-meetings-empty"]').text()).toContain(
      'meetings.institution.empty_description',
    );
    expect(reader.find('[data-slot="institution-recent-meetings"]').exists()).toBe(false);
    expect(reader.find('[data-testid="institution-meetings-empty"] button').exists()).toBe(false);

    const recorder = mount(InstitutionOverviewSection, {
      props: { institution: makeInstitution(), overview: makeOverview(), canRecordMeeting: true },
      global: { stubs },
    });
    const recordBtn = recorder.get('[data-testid="institution-meetings-empty"] button');
    expect(recordBtn.text()).toContain('Fiksuoti posėdį');
    await recordBtn.trigger('click');
    expect(recorder.emitted('record-meeting')).toHaveLength(1);
  });

  it('passes canCreateDuty to InstitutionDutiesSection', () => {
    const wrapper = mount(InstitutionOverviewSection, {
      props: {
        institution: makeInstitution(),
        overview: makeOverview(),
        duties: [],
        canCreateDuty: true,
      },
      global: { stubs },
    });

    expect(wrapper.get('[data-testid="duties"]').attributes('data-can-create')).toBe('true');
  });

  it('puts the duties before the meetings', () => {
    const wrapper = mount(InstitutionOverviewSection, {
      props: { institution: makeInstitution(), overview: makeOverview(), duties: [] },
      global: { stubs },
    });

    const html = wrapper.html();
    expect(html.indexOf('data-testid="duties"')).toBeGreaterThan(-1);
    expect(html.indexOf('data-testid="duties"')).toBeLessThan(
      html.indexOf('Paskutiniai posėdžiai'),
    );
  });

  it('links to all meetings once there are some', async () => {
    const wrapper = mount(InstitutionOverviewSection, {
      props: {
        institution: makeInstitution(),
        overview: makeOverview({
          recentMeetings: [{ id: 'm1', start_time: '2025-11-01T10:00:00.000Z', title: 'Posėdis' }],
        }),
        meetingsTab: true,
      },
      global: { stubs },
    });

    await wrapper
      .findAll('button')
      .find((b) => b.text().includes('entity_actions.all:meeting'))!
      .trigger('click');

    expect(wrapper.emitted('navigate-tab')?.[0]).toEqual(['meetings']);
  });

  it('shows the three newest meetings as cards', () => {
    const meeting = (id: string, start: string) => ({
      id,
      start_time: start,
      title: `${id} posėdis`,
    });
    const wrapper = mount(InstitutionOverviewSection, {
      props: {
        institution: makeInstitution(),
        overview: makeOverview({
          recentMeetings: [
            meeting('old', '2025-01-01T10:00:00.000Z'),
            meeting('newest', '2025-11-01T10:00:00.000Z'),
            meeting('middle', '2025-06-01T10:00:00.000Z'),
            meeting('older', '2025-03-01T10:00:00.000Z'),
          ],
        }),
      },
      global: { stubs },
    });

    const cards = wrapper.findAll('[data-slot="meeting-card"]');
    expect(cards.map((card) => card.text().match(/([a-z]+) posėdis/)?.[1])).toEqual([
      'newest',
      'middle',
      'older',
    ]);
  });

  it('shows the duties only when the page hands them to the overview', () => {
    const duties = [{ id: 'd1', name: 'Pirmininkas', current_users: [] }];
    const without = mount(InstitutionOverviewSection, {
      props: { institution: makeInstitution(), overview: makeOverview() },
      global: { stubs },
    });
    const withDuties = mount(InstitutionOverviewSection, {
      props: { institution: makeInstitution(), overview: makeOverview(), duties },
      global: { stubs },
    });

    expect(without.find('[data-testid="duties"]').exists()).toBe(false);
    expect(withDuties.get('[data-testid="duties"]').text()).toBe('1');
  });

  it('shows current-term secretaries without repeating coordinators from the key facts', () => {
    // A secretary need not hold a duty here, so they must never read as a member (O22).
    const wrapper = mount(InstitutionOverviewSection, {
      props: {
        institution: makeInstitution({
          managers: [{ id: 'u2', name: 'Jonas', email: null, profile_photo_path: null }],
          secretaries: [{ id: 'u1', name: 'Rūta', email: null, profile_photo_path: null }],
        }),
        overview: makeOverview(),
      },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('secretaries.label');
    expect(wrapper.text()).not.toContain('Koordinatoriai');
    // Named and reachable, as the coordinators are on the representation overview.
    expect(wrapper.get('[data-slot="people-contact-list"]').text()).toContain('Rūta');
  });
});

describe('InstitutionOverviewSection — non-public meetings', () => {
  it('tells a reader without access that the meetings exist but are not public', () => {
    const wrapper = mount(InstitutionOverviewSection, {
      props: { institution: makeInstitution(), overview: makeOverview({ meetings_hidden: true }) },
      global: { stubs },
    });

    expect(wrapper.find('[data-testid="institution-meetings-hidden"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Posėdžiai nėra vieši');
  });

  it('keeps the plain empty state when there simply are no meetings', () => {
    const wrapper = mount(InstitutionOverviewSection, {
      props: { institution: makeInstitution(), overview: makeOverview() },
      global: { stubs },
    });

    expect(wrapper.find('[data-testid="institution-meetings-hidden"]').exists()).toBe(false);
  });
});

it.each([true, false])(
  'keeps the meeting summary to three cards with upcoming=%s',
  (hasUpcoming) => {
    const meeting = (id: string, start_time: string) => ({ id, title: id, start_time });
    const wrapper = mount(InstitutionOverviewSection, {
      props: {
        institution: makeInstitution(),
        meetingsTab: true,
        overview: makeOverview({
          recentMeetings: [
            meeting('past1', '2025-11-03'),
            meeting('past2', '2025-11-02'),
            meeting('past3', '2025-11-01'),
          ],
        }),
        upcomingMeeting: hasUpcoming ? meeting('next', '2999-01-01') : null,
      },
      global: { stubs },
    });
    const cards = wrapper.findAll('[data-slot="meeting-card"]');
    expect(cards).toHaveLength(3);
    expect(cards[0]!.text()).toContain(hasUpcoming ? 'next' : 'past1');
    expect(wrapper.text().includes('past3')).toBe(!hasUpcoming);
  },
);
