import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { nextTick, ref } from 'vue';

import type { DocumentSearchResult } from '@/Search/core/types';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

import IndexDocument from '../IndexDocument.vue';

const abilityState = vi.hoisted(() => ({ allowed: true }));
const toggleFilter = vi.hoisted(() => vi.fn());
vi.mock('@/Composables/useRowAbilities', () => ({
  useRowAbilities: () => ({ can: () => abilityState.allowed, invalidate: vi.fn() }),
}));

const live = vi.hoisted(() => ({ send: [] as Array<(update: unknown) => void> }));
vi.mock('@/Plugins/inertiaLive', async () => {
  const { ref: vueRef } = await import('vue');

  return {
    liveUpdatesHeld: vueRef(false),
    onLiveUpdate: (listener: (update: unknown) => void) => {
      live.send.push(listener);

      return () => {};
    },
  };
});

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useAdminNavigation', () => ({
  useAdminNavigation: () => ({ activeWorkspace: ref(null) }),
}));
vi.mock('@/Composables/useCollectionSource', () => ({
  useTypesenseCollectionSource: () => ({
    filters: ref({}),
    facets: ref([{ field: 'content_type', values: [{ value: 'Protokolas', count: 3 }] }]),
    toggleFilter,
  }),
}));

function actionsFor(anonymousUrl: string | null, allowed = true): AdminRecordAction[] {
  abilityState.allowed = allowed;
  const wrapper = mount(IndexDocument, {
    props: {
      importantContentTypes: [],
      defaultTenantShortnames: [],
      titlesReadOnly: false,
      discovery: null,
      abilities: {
        create: false,
        update: allowed,
        updateTenantShortnames: ['MIF'],
        updateInstitutionIds: [],
      },
    },
    global: {
      stubs: {
        CollectionPage: { name: 'CollectionPage', props: ['rowActions'], template: '<div />' },
        ConfirmDialog: true,
      },
    },
  });
  const rowActions = wrapper.findComponent({ name: 'CollectionPage' }).props('rowActions') as (
    item: DocumentSearchResult,
  ) => AdminRecordAction[];
  const actions = rowActions({
    id: 'd1',
    title: 'Dokumentas',
    tenant_shortname: 'MIF',
    anonymous_url: anonymousUrl,
  } as DocumentSearchResult);
  wrapper.unmount();
  return actions;
}

describe('document collection actions', () => {
  it('opens SharePoint when a permitted document has no public URL', () => {
    expect(actionsFor(null)).toEqual([
      expect.objectContaining({
        key: 'sharepoint',
        role: 'open',
        primary: true,
        external: true,
        href: route('documents.edit', 'd1'),
      }),
      expect.objectContaining({ key: 'refresh' }),
      expect.objectContaining({ key: 'hide' }),
    ]);
  });

  it('keeps the file in the menu beside the SharePoint editor', () => {
    const actions = actionsFor('https://example.com/file');

    expect(actions[0]).toMatchObject({ key: 'sharepoint', role: 'open', primary: true });
    expect(actions[1]).toMatchObject({
      key: 'open',
      menuOnly: true,
      external: true,
      href: 'https://example.com/file',
    });
    expect(actions[2]).toMatchObject({ key: 'refresh' });
  });

  it('filters by the document type itself, which is what the settings list', () => {
    const wrapper = mount(IndexDocument, {
      props: {
        importantContentTypes: ['Protokolas'],
        defaultTenantShortnames: [],
        titlesReadOnly: false,
        discovery: null,
        abilities: {
          create: false,
          update: false,
          updateTenantShortnames: [],
          updateInstitutionIds: [],
        },
      },
      global: {
        stubs: {
          CollectionPage: {
            name: 'CollectionPage',
            props: ['quickFilters'],
            emits: ['quickFilter'],
            template: '<div />',
          },
          ConfirmDialog: true,
        },
      },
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

describe('SharePoint check', () => {
  it('spins until the check reports back, even when it failed and the last run did not change', async () => {
    const wrapper = mount(IndexDocument, {
      props: {
        importantContentTypes: [],
        defaultTenantShortnames: [],
        titlesReadOnly: false,
        discovery: { lastRunAt: null, counts: { pending: 1, removed: 0 } },
        abilities: {
          create: true,
          update: true,
          updateTenantShortnames: [],
          updateInstitutionIds: [],
        },
      },
      global: {
        stubs: {
          DocumentFolderBrowser: { template: '<div><slot name="actions" /></div>' },
          FilePicker: true,
          ConfirmDialog: true,
        },
      },
    });
    const button = wrapper.get('button');
    await button.trigger('click');
    expect(button.attributes('disabled')).toBeDefined();

    live.send.forEach((send) =>
      send({ channel: 'document-discovery', actor: null, at: '2026-12-26T10:00:00+02:00' }),
    );
    await nextTick();
    expect(button.attributes('disabled')).toBeUndefined();
    wrapper.unmount();
  });
});
