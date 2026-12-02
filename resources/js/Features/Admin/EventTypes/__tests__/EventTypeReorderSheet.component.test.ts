import { mount } from '@vue/test-utils';
import { router } from '@inertiajs/vue3';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import EventTypeReorderSheet from '@/Features/Admin/EventTypes/EventTypeReorderSheet.vue';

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
  template: '<section v-if="open"><h1>{{ title }}</h1><slot /><button type="button" data-testid="save-order" :disabled="disabled" @click="$emit(\'submit\')">{{ saveLabel }}</button></section>',
};

describe('EventTypeReorderSheet.vue', () => {
  it('reorders event types via arrow buttons and submits the new sort_order sequence', async () => {
    const wrapper = mount(EventTypeReorderSheet, {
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

    expect(wrapper.get('[data-testid="save-order"]').attributes('disabled')).toBeDefined();

    await wrapper.get('[data-key="10"] button[aria-label="Perkelti žemiau"]').trigger('click');
    expect(wrapper.get('[data-testid="save-order"]').attributes('disabled')).toBeUndefined();

    await wrapper.get('[data-testid="save-order"]').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      '/mocked-route/eventTypes.reorder',
      {
        event_types: [
          { id: 20, sort_order: 0 },
          { id: 10, sort_order: 1 },
        ],
      },
      expect.objectContaining({ preserveScroll: true }),
    );

    const options = vi.mocked(router.post).mock.calls[0]?.[2] as { onSuccess?: () => void };
    options.onSuccess?.();
    expect(wrapper.emitted('saved')).toHaveLength(1);
    wrapper.unmount();
  });
});
