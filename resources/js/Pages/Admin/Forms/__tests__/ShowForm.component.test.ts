import { defineComponent, h } from 'vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

import ShowForm from '@/Pages/Admin/Forms/ShowForm.vue';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => ({
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, default: '' } },
    render() {
      return h('a', { 'href': this.href, 'data-inertia-link': 'true' }, this.$slots.default?.());
    },
  }),
  router: { delete: vi.fn(), get: vi.fn(), post: vi.fn(), push: vi.fn() },
  usePage: () => ({
    props: {
      app: { locale: 'lt' },
      tenants: [{ id: 1, shortname: 'VU SA MIF', fullname: 'VU SA Matematikos ir informatikos fakultete' }],
    },
  }),
}));

describe('ShowForm', () => {
  it('renders the public form fact as a new-tab external link with an external icon', () => {
    const wrapper = mount(ShowForm, {
      props: {
        form: {
          id: '01jh3wwesm90jdnpb293mtg87r',
          name: { lt: 'Narių registracija', en: 'Member registration' },
          description: null,
          path: 'nariai',
          tenant_id: 1,
          tenant: { id: 1, shortname: 'VU SA MIF' },
          form_fields: [],
        } as unknown as App.Entities.Form,
        registrations: [],
        exportUrl: null,
        publicUrl: 'https://www.vusa.lt/registracija/nariai',
        can: { update: true, export: false },
      },
      global: {
        stubs: {
          ...commonStubs,
          RecordActivity: true,
          SimpleDataTable: true,
        },
      },
    });

    const link = wrapper.get('[data-fact="public"] a');
    expect(link.attributes('href')).toBe('https://www.vusa.lt/registracija/nariai');
    expect(link.attributes('data-inertia-link')).toBeUndefined();
    expect(link.attributes('target')).toBe('_blank');
    expect(link.attributes('rel')).toBe('noopener noreferrer');
    expect(link.find('[data-slot="external-link-icon"]').exists()).toBe(true);
  });
});
