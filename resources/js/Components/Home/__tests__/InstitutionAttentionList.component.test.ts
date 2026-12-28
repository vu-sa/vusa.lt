import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import { InstitutionScope } from '@/Types/enums';

import HomeInstitutionsSection from '../HomeInstitutionsSection.vue';
import type { InstitutionActivityInsight } from '../types';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const mountSection = (
  institutions: InstitutionActivityInsight[],
  props: { followedTotal?: number; requestsTotal?: number } = {},
) =>
  mount(HomeInstitutionsSection, {
    props: { institutions, ...props },
  });

describe('HomeInstitutionsSection & InstitutionAttentionList', () => {
  it('renders pending request rows with Answer action, pending count and optional Seki mark', () => {
    const wrapper = mountSection(
      [
        {
          id: 'inst-1',
          name: 'MIF taryba',
          governance_scope: InstitutionScope.University,
          is_active: true,
          can_record: false,
          is_followed: true,
          activity_request: {
            id: 'req-1',
            campaign_type: 'activity_confirmation',
            period_start: '2026-09-01',
            period_end: '2026-10-31',
            expires_at: '2026-11-15T12:00:00Z',
            answer_url: '/atsakymas/req-1',
            incomplete_meetings_count: null,
            pending_count: 3,
          },
        },
      ],
      { followedTotal: 2, requestsTotal: 3 },
    );

    const row = wrapper.get('[data-slot="institution-attention-row"]');
    expect(row.text()).toContain('MIF taryba');
    expect(row.find('[data-slot="institution-followed-mark"]').text()).toContain('Seki');
    expect(row.find('[data-slot="institution-pending-requests-count"]').exists()).toBe(true);
    const answerLink = row.get('[data-action="answer"]');
    expect(answerLink.element.tagName).toBe('A');
    expect(answerLink.attributes('href')).toBe('/atsakymas/req-1');
    expect(row.find('[data-action="record"]').exists()).toBe(false);

    expect(
      wrapper.get('[data-slot="home-institutions-followed-link"]').attributes('href'),
    ).toContain('institutions.index');
    expect(
      wrapper.get('[data-slot="home-institutions-requests-link"]').attributes('href'),
    ).toContain('profile.activityRequests');
  });

  it('shows incomplete meeting progress and ready-to-confirm cues on open missing-meetings requests', () => {
    const wrapper = mountSection(
      [
        {
          id: 'inst-1',
          name: 'Senatas',
          governance_scope: InstitutionScope.University,
          is_active: true,
          can_record: false,
          is_followed: false,
          activity_request: {
            id: 'req-1',
            campaign_type: 'missing_meetings',
            period_start: '2026-09-01',
            period_end: '2026-10-01',
            expires_at: '2026-10-15T10:00:00Z',
            answer_url: '/a',
            incomplete_meetings_count: 2,
            pending_count: 1,
          },
        },
        {
          id: 'inst-2',
          name: 'Taryba',
          governance_scope: InstitutionScope.University,
          is_active: true,
          can_record: false,
          is_followed: false,
          activity_request: {
            id: 'req-2',
            campaign_type: 'missing_meetings',
            period_start: '2026-09-01',
            period_end: '2026-10-01',
            expires_at: '2026-10-15T10:00:00Z',
            answer_url: '/b',
            incomplete_meetings_count: 0,
            pending_count: 1,
          },
        },
      ],
      { followedTotal: 0, requestsTotal: 2 },
    );

    expect(
      wrapper.findAll('[data-slot="home-activity-request-progress"]').map((node) => node.text()),
    ).toEqual(['activity_requests.complete_locked_badge', 'activity_requests.ready_to_confirm']);
    expect(
      wrapper.findAll('[data-action="answer"]').map((link) => link.attributes('href')),
    ).toEqual(['/a', '/b']);
    expect(
      wrapper.get('[data-slot="home-institutions-requests-link"]').attributes('href'),
    ).toContain('profile.activityRequests');
  });

  it('keeps the record action and Seki mark for an own followed institution, and hides the button for followed-only', async () => {
    const ownFollowed: InstitutionActivityInsight = {
      id: 'inst-2',
      name: 'Informatikos SPK',
      governance_scope: InstitutionScope.University,
      is_active: true,
      tracks_periodicity: true,
      can_record: true,
      is_followed: true,
      status: 'overdue',
      effective_days_since_activity: 45,
    };
    const followedOnly: InstitutionActivityInsight = {
      id: 'inst-3',
      name: 'VU Senatas',
      governance_scope: InstitutionScope.University,
      is_active: true,
      tracks_periodicity: true,
      can_record: false,
      is_followed: true,
      status: 'healthy',
      effective_days_since_activity: 10,
    };

    const wrapper = mountSection([ownFollowed, followedOnly], {
      followedTotal: 2,
      requestsTotal: 0,
    });
    const rows = wrapper.findAll('[data-slot="institution-attention-row"]');

    expect(rows[0]!.find('[data-slot="institution-followed-mark"]').exists()).toBe(true);
    expect(rows[0]!.find('[data-action="record"]').exists()).toBe(true);
    await rows[0]!.get('[data-action="record"]').trigger('click');
    expect(wrapper.emitted('record')?.[0]).toEqual([ownFollowed]);

    expect(rows[1]!.find('[data-slot="institution-followed-mark"]').exists()).toBe(true);
    expect(rows[1]!.find('[data-slot="status-text"]').exists()).toBe(true);
    expect(rows[1]!.find('[data-action="record"]').exists()).toBe(false);

    expect(wrapper.find('[data-slot="home-institutions-followed-link"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="home-institutions-requests-link"]').exists()).toBe(false);
  });
});
