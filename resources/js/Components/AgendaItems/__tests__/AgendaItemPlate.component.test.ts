import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import AgendaItemPlate from '@/Components/AgendaItems/AgendaItemPlate.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

beforeEach(() => {
  vi.clearAllMocks();
  stubGlobal(
    'route',
    (name?: string, params?: Record<string, string>) =>
      `/mocked/${name}${params ? `?${new URLSearchParams(params).toString()}` : ''}`,
  );
});

const siblings = [
  { id: 'item-1', order: 1, title: 'Darbotvarkės tvirtinimas', missing: null },
  { id: 'item-2', order: 2, title: 'Dėl studijų programos', missing: null },
  {
    id: 'item-3',
    order: 3,
    title: 'Kiti klausimai',
    missing: {
      type: 'agenda_item_type_missing' as const,
      agenda_item_id: 'item-3',
      title: 'Kiti klausimai',
      position: 3,
    },
  },
];

const createWrapper = (props: Record<string, unknown> = {}) =>
  mount(AgendaItemPlate, {
    props: {
      position: 2,
      siblings,
      currentId: 'item-2',
      ...props,
    },
    global: {
      stubs: {
        ...commonStubs,
        Popover: { template: '<div><slot /></div>' },
        PopoverTrigger: { template: '<div><slot /></div>' },
        PopoverContent: { template: '<div><slot /></div>' },
      },
    },
  });

describe('AgendaItemPlate', () => {
  it('shows X / Y, links both neighbours with title tooltips, and jumps from the sibling popover', async () => {
    const wrapper = createWrapper();

    expect(wrapper.get('[data-testid="agenda-item-position"]').text()).toBe('2/ 3');

    const previous = wrapper.get('[data-step="previous"]');
    const next = wrapper.get('[data-step="next"]');
    expect(previous.attributes('href')).toBe('/mocked/agendaItems.show?agendaItem=item-1');
    expect(previous.get('.sr-only').text()).toBe(
      'meetings.item.previous_item: 1. Darbotvarkės tvirtinimas',
    );
    expect(next.attributes('href')).toBe('/mocked/agendaItems.show?agendaItem=item-3');
    expect(next.get('.sr-only').text()).toBe('meetings.item.next_item: 3. Kiti klausimai');
    expect(wrapper.findAll('.tooltip-content')).toHaveLength(2);

    await wrapper.get('[data-testid="agenda-item-position"]').trigger('click');
    const siblingButtons = wrapper.findAll('ol button');
    expect(siblingButtons).toHaveLength(3);
    await siblingButtons[2]!.trigger('click');
    expect(router.visit).toHaveBeenCalledWith('/mocked/agendaItems.show?agendaItem=item-3');
  });

  it('keeps an empty slot at the start of the agenda so arrows never swap', () => {
    const wrapper = createWrapper({ position: 1, currentId: 'item-1' });

    expect(wrapper.find('[data-step="previous"]').exists()).toBe(false);
    expect(wrapper.findAll('[data-step]')).toHaveLength(1);
    expect(wrapper.get('[role="group"]').element.children).toHaveLength(2);
    expect(
      wrapper.get('[role="group"]').element.lastElementChild?.querySelector('[data-step="next"]'),
    ).not.toBeNull();
  });

  it('renders a plain position plate without navigation when it is the only item', () => {
    const wrapper = createWrapper({ position: 1, currentId: 'item-1', siblings: [siblings[0]!] });

    expect(wrapper.get('[data-testid="agenda-item-position"]').text()).toBe('1');
    expect(wrapper.find('[role="group"]').exists()).toBe(false);
    expect(wrapper.find('ol').exists()).toBe(false);
  });

  it('shows the start time under the clock and draws the span visually on the dial', () => {
    const shortSpan = createWrapper({ startTime: '13:30:00', endTime: '14:00:00' });
    const shortTime = shortSpan.get('[data-slot="agenda-item-plate-time"]');
    expect(shortTime.attributes('title')).toBe('13:30–14:00');
    expect(shortTime.get('.sr-only').text()).toBe('–14:00');
    expect(shortTime.text()).toBe('13:30–14:00');
    expect(shortSpan.find('[data-span="minutes"]').exists()).toBe(true);

    const longSpan = createWrapper({ startTime: '13:00', endTime: '15:00' });
    expect(longSpan.get('[data-slot="agenda-item-plate-time"]').attributes('title')).toBe(
      '13:00–15:00',
    );
    expect(longSpan.find('[data-span="hours"]').exists()).toBe(true);

    const single = createWrapper({ startTime: '13:30', endTime: null });
    expect(single.get('[data-slot="agenda-item-plate-time"]').text()).toBe('13:30');
    expect(single.find('[data-slot="agenda-item-plate-time"] .sr-only').exists()).toBe(false);
    expect(single.find('[data-span]').exists()).toBe(false);
  });
});
