import { mount } from '@vue/test-utils';
import { trans } from 'laravel-vue-i18n';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import RegistrationPage from '@/Pages/Public/RegistrationPage.vue';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('laravel-vue-i18n', () => ({
  trans: vi.fn((key: string) => `translated:${key}`),
}));

const capturedBreadcrumbs: Array<{ label: string }> = [];
vi.mock('@/Composables/useBreadcrumbsUnified', () => ({
  BreadcrumbHelpers: {
    publicContent: (items: Array<{ label: string }>) => items,
    createBreadcrumbItem: (label: string) => ({ label }),
  },
  usePageBreadcrumbs: (factory: () => Array<{ label: string }>) => {
    capturedBreadcrumbs.splice(0, capturedBreadcrumbs.length, ...factory());
  },
}));

describe('RegistrationPage.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    capturedBreadcrumbs.length = 0;
  });

  it('shows the closing message instead of a closed form', () => {
    const wrapper = mount(RegistrationPage, {
      props: {
        form: {
          id: 1,
          name: 'Stovykla',
          is_closed: true,
          closed_message: 'Vietų nebėra',
          form_fields: [],
        },
      },
      global: {
        stubs: {
          ...commonStubs,
          PageTitleBand: true,
          PublicBreadcrumbs: true,
          RegistrationForm: true,
        },
      },
    });

    expect(wrapper.get('[data-testid="form-closed"]').text()).toBe('Vietų nebėra');
    expect(wrapper.findComponent({ name: 'RegistrationForm' }).exists()).toBe(false);
  });

  it('renders user-entered form name verbatim without passing it through the translator', () => {
    const wrapper = mount(RegistrationPage, {
      props: {
        form: {
          id: 42,
          name: 'common.save',
          description: null,
          form_fields: [],
        },
      },
      global: {
        stubs: {
          ...commonStubs,
          PageTitleBand: {
            name: 'PageTitleBand',
            props: ['eyebrow', 'title'],
            template: '<div><slot name="breadcrumbs" /></div>',
          },
          PublicBreadcrumbs: true,
          RegistrationForm: true,
        },
      },
    });

    const band = wrapper.findComponent({ name: 'PageTitleBand' });
    expect(band.props('title')).toBe('common.save');
    expect(band.props('eyebrow')).toBe('translated:Registracija');
    expect(capturedBreadcrumbs).toEqual([{ label: 'common.save' }]);
    expect(trans).not.toHaveBeenCalledWith('common.save');

    wrapper.unmount();
  });
});
