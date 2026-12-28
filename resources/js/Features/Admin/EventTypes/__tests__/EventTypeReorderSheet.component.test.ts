import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import EventTypeReorderSheet from '@/Features/Admin/EventTypes/EventTypeReorderSheet.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => {
  vi.clearAllMocks();
  stubGlobal('route', (name: string) => `/mocked-route/${name}`);
});

const SheetFormStub = {
  props: ['open', 'title', 'disabled', 'dirty', 'saveLabel'],
  emits: ['submit', 'update:open'],
  template:
    '<section v-if="open"><h1>{{ title }}</h1><slot /><button type="button" data-testid="save-order" :disabled="disabled" @click="$emit(\'submit\')">{{ saveLabel }}</button></section>',
};

interface PostOptions {
  onSuccess?: (page: { props: { flash?: { error?: string } } }) => void;
  onError?: (errors: Record<string, string>) => void;
}

const mountSheet = () =>
  mount(EventTypeReorderSheet, {
    props: {
      open: true,
      eventTypes: [
        { id: 10, name: { lt: 'Mokymai', en: 'Trainings' }, is_active: true, sort_order: 0 },
        { id: 20, name: { lt: 'Posėdžiai', en: 'Meetings' }, is_active: true, sort_order: 1 },
      ],
    },
    global: {
      stubs: {
        SheetForm: SheetFormStub,
      },
    },
  });

const moveFirstDownAndSave = async (wrapper: ReturnType<typeof mount>): Promise<PostOptions> => {
  await wrapper.get('[data-key="10"] button[aria-label="Perkelti žemiau"]').trigger('click');
  await wrapper.get('[data-testid="save-order"]').trigger('click');

  return vi.mocked(router.post).mock.calls[0]?.[2] as PostOptions;
};

describe('EventTypeReorderSheet.vue', () => {
  it('reorders event types via arrow buttons and submits the ids in their new order', async () => {
    const wrapper = mountSheet();

    expect(wrapper.get('[data-testid="save-order"]').attributes('disabled')).toBeDefined();

    await wrapper.get('[data-key="10"] button[aria-label="Perkelti žemiau"]').trigger('click');
    expect(wrapper.get('[data-testid="save-order"]').attributes('disabled')).toBeUndefined();

    await wrapper.get('[data-testid="save-order"]').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      '/mocked-route/eventTypes.reorder',
      { ids: [20, 10] },
      expect.objectContaining({ preserveScroll: true }),
    );

    const options = vi.mocked(router.post).mock.calls[0]?.[2] as PostOptions;
    options.onSuccess?.({ props: {} });
    expect(wrapper.emitted('saved')).toHaveLength(1);
    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false]);
    wrapper.unmount();
  });

  it('stays open with the message when the list went stale', async () => {
    const wrapper = mountSheet();
    const options = await moveFirstDownAndSave(wrapper);

    options.onError?.({ ids: 'Renginių tipų sąrašas pasikeitė.' });
    await wrapper.vm.$nextTick();

    expect(wrapper.get('[data-slot="event-types-reorder-error"]').text()).toBe(
      'Renginių tipų sąrašas pasikeitė.',
    );
    expect(wrapper.emitted('update:open')).toBeUndefined();
    expect(wrapper.emitted('saved')).toBeUndefined();
    wrapper.unmount();
  });

  it('stays open when the save is refused with an error flash', async () => {
    const wrapper = mountSheet();
    const options = await moveFirstDownAndSave(wrapper);

    options.onSuccess?.({ props: { flash: { error: 'Neturi teisių.' } } });

    expect(wrapper.emitted('update:open')).toBeUndefined();
    expect(wrapper.emitted('saved')).toBeUndefined();
    wrapper.unmount();
  });
});
