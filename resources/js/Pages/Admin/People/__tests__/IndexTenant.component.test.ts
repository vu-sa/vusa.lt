import { mount } from '@vue/test-utils';
import { trans as $t } from 'laravel-vue-i18n';
import { describe, expect, it, vi } from 'vite-plus/test';

import IndexTenant from '../IndexTenant.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const tenants = [
  {
    id: 7,
    fullname: 'VU SA MIF',
    shortname: 'MIF',
    alias: 'mif',
    type: 'padalinys',
    can: { update: true, delete: false },
    can_view_primary_institution: true,
    primary_institution: {
      id: '01INSTITUTION',
      name: 'Padalinio institucija',
      is_active: true,
      tenant: { id: 7, shortname: 'MIF' },
    },
  },
  {
    id: 9,
    fullname: 'VU SA MF',
    shortname: 'MF',
    alias: 'mf',
    type: 'padalinys',
    can: { update: true, delete: false },
    can_view_primary_institution: false,
    primary_institution: {
      id: '01PRIVATE',
      name: 'Uždara institucija',
      is_active: false,
      tenant: null,
    },
  },
  {
    id: 8,
    fullname: 'VU SA FF',
    shortname: 'FF',
    alias: 'ff',
    type: 'padalinys',
    can: { update: true, delete: false },
    primary_institution: null,
  },
];

describe('IndexTenant', () => {
  it.each(['row', 'cell'])(
    'shows the primary institution and empty label in the %s view',
    (view) => {
      const wrapper = mount(IndexTenant, {
        props: { tenants: tenants as never },
        global: {
          stubs: {
            CollectionPage: {
              props: ['columns', 'rowActions'],
              setup: () => ({ tenants, view }),
              template: `<main><div v-for="item in tenants" :key="item.id"><slot v-if="view === 'row'" name="row" :item="item" :actions="rowActions?.(item) ?? []" /><slot v-else name="cell" :item="item" :column="{ key: 'primary_institution' }" /></div></main>`,
            },
            ConfirmDialog: true,
            CollectionRowActions: true,
          },
        },
      });
      const link = wrapper.get('a[href*="institutions.show"]');
      expect(link.text()).toContain('Padalinio institucija');
      expect(link.attributes('target')).toBe('_blank');
      expect(wrapper.find('a[href*="01PRIVATE"]').exists()).toBe(false);
      expect(wrapper.text()).toContain('Uždara institucija');
      expect(wrapper.text()).toContain($t('forms.tenants.not_assigned'));
    },
  );
});
