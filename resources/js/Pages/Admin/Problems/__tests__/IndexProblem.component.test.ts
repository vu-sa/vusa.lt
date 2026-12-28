import { usePage } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

import type { CollectionColumn } from '@/Components/Collection/types';
import type { CollectionSource } from '@/Composables/useCollectionSource';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { resolveActionIcon, type AdminRecordAction } from '@/Types/AdminRecordAction';

import IndexProblem from '../IndexProblem.vue';

describe('problem collection guidance', () => {
  it('links internal support requests to the support request list', () => {
    const wrapper = mount(IndexProblem, {
      props: {
        data: [],
        meta: { total: 0, current_page: 1, per_page: 50, last_page: 1, from: 0, to: 0 },
        categories: [],
        institutions: [],
      },
      global: {
        stubs: {
          ...commonStubs,
          CollectionPage: { template: '<div><slot name="lead" /></div>' },
        },
      },
    });

    expect(wrapper.text()).toContain('problems.internal_support.guidance');
    expect(wrapper.get('a').text()).toBe('problems.internal_support.link');
    expect(wrapper.get('a').attributes('href')).toBe(route('mySupportRequests.index'));
  });

  it('hides optional dates and offers category and tenant filters without institutions', () => {
    const collection = {
      name: 'CollectionPage',
      props: ['columns', 'source', 'defaultView'],
      template: '<div />',
    };
    const wrapper = mount(IndexProblem, {
      props: {
        data: [],
        meta: { total: 0, current_page: 1, per_page: 50, last_page: 1, from: 0, to: 0 },
        categories: [],
        institutions: [],
      },
      global: { stubs: { ...commonStubs, CollectionPage: collection } },
    });
    const page = wrapper.findComponent(collection);
    expect(page.props('defaultView')).toBe('table');
    const columns = page.props('columns') as CollectionColumn[];
    expect(columns.slice(0, 2).map((column) => column.key)).toEqual(['title', 'tenant']);
    expect(columns.find((column) => column.key === 'occurred_at')?.defaultHidden).toBe(true);
    expect(columns.find((column) => column.key === 'resolved_at')?.defaultHidden).toBe(true);
    const source = page.props('source') as CollectionSource<unknown>;
    const fields = source.facets.value.map((facet) => facet.field);
    expect(fields).toContain('category');
    expect(fields).toContain('status');
    expect(fields).not.toContain('institution');
    wrapper.unmount();
  });

  it('opens the record first and keeps editing in the menu', () => {
    const collection = { name: 'CollectionPage', props: ['rowActions'], template: '<div />' };
    const wrapper = mount(IndexProblem, {
      props: {
        data: [],
        meta: { total: 0, current_page: 1, per_page: 50, last_page: 1, from: 0, to: 0 },
        categories: [],
        institutions: [],
      },
      global: { stubs: { ...commonStubs, CollectionPage: collection } },
    });
    const actions: AdminRecordAction[] = wrapper.findComponent(collection).props('rowActions')({
      id: 'p1',
      title: 'Problema',
      can_update: true,
    });

    expect(actions[0]).toMatchObject({
      key: 'open',
      primary: true,
      role: 'open',
      href: route('problems.show', 'p1'),
    });
    expect(resolveActionIcon(actions[0]!)).toBe(ArrowUpRight);
    expect(actions.find((action) => action.key === 'edit')).toMatchObject({
      role: 'edit',
      href: route('problems.edit', 'p1'),
    });
    wrapper.unmount();
  });

  it('uses per-row restore and forceDelete flags for trashed rows instead of global auth.can', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ auth: { can: { forceDelete: { problem: true } } } }),
    );

    try {
      const collection = { name: 'CollectionPage', props: ['rowActions'], template: '<div />' };
      const wrapper = mount(IndexProblem, {
        props: {
          data: [],
          meta: { total: 0, current_page: 1, per_page: 50, last_page: 1, from: 0, to: 0 },
          categories: [],
          institutions: [],
          showDeleted: true,
        },
        global: { stubs: { ...commonStubs, CollectionPage: collection } },
      });

      const getActions = wrapper.findComponent(collection).props('rowActions') as (
        row: Record<string, unknown>,
      ) => AdminRecordAction[];

      expect(
        getActions({ id: 'p1', title: 'P1', can_restore: true, can_force_delete: false }),
      ).toMatchObject([{ key: 'restore:p1:P1', primary: true }]);
      expect(
        getActions({ id: 'p2', title: 'P2', can_restore: false, can_force_delete: true }),
      ).toMatchObject([{ key: 'forceDelete:p2:P2', destructive: true }]);
      expect(
        getActions({ id: 'p3', title: 'P3', can_restore: true, can_force_delete: true }),
      ).toMatchObject([
        { key: 'restore:p3:P3', primary: false },
        { key: 'forceDelete:p3:P3', destructive: true },
      ]);
      expect(
        getActions({ id: 'p4', title: 'P4', can_restore: false, can_force_delete: false }),
      ).toEqual([]);
      wrapper.unmount();
    } finally {
      vi.mocked(usePage).mockImplementation(() => createMockPage());
    }
  });
});
