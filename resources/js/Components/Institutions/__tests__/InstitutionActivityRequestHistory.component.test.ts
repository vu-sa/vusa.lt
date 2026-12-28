import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, it, expect, vi } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import InstitutionActivityRequestHistory from '../InstitutionActivityRequestHistory.vue';
import type {
  ActivityRequestHistory,
  ActivityRequestHistoryItem,
} from '../InstitutionActivityRequestHistory.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const request = (
  overrides: Partial<ActivityRequestHistoryItem> = {},
): ActivityRequestHistoryItem => ({
  id: crypto.randomUUID(),
  recipient: 'Ieva Petraitytė',
  requester: 'Greta Urbonaitė',
  period_start: '2026-09-06',
  period_end: '2026-10-06',
  note: 'Ar vyko posėdis?',
  status: 'pending',
  answer: null,
  created_at: '2026-10-05T18:59:00Z',
  answered_at: null,
  resolved_at: null,
  resolution_source: null,
  resolved_by: null,
  expires_at: '2026-10-19T18:59:00Z',
  meetings: [],
  check_ins: [],
  ...overrides,
});

const batch = (
  id: string,
  requests: ActivityRequestHistoryItem[] = [request()],
): ActivityRequestHistory['data'][number] => ({
  id,
  campaigns: { activity_confirmation: requests },
});

const mountHistory = (history: ActivityRequestHistory) =>
  mount(InstitutionActivityRequestHistory, {
    props: { history },
    global: { stubs: commonStubs },
  });

describe('institution request history', () => {
  it('loads only the next history page and appends batches without duplicating them', async () => {
    const wrapper = mountHistory({ data: [batch('first')], next_page: 2 });
    await wrapper.find('button').trigger('click');
    expect(router.reload).toHaveBeenCalledWith(
      expect.objectContaining({ only: ['activityRequests'], data: { activity_requests_page: 2 } }),
    );
    await wrapper.setProps({ history: { data: [batch('second')], next_page: null } });
    expect(wrapper.findAll('[data-slot=activity-request-sending]')).toHaveLength(2);
    await wrapper.setProps({ history: { data: [batch('second')], next_page: null } });
    expect(wrapper.findAll('[data-slot=activity-request-sending]')).toHaveLength(2);
    expect(wrapper.find('button').exists()).toBe(false);
    await wrapper.setProps({ history: { data: [batch('refreshed')], next_page: 2 } });
    expect(wrapper.findAll('[data-slot=activity-request-sending]')).toHaveLength(1);
  });

  it('heads one sending with its shared note and lists each recipient with a status', () => {
    const wrapper = mountHistory({
      data: [
        batch('first', [
          request({ recipient: 'Ieva Petraitytė' }),
          request({
            recipient: 'Jonas Jonaitis',
            status: 'answered',
            answer: 'met',
            answered_at: '2026-10-06T08:00:00Z',
            meetings: [{ id: 'm1', date: '2026-10-01', url: '/mano/meetings/m1' }],
          }),
        ]),
      ],
      next_page: null,
    });

    expect(wrapper.findAll('blockquote')).toHaveLength(1);
    const recipients = wrapper.findAll('[data-slot=activity-request-recipient]');
    expect(recipients).toHaveLength(2);
    expect(recipients[0]?.find('[data-slot=status-badge]').attributes('data-status-role')).toBe(
      'attention',
    );
    expect(recipients[1]?.find('[data-slot=status-badge]').attributes('data-status-role')).toBe(
      'success',
    );
    expect(recipients[1]?.find('a').attributes('href')).toBe('/mano/meetings/m1');
  });

  it('shows shared sending details once while keeping exact periods and deadlines with the right recipients', () => {
    const { campaigns } = batch('first', [
      request({ recipient: 'Ieva' }),
      request({ recipient: 'Jonas' }),
      request({ recipient: 'Aistė', period_start: '2026-09-20', period_end: null }),
    ]);
    const wrapper = mountHistory({
      data: [
        {
          id: 'first',
          campaigns: {
            ...campaigns,
            missing_meetings: [request({ recipient: 'Rasa', status: 'expired' })],
          },
        },
      ],
      next_page: null,
    });

    expect(wrapper.findAll('[data-slot=activity-request-sending]')).toHaveLength(1);
    expect(wrapper.findAll('blockquote')).toHaveLength(1);
    expect(wrapper.findAll('h3').map((heading) => heading.text())).toEqual([
      'activity_requests.campaigns.activity_confirmation',
      'activity_requests.campaigns.missing_meetings',
    ]);
    const periods = wrapper.findAll('[data-slot=activity-request-period]');
    expect(periods).toHaveLength(3);
    expect(periods[1]?.text()).toContain('activity_requests.legacy_period');
    const groups = wrapper.findAll('[data-slot=collection-row-list]');
    expect(groups[0]?.findComponent({ name: 'UsersAvatarGroup' }).exists()).toBe(false);
    expect(groups[0]?.text()).toContain('Ieva');
    expect(groups[0]?.text()).toContain('Jonas');
    expect(groups[1]?.text()).toContain('Aistė');
    expect(wrapper.findAll('[data-slot=activity-request-deadline]')).toHaveLength(2);
  });

  it('keeps differing messages and deadlines on the recipient rows', () => {
    const wrapper = mountHistory({
      data: [
        batch('first', [
          request({ note: 'Pirma žinutė' }),
          request({ note: 'Antra žinutė', expires_at: '2026-10-20T18:59:00Z' }),
        ]),
      ],
      next_page: null,
    });

    const recipients = wrapper.findAll('[data-slot=activity-request-recipient]');
    expect(recipients.map((row) => row.get('blockquote').text())).toEqual([
      'Pirma žinutė',
      'Antra žinutė',
    ]);
    expect(
      recipients.map((row) =>
        row.get('[data-slot=activity-request-deadline] time').attributes('datetime'),
      ),
    ).toEqual(['2026-10-19T18:59:00Z', '2026-10-20T18:59:00Z']);
  });

  it('shows a shared automatic closure once and keeps individual replies with their authors', () => {
    const at = '2026-10-06T08:00:00Z';
    const closure = {
      status: 'resolved',
      resolved_at: at,
      resolution_source: 'task_completed',
    } as const;
    const reply = { status: 'answered', answer: 'complete', answered_at: at } as const;
    const wrapper = mountHistory({
      data: [
        batch('first', [
          request({ recipient: 'Ieva', ...closure }),
          request({ recipient: 'Jonas', ...closure }),
          request({ recipient: 'Aistė', ...reply }),
          request({ recipient: 'Rasa', ...reply }),
          request({ recipient: 'Tomas', ...closure, resolved_at: '2026-10-06T09:00:00Z' }),
        ]),
      ],
      next_page: null,
    });

    const rows = wrapper.findAll('[data-slot=activity-request-recipient]');
    expect(rows).toHaveLength(4);
    expect(rows[0]?.findComponent({ name: 'UsersAvatarGroup' }).exists()).toBe(false);
    expect(rows[0]?.text()).toContain('Ieva');
    expect(rows[0]?.text()).toContain('Jonas');
    expect(rows[0]?.findAll('[data-slot=avatar]')).toHaveLength(2);
    expect(rows[0]?.get('[data-slot=status-badge]').text()).toContain('activity_requests.resolved');
    expect(rows[0]?.get('[data-slot=activity-request-outcome]').text()).toContain(
      'activity_requests.resolution.task_completed',
    );
    expect(rows[0]?.findAll('time')).toHaveLength(1);
    expect(rows[1]?.text()).toContain('Aistė');
    expect(rows[2]?.text()).toContain('Rasa');
    expect(rows[3]?.text()).toContain('Tomas');
  });

  it('collapses shared recipients into an expandable avatar group at ten or more recipients', () => {
    const names = Array.from({ length: 10 }, (_, index) => `Atstovas ${index + 1}`);
    const wrapper = mountHistory({
      data: [
        batch(
          'first',
          names.map((recipient) => request({ recipient })),
        ),
      ],
      next_page: null,
    });

    const row = wrapper.get('[data-slot=activity-request-recipient]');
    expect(row.findComponent({ name: 'UsersAvatarGroup' }).props('users')).toHaveLength(10);
  });

  it('puts a no-meeting reply and the requests it closes in one outcome with recipient avatars', () => {
    const at = '2026-10-06T08:00:00Z';
    const checkIns = [{ id: 'report', start: '2026-09-06', end: '2026-10-06' }];
    const wrapper = mountHistory({
      data: [
        batch('first', [
          request({
            recipient: 'Ieva',
            status: 'answered',
            answer: 'not_met',
            answered_at: at,
            check_ins: checkIns,
          }),
          request({
            recipient: 'Jonas',
            status: 'resolved',
            resolution_source: 'check_in',
            resolved_at: at,
            check_ins: checkIns,
          }),
          request({
            recipient: 'Rasa',
            status: 'resolved',
            resolution_source: 'task_completed',
            resolved_at: at,
          }),
        ]),
      ],
      next_page: null,
    });

    const rows = wrapper.findAll('[data-slot=activity-request-recipient]');
    expect(rows).toHaveLength(2);
    const group = rows[0];
    expect(group?.text()).toContain('activity_requests.history.answers.not_met');
    expect(group?.get('[data-slot=activity-request-linked-closures]').text()).toContain('Jonas');
    expect(group?.findAll('[data-slot=avatar]')).toHaveLength(2);
    expect(group?.findAll('time')).toHaveLength(1);
    expect(group?.text()).not.toContain('activity_requests.history.check_in_requested_period');
    expect(rows[1]?.text()).toContain('activity_requests.resolution.task_completed');
  });

  it('names the colleague whose answer closed a recipient question', () => {
    const wrapper = mountHistory({
      data: [
        batch('first', [
          request({
            status: 'resolved',
            resolved_at: '2026-10-06T08:00:00Z',
            resolution_source: 'meeting',
            resolved_by: 'Jonas Jonaitis',
          }),
          request({
            status: 'resolved',
            resolved_at: '2026-10-06T08:00:00Z',
            resolution_source: 'meeting',
          }),
        ]),
      ],
      next_page: null,
    });

    const recipients = wrapper.findAll('[data-slot=activity-request-recipient]');
    expect(recipients[0]?.text()).toContain('activity_requests.history.resolved_by');
    expect(recipients[0]?.get('[data-slot=status-badge]').text()).toContain(
      'activity_requests.resolved',
    );
    expect(recipients[1]?.text()).not.toContain('activity_requests.history.resolved_by');
  });

  it('shows an empty state when no sendings exist', () => {
    const wrapper = mountHistory({ data: [], next_page: null });
    expect(wrapper.find('[data-slot=empty-state]').exists()).toBe(true);
    expect(wrapper.text()).toContain('activity_requests.history_empty');
  });

  it('keeps the status badge on the outcome row and puts a single-campaign shared deadline in the header', () => {
    const wrapper = mountHistory({
      data: [
        batch('first', [
          request({ recipient: 'Ieva', status: 'expired' }),
          request({ recipient: 'Jonas', status: 'expired' }),
        ]),
      ],
      next_page: null,
    });

    expect(wrapper.find('header [data-slot=status-badge]').exists()).toBe(false);
    expect(
      wrapper
        .get('[data-slot=activity-request-recipient] [data-slot=status-badge]')
        .attributes('data-status-role'),
    ).toBe('neutral');
    const deadline = wrapper.get('header [data-slot=activity-request-deadline]');
    expect(deadline.text()).toContain('activity_requests.history.expired_at');
    expect(wrapper.findAll('[data-slot=activity-request-deadline]')).toHaveLength(1);
  });
});
