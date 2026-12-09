import { mount } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach } from 'vitest';
import { router } from '@inertiajs/vue3';

import MyActivityRequests from '@/Components/Home/MyActivityRequests.vue';
import { commonStubs } from '@/tests/stubs';

import UserActivityRequestHistory from '../UserActivityRequestHistory.vue';
import ActivityRequestHistoryRow from '../ActivityRequestHistoryRow.vue';
import type { ActivityRequestHistoryItem } from '../InstitutionActivityRequestHistory.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
const { dismiss } = vi.hoisted(() => ({ dismiss: vi.fn() }));
vi.mock('@/Composables/useFeatureSpotlight', () => ({
  useFeatureSpotlight: () => ({ isDismissed: { value: false }, dismiss }),
}));

const request = (id: string, overrides: Partial<ActivityRequestHistoryItem> = {}): ActivityRequestHistoryItem => ({
  id,
  recipient: 'Ieva',
  requester: 'Greta',
  campaign_type: 'activity_confirmation',
  institution: { id: 'i1', name: 'Senatas', url: null },
  period_start: '2026-09-01',
  period_end: '2026-10-01',
  note: 'Ar vyko posėdis?',
  status: 'pending',
  answer: null,
  created_at: '2026-10-01T10:00:00Z',
  answered_at: null,
  resolved_at: null,
  resolution_source: null,
  resolved_by: null,
  expires_at: '2026-10-15T10:00:00Z',
  meetings: [],
  check_ins: [],
  answer_url: null,
  ...overrides,
});

beforeEach(() => vi.clearAllMocks());

describe('received activity requests', () => {
  it('appends each page once and resets when page one is refreshed', async () => {
    const wrapper = mount(UserActivityRequestHistory, {
      props: { history: { data: [request('first')], page: 1, next_page: 2 } },
      global: { stubs: commonStubs },
    });
    await wrapper.get('button').trigger('click');
    expect(router.reload).toHaveBeenCalledWith(expect.objectContaining({ only: ['activityRequests'], data: { activity_requests_page: 2 } }));
    await wrapper.setProps({ history: { data: [request('second')], page: 2, next_page: null } });
    expect(wrapper.findAll('[data-slot=activity-request-recipient]')).toHaveLength(2);
    await wrapper.setProps({ history: { data: [request('second')], page: 2, next_page: null } });
    expect(wrapper.findAll('[data-slot=activity-request-recipient]')).toHaveLength(2);
    await wrapper.setProps({ history: { data: [request('refreshed')], page: 1, next_page: null } });
    expect(wrapper.findAll('[data-slot=activity-request-recipient]')).toHaveLength(1);
  });

  it('shows an explanatory empty state', () => {
    const wrapper = mount(UserActivityRequestHistory, {
      props: { history: { data: [], page: 1, next_page: null } },
      global: { stubs: commonStubs },
    });
    expect(wrapper.find('[data-slot=empty-state]').exists()).toBe(true);
    expect(wrapper.find('button').exists()).toBe(false);
  });

  it('shows institution context and only provided answer and result links', async () => {
    const wrapper = mount(ActivityRequestHistoryRow, {
      props: { request: request('one', { answer_url: '/signed-answer', meetings: [{ id: 'm1', date: '2026-09-10', url: null }] }) },
      global: { stubs: commonStubs },
    });
    expect(wrapper.text()).toContain('Senatas');
    expect(wrapper.text()).toContain('Ar vyko posėdis?');
    expect(wrapper.findAll('a')).toHaveLength(1);
    await wrapper.get('a').trigger('click');
    expect(wrapper.emitted('answer')).toHaveLength(1);
    await wrapper.setProps({ request: request('one', { status: 'expired' }) });
    expect(wrapper.find('a').exists()).toBe(false);
    expect(wrapper.get('[data-slot=status-badge]').attributes('data-status-role')).toBe('neutral');
    expect(wrapper.get('[data-slot=activity-request-deadline]').text()).toContain('activity_requests.history.expired_at');
  });

  it.each(['met', 'not_met', 'not_mine', 'complete'])('shows the %s reply and answer time', (answer) => {
    const answered_at = '2026-10-05T10:00:00Z';
    const wrapper = mount(ActivityRequestHistoryRow, {
      props: { request: request('one', { status: 'answered', answer, answered_at, answer_url: '/stale-link' }) },
      global: { stubs: commonStubs },
    });
    const outcome = wrapper.get('[data-slot=activity-request-outcome]');
    expect(outcome.text()).toContain(`activity_requests.history.answers.${answer}`);
    expect(outcome.get('time').attributes('datetime')).toBe(answered_at);
    expect(wrapper.find('a').exists()).toBe(false);
  });

  it.each(['meeting', 'check_in', 'confirmed_period', 'task_completed', null])('shows a resolved request with source %s', (resolution_source) => {
    const resolved_at = '2026-10-05T10:00:00Z';
    const wrapper = mount(ActivityRequestHistoryRow, {
      props: { request: request('one', {
        status: 'resolved',
        resolved_at,
        resolution_source,
        institution: { id: 'old', name: null, url: null },
        requester: null,
        automatic: true,
        created_at: null,
      }) },
      global: { stubs: commonStubs },
    });
    const outcome = wrapper.get('[data-slot=activity-request-outcome]');
    expect(outcome.get('time').attributes('datetime')).toBe(resolved_at);
    if (resolution_source) {
      expect(outcome.text()).toContain(`activity_requests.resolution.${resolution_source}`);
    }
    else {
      expect(outcome.text()).not.toContain('activity_requests.resolution.');
    }
    expect(wrapper.text()).toContain('activity_requests.personal.unavailable_institution');
    expect(wrapper.text()).toContain('activity_requests.automatic');
  });

  it('shows dated evidence in order with links only for readable records', () => {
    const wrapper = mount(ActivityRequestHistoryRow, {
      props: { request: request('one', {
        status: 'resolved',
        resolved_at: '2026-10-05T10:00:00Z',
        meetings: [
          { id: 'private', date: '2026-09-18', url: null },
          { id: 'email', date: '2026-09-10', url: '/meetings/email', type: 'email', start_time: '2026-09-10T20:59:00Z' },
        ],
        check_ins: [
          { id: 'covered', start: '2026-09-01', end: '2026-10-01' },
          { id: 'additional', start: '2026-09-22', end: '2026-09-26' },
        ],
      }) },
      global: { stubs: commonStubs },
    });
    const results = wrapper.findAll('li');
    expect(results.map(result => result.text())).toEqual([
      'activity_requests.history.check_in_requested_period',
      'activity_requests.history.email_decision',
      'activity_requests.history.meeting',
      'activity_requests.history.check_in_period',
    ]);
    expect(wrapper.findAll('a').map(link => link.attributes('href'))).toEqual(['/meetings/email']);
    expect(wrapper.get('[data-slot=activity-request-outcome]').text()).toContain('activity_requests.resolution.meeting');
  });

  it('keeps the reporting period and answer time visible without repeating the sending time or full-period report', () => {
    const wrapper = mount(ActivityRequestHistoryRow, {
      props: { request: request('one', {
        status: 'answered',
        answer: 'not_met',
        answered_at: '2026-10-05T10:00:00Z',
        check_ins: [{ id: 'covered', start: '2026-09-01', end: '2026-10-01' }],
      }) },
      global: { stubs: commonStubs },
    });

    expect(wrapper.get('[data-slot=activity-request-period]').text()).toContain('activity_requests.campaigns.activity_confirmation');
    expect(wrapper.get('time').attributes('datetime')).toBe('2026-10-05T10:00:00Z');
    expect(wrapper.findAll('time')).toHaveLength(1);
    expect(wrapper.text()).not.toContain('activity_requests.history.check_in_requested_period');
  });

  it('hides the home section without requests and offers valid requests without a representation gate', async () => {
    const wrapper = mount(MyActivityRequests, {
      props: { requests: { total: 0, data: [] } },
      global: { stubs: commonStubs },
    });
    expect(wrapper.find('[data-slot=home-activity-requests]').exists()).toBe(false);
    await wrapper.setProps({ requests: { total: 4, data: [{
      id: 'one',
      institution_name: 'Senatas',
      campaign_type: 'activity_confirmation',
      period_start: '2026-09-01',
      period_end: null,
      expires_at: '2026-10-15T10:00:00Z',
      answer_url: '/signed-answer',
    }] } });
    expect(wrapper.findAll('li')).toHaveLength(1);
    const answer = wrapper.get('a[href="/signed-answer"]');
    await answer.trigger('click');
    expect(dismiss).toHaveBeenCalledOnce();
    const more = wrapper.findAll('a').find(link => link.attributes('href')?.includes('profile.activityRequests'));
    expect(more?.exists()).toBe(true);
    await more?.trigger('click');
    expect(dismiss).toHaveBeenCalledTimes(2);
  });

  it('shows incomplete meeting progress and ready-to-confirm cues on open missing-meetings requests', async () => {
    const home = mount(MyActivityRequests, {
      props: {
        requests: {
          total: 2,
          data: [
            { id: 'one', institution_name: 'Senatas', campaign_type: 'missing_meetings', period_start: '2026-09-01', period_end: '2026-10-01', expires_at: '2026-10-15T10:00:00Z', answer_url: '/a', incomplete_meetings_count: 2 },
            { id: 'two', institution_name: 'Taryba', campaign_type: 'missing_meetings', period_start: '2026-09-01', period_end: '2026-10-01', expires_at: '2026-10-15T10:00:00Z', answer_url: '/b', incomplete_meetings_count: 0 },
          ],
        },
      },
      global: { stubs: commonStubs },
    });
    const badges = home.findAll('[data-slot=home-activity-request-progress]').map(node => node.text());
    expect(badges).toEqual(['activity_requests.complete_locked_badge', 'activity_requests.ready_to_confirm']);

    const row = mount(ActivityRequestHistoryRow, {
      props: { request: request('one', { campaign_type: 'missing_meetings', incomplete_meetings_count: 0 }) },
      global: { stubs: commonStubs },
    });
    expect(row.get('[data-slot=activity-request-progress]').text()).toBe('activity_requests.ready_to_confirm');
  });
});
