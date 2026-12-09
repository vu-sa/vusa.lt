import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vitest';

import type { RepAttentionReason } from '@/Features/Admin/Representatives/types';
import { commonStubs } from '@/tests/stubs';

import ShowRepresentative from '../ShowRepresentative.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

it.each([
  { reason: 'essentials_not_started', showsAlert: false },
  { reason: 'institution_overdue', showsAlert: true },
] satisfies Array<{ reason: RepAttentionReason; showsAlert: boolean }>)('shows the record alert for $reason only when appropriate', ({ reason, showsAlert }) => {
  const wrapper = mount(ShowRepresentative, {
    props: {
      rep: {
        id: 'rep-1',
        name: 'Ona Onaitė',
        email: 'ona@vusa.lt',
        photo: null,
        termStart: null,
        incoming: false,
        activity: 'week',
        institutions: [],
        meetings: { held: 0, recorded: 0 },
        learning: { essentialDone: 0, essentialTotal: 3, allDone: 0, allTotal: 4 },
        attention: { reason, institution: null },
      },
      path: null,
      tasks: { tasks_count: 0, overdue_tasks_count: 0, due_soon_tasks_count: 0 },
      canViewMember: false,
    },
    global: {
      stubs: {
        ...commonStubs,
        UserAvatar: true,
        RecordPage: {
          props: ['facts'],
          template: `<main><slot name="alert" /><p data-testid="facts">{{ facts.map(f => f.key).join(',') }}</p></main>`,
        },
      },
    },
  });

  expect(wrapper.find('[data-slot="representative-attention-reason"]').exists()).toBe(showsAlert);
  expect(wrapper.get('[data-testid="facts"]').text()).not.toContain('essentials');
});
