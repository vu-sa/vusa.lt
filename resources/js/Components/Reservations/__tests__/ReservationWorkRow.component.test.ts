import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import { reservations } from '../reservationStoryFixtures';
import ReservationWorkRow from '../ReservationWorkRow.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const open = vi.fn();
const PhotoLightbox = {
  name: 'PhotoLightbox',
  props: ['images'],
  setup: (_: unknown, { expose }: { expose: (api: object) => void }) => expose({ open }),
  template: '<i />',
};
const render = (reservation: typeof reservations.manyItems) =>
  mount(ReservationWorkRow, {
    props: { reservation },
    global: { stubs: { ...commonStubs, PhotoLightbox } },
  });

describe('ReservationWorkRow', () => {
  it('opens the pressed photo of the stack in the lightbox', async () => {
    const wrapper = render(reservations.manyItems);
    const thumbs = wrapper.findAll('[data-photo]');
    expect(thumbs.length).toBeGreaterThan(1);

    await thumbs[1]!.trigger('click');

    expect(open).toHaveBeenCalledWith(1, expect.anything());
  });

  it('has nothing to open without photos', () => {
    const { resources, ...rest } = reservations.manyItems;
    const wrapper = render({
      ...rest,
      resources: resources.map((resource) => ({ ...resource, image_url: null })),
    });

    expect(wrapper.find('[data-testid="open-photo"]').exists()).toBe(false);
  });
});
