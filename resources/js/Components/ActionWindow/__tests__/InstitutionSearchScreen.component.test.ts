import { mount } from '@vue/test-utils';
import { describe, it, expect, vi } from 'vite-plus/test';
import { defineComponent, h, ref, shallowRef } from 'vue';

import InstitutionSearchScreen from '@/Components/ActionWindow/screens/InstitutionSearchScreen.vue';
import {
  createActionWindowProvider,
  type ActionWindowContext,
} from '@/Composables/useActionWindow';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const institutionSearch = ref({
  enabled: true,
  tenant_ids: [16, 17],
  internal_type_ids: [] as number[],
  external_type_ids: [] as number[],
});

vi.mock('@/Composables/useActionWindowData', () => ({
  useActionWindowData: () => ({
    institutions: ref([]),
    meetings: ref([]),
    institutionSearch,
    isLoading: ref(false),
    error: ref(null),
    load: vi.fn(),
  }),
  invalidateActionWindowData: vi.fn(),
}));

const searchOptions = vi.fn();
const results = shallowRef<unknown[]>([]);

vi.mock('@/Search/admin/Composables/useAdminCollectionSearch', () => ({
  useAdminCollectionSearch: (options: unknown) => {
    searchOptions(options);

    return {
      query: ref(''),
      results,
      error: ref(null),
      isSearching: ref(false),
      isLoadingMore: ref(false),
      hasMoreResults: ref(false),
      search: vi.fn(),
      loadMore: vi.fn(),
    };
  },
}));

const mountScreen = (fromEvent = false) => {
  let window!: ActionWindowContext;

  const wrapper = mount(
    defineComponent({
      setup() {
        window = createActionWindowProvider();
        window.open({
          flow: 'meeting.create',
          calendarEvent: fromEvent
            ? { id: 5, title: 'Parlamento posėdis', date: '2026-11-03 18:00:00' }
            : undefined,
        });
        window.goTo('meeting.institution.search');
        return () => h(InstitutionSearchScreen);
      },
    }),
    { global: { stubs: { ...commonStubs } } },
  );

  return { wrapper, window };
};

describe('InstitutionSearchScreen.vue', () => {
  /**
   * The Typesense key already bounds what the caller may read; this filter narrows it
   * further to the tenants they may actually create a meeting for.
   */
  it('scopes the collection to the tenants the caller may create meetings for', () => {
    institutionSearch.value = {
      enabled: true,
      tenant_ids: [16, 17],
      internal_type_ids: [],
      external_type_ids: [],
    };
    results.value = [];
    mountScreen();

    expect(searchOptions).toHaveBeenCalledWith(
      expect.objectContaining({ collection: 'institutions', baseFilterBy: 'tenant_ids:[16,17]' }),
    );
  });

  it('sends no filter for an all-scope caller', () => {
    institutionSearch.value = {
      enabled: true,
      tenant_ids: [],
      internal_type_ids: [],
      external_type_ids: [],
    };
    results.value = [];
    mountScreen();

    expect(searchOptions).toHaveBeenLastCalledWith(
      expect.objectContaining({ baseFilterBy: undefined }),
    );
  });

  it('picking a result files the meeting under it and moves on', async () => {
    institutionSearch.value = {
      enabled: true,
      tenant_ids: [16],
      internal_type_ids: [],
      external_type_ids: [],
    };
    results.value = [{ id: 'inst-1', name_lt: 'VU SA MIF', tenant_shortname: 'MIF' }];

    const { wrapper, window } = mountScreen();
    await wrapper.findAll('[data-slot="action-choice-button"]')[0]!.trigger('click');

    expect(window.draft.institution).toEqual({ id: 'inst-1', name: 'VU SA MIF' });
    expect(window.draft.meeting.institution_id).toBe('inst-1');
    expect(window.current.value.id).toBe('meeting.type');
  });

  // Only VU SA's own bodies are announced in the calendar; an external type wins on a mix.
  it('narrows a meeting created from a calendar event to VU SA bodies', async () => {
    institutionSearch.value = {
      enabled: true,
      tenant_ids: [16],
      internal_type_ids: [1, 2],
      external_type_ids: [3],
    };
    results.value = [{ id: 'inst-1', name_lt: 'VU SA Parlamentas', tenant_shortname: 'VU SA' }];

    const { wrapper, window } = mountScreen(true);

    expect(searchOptions).toHaveBeenLastCalledWith(
      expect.objectContaining({
        baseFilterBy: 'tenant_ids:[16] && type_ids:[1,2] && type_ids:!=[3]',
      }),
    );

    await wrapper.findAll('[data-slot="action-choice-button"]')[0]!.trigger('click');
    expect(window.draft.institution).toEqual({
      id: 'inst-1',
      name: 'VU SA Parlamentas',
      isInternal: true,
    });
  });

  it('finds nothing from a calendar event when no type is a VU SA one', () => {
    institutionSearch.value = {
      enabled: true,
      tenant_ids: [],
      internal_type_ids: [],
      external_type_ids: [],
    };
    results.value = [];
    mountScreen(true);

    expect(searchOptions).toHaveBeenLastCalledWith(
      expect.objectContaining({ baseFilterBy: 'type_ids:[0]' }),
    );
  });
});
