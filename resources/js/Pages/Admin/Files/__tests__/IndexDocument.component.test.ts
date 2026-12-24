import { mount } from '@vue/test-utils';
import { ref } from 'vue';
import { describe, expect, it, vi } from 'vitest';

import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import type { DocumentSearchResult } from '@/Search/core/types';

import IndexDocument from '../IndexDocument.vue';

const abilityState = vi.hoisted(() => ({ allowed: true }));
const toggleFilter = vi.hoisted(() => vi.fn());
vi.mock('@/Composables/useRowAbilities', () => ({ useRowAbilities: () => ({ can: () => abilityState.allowed, invalidate: vi.fn() }) }));

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useAdminNavigation', () => ({ useAdminNavigation: () => ({ activeWorkspace: ref(null) }) }));
vi.mock('@/Composables/useCollectionSource', () => ({
  useTypesenseCollectionSource: () => ({ filters: ref({}), facets: ref([{ field: 'content_type', values: [{ value: 'Protokolas', count: 3 }] }]), toggleFilter }),
}));

function actionsFor(anonymousUrl: string | null, allowed = true): AdminRecordAction[] {
  abilityState.allowed = allowed;
  const wrapper = mount(IndexDocument, {
    props: {
      importantContentTypes: [],
      defaultTenantShortnames: [],
      discovery: null,
      abilities: { create: false, update: allowed, updateTenantShortnames: ['MIF'], updateInstitutionIds: [] },
    },
    global: { stubs: {
      CollectionPage: { name: 'CollectionPage', props: ['rowActions'], template: '<div />' },
      ConfirmDialog: true,
    } },
  });
  const rowActions = wrapper.findComponent({ name: 'CollectionPage' }).props('rowActions') as (item: DocumentSearchResult) => AdminRecordAction[];
  const actions = rowActions({ id: 'd1', title: 'Dokumentas', tenant_shortname: 'MIF', anonymous_url: anonymousUrl } as DocumentSearchResult);
  wrapper.unmount();
  return actions;
}

describe('document collection actions', () => {
  it('labels editing when a permitted document has no public URL', () => {
    expect(actionsFor(null)).toEqual([
      expect.objectContaining({ key: 'edit', role: 'edit', primary: true, href: route('documents.edit', 'd1') }),
      expect.objectContaining({ key: 'refresh' }),
      expect.objectContaining({ key: 'hide' }),
    ]);
  });

  it('keeps the file in the menu beside the SharePoint editor', () => {
    const actions = actionsFor('https://example.com/file');

    expect(actions[0]).toMatchObject({ key: 'edit', role: 'edit', primary: true });
    expect(actions[1]).toMatchObject({ key: 'open', menuOnly: true, external: true, href: 'https://example.com/file' });
    expect(actions[2]).toMatchObject({ key: 'refresh' });
  });

  it('filters by the document type itself, which is what the settings list', () => {
    const wrapper = mount(IndexDocument, {
      props: {
        importantContentTypes: ['Protokolas'],
        defaultTenantShortnames: [],
        discovery: null,
        abilities: { create: false, update: false, updateTenantShortnames: [], updateInstitutionIds: [] },
      },
      global: { stubs: { CollectionPage: { name: 'CollectionPage', props: ['quickFilters'], emits: ['quickFilter'], template: '<div />' }, ConfirmDialog: true } },
    });
    const page = wrapper.findComponent({ name: 'CollectionPage' });
    expect(page.props('quickFilters')[0].label).toContain('3');
    page.vm.$emit('quickFilter', 'ct_Protokolas');
    expect(toggleFilter).toHaveBeenCalledWith('content_type', 'Protokolas');
    wrapper.unmount();
  });

  it('offers only the external file to read-only users', () => {
    expect(actionsFor('https://example.com/file', false)).toEqual([
      expect.objectContaining({ key: 'open', role: 'open', primary: true, external: true }),
    ]);
    expect(actionsFor(null, false)).toEqual([]);
  });
});
