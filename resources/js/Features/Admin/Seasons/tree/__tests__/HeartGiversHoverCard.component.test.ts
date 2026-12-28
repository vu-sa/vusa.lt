import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import HeartGiversHoverCard from '../ornament/HeartGiversHoverCard.vue';

// Reka's hover card only opens on real pointer timing; the stub lets the test open it directly.
const HoverCardStub = defineComponent({
  name: 'HoverCard',
  emits: ['update:open'],
  setup:
    (_, { slots }) =>
    () =>
      h('div', slots.default?.()),
});
const stubs = {
  HoverCard: HoverCardStub,
  HoverCardTrigger: { template: '<div><slot /></div>' },
  HoverCardContent: { template: '<div data-slot="heart-givers-card"><slot /></div>' },
};

const givers = (count: number) =>
  Array.from({ length: count }, (_, index) => ({
    id: `u${index}`,
    name: `Narys ${index}`,
    profile_photo_path: null,
  }));

const mountCard = (props: {
  hearts: number;
  load?: (id: string) => Promise<ReturnType<typeof givers>>;
}) =>
  mount(HeartGiversHoverCard, {
    props: { ornamentId: 'o1', ...props },
    slots: { default: '<button data-slot="timeline-heart">♥</button>' },
    global: { stubs },
  });

describe('HeartGiversHoverCard', () => {
  it('names who left hearts once the card opens, and follows a new heart while it is open', async () => {
    const load = vi.fn().mockResolvedValue(givers(2));
    const wrapper = mountCard({ hearts: 2, load });

    expect(load).not.toHaveBeenCalled();
    wrapper.findComponent(HoverCardStub).vm.$emit('update:open', true);
    await flushPromises();

    expect(load).toHaveBeenCalledWith('o1');
    expect(wrapper.get('[data-slot="heart-givers-names"]').text()).toBe('Narys 0, Narys 1');

    load.mockResolvedValue(givers(3));
    await wrapper.setProps({ hearts: 3 });
    await flushPromises();
    expect(wrapper.get('[data-slot="heart-givers-names"]').text()).toBe(
      'Narys 0, Narys 1, Narys 2',
    );
  });

  it('names at most eight and counts the rest', async () => {
    const wrapper = mountCard({ hearts: 11, load: vi.fn().mockResolvedValue(givers(11)) });

    wrapper.findComponent(HoverCardStub).vm.$emit('update:open', true);
    await flushPromises();

    expect(wrapper.get('[data-slot="heart-givers-names"]').text()).toBe(
      'season.tree.hearts_list_more',
    );
  });

  it('is only the button when there is nothing to show', () => {
    const wrapper = mountCard({ hearts: 0, load: vi.fn() });

    expect(wrapper.findComponent(HoverCardStub).exists()).toBe(false);
    expect(wrapper.find('[data-slot="timeline-heart"]').exists()).toBe(true);
  });
});
