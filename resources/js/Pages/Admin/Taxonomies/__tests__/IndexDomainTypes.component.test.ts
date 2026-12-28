import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import CollectionTitleBand from '@/Components/Collection/CollectionTitleBand.vue';
import type { CollectionSource } from '@/Composables/useCollectionSource';
import { createMockPage } from '@/tests/helpers/createMockPage';

import IndexDomainTypes from '../IndexDomainTypes.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

function render(typeKind: 'institutionType' | 'dutyType', canCreate: boolean) {
  const otherKind = typeKind === 'institutionType' ? 'dutyType' : 'institutionType';
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      auth: { can: { create: { [typeKind]: canCreate, [otherKind]: true } } },
    }),
  );

  return mount(IndexDomainTypes, {
    props: { typeKind, types: [], deletedCount: 0, abilities: { delete: false, restore: false } },
    global: {
      stubs: {
        CollectionPage: {
          name: 'CollectionPage',
          props: ['compact', 'source', 'title', 'createAction'],
          components: { CollectionTitleBand },
          template: '<CollectionTitleBand :title :create-action />',
        },
        CollectionConfirmAction: true,
      },
    },
  });
}

describe.each([
  ['institutionType', 'institutionTypes'],
  ['dutyType', 'dutyTypes'],
] as const)('%s collection creation', (typeKind, resource) => {
  beforeEach(() => {
    window.history.replaceState({}, '', '/');
  });

  it('links to its create form', () => {
    const wrapper = render(typeKind, true);
    const link = wrapper.get('[data-slot="collection-create-action"]');

    expect(link.attributes('href')).toBe(route(`${resource}.create`));
  });

  it('is a compact list without date sorting', () => {
    const wrapper = render(typeKind, true);
    const collection = wrapper.findComponent({ name: 'CollectionPage' });
    const source = collection.props('source') as CollectionSource<unknown>;

    expect(collection.props('compact')).toBe('');
    expect(
      source.sortOptions.value.some((option) => /^(created|updated)_at/.test(option.value)),
    ).toBe(false);
    wrapper.unmount();
  });

  it('hides creation without permission for this type', () => {
    expect(render(typeKind, false).find('a').exists()).toBe(false);
  });

  it('hides creation in the trash view', () => {
    window.history.replaceState({}, '', '/?showDeleted=true');

    expect(render(typeKind, true).find('a').exists()).toBe(false);
  });
});
