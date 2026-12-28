import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import DutyLineageTimeline from '../DutyLineageTimeline.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const render = (foldBlockedReason: string | null) =>
  mount(DutyLineageTimeline, {
    props: {
      canManage: true,
      events: [
        {
          kind: 'took_over',
          date: '2026-07-01',
          duties: [
            {
              id: 'd1',
              link_id: 7,
              name: 'Koordinatorius',
              is_active: false,
              institution_name: null,
              can_fold: true,
              fold_blocked_reason: foldBlockedReason,
            },
          ],
        },
      ],
    },
    global: { stubs: { InflectedDutyName: true } },
  });

describe('DutyLineageTimeline', () => {
  it('shows why a rename is not allowed next to the disabled button', async () => {
    const wrapper = render('Pasikeistų narių teisės.');
    const button = wrapper.get('[data-testid="lineage-fold"]');

    await button.trigger('click');

    expect(button.attributes('disabled')).toBeDefined();
    expect(wrapper.get(`#${button.attributes('aria-describedby')}`).text()).toBe(
      'Pasikeistų narių teisės.',
    );
    expect(wrapper.emitted('fold')).toBeUndefined();
  });

  it('offers an allowed rename', async () => {
    const wrapper = render(null);

    await wrapper.get('[data-testid="lineage-fold"]').trigger('click');

    expect(wrapper.emitted('fold')).toHaveLength(1);
    expect(wrapper.find('[data-testid="lineage-fold-blocked"]').exists()).toBe(false);
  });
});
