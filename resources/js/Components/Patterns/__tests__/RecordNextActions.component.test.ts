import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

import RecordNextActions from '@/Components/Patterns/RecordNextActions.vue';
import { createOverviewStatusRegistry, OVERVIEW_STATUS_KEY } from '@/Components/Patterns/overviewStatus';
import { commonStubs } from '@/tests/stubs';

const mountActions = (props: Record<string, unknown>, registry = createOverviewStatusRegistry()) => mount(RecordNextActions, {
  props,
  global: { stubs: commonStubs, provide: { [OVERVIEW_STATUS_KEY as symbol]: registry } },
});

describe('RecordNextActions', () => {
  it('names a single addition instead of hiding it in a menu', async () => {
    const run = vi.fn();
    const wrapper = mountActions({ fill: [{ key: 'file', label: 'Pridėti failą', run }] });

    expect(wrapper.find('[data-testid="record-add-menu"]').exists()).toBe(false);
    await wrapper.get('[data-testid="record-fill-action-file"]').trigger('click');
    expect(run).toHaveBeenCalledOnce();
  });

  it('gathers several additions, registered ones included, behind one button', async () => {
    const registry = createOverviewStatusRegistry();
    const link = vi.fn();
    registry.set('problems', { title: 'Problemos', action: { label: 'Susieti problemą', run: link } });
    // A viewer who cannot fill the section registers it without an action.
    registry.set('files', { title: 'Failai' });
    const wrapper = mountActions({ fill: [{ key: 'time', label: 'Pridėti laiką', run: vi.fn() }] }, registry);

    expect(wrapper.get('[data-testid="record-add-menu"]').text()).toBe('Pridėti');
    expect(wrapper.findAll('[data-testid^="record-fill-action-"]')).toHaveLength(2);
    await wrapper.get('[data-testid="record-fill-action-problems"]').trigger('click');
    expect(link).toHaveBeenCalledOnce();
  });

  it('renders nothing when there is nothing to do', () => {
    expect(mountActions({}).findAll('button')).toHaveLength(0);
  });
});
