import { mount } from '@vue/test-utils';
import { describe, it, expect } from 'vite-plus/test';
import { inject } from 'vue';

import {
  DUTY_WIZARD_CONTEXT,
  type DutyWizardContext,
} from '@/Components/DutyUserWizard/wizardContext';

import DutyUserUpdateWizard from '../DutyUserUpdateWizard.vue';

describe('DutyUserUpdateWizard.vue', () => {
  const defaultProps = {
    institutions: [
      {
        id: 'inst-1',
        name: 'Fakulteto taryba',
        short_name: 'FT',
        tenant: { id: 1, shortname: 'TF' },
        duties: [
          {
            id: 'duty-1',
            name: { lt: 'Pirmininkas', en: 'Chair' },
            email: 'chair@vusa.lt',
            places_to_occupy: 1,
            current_users: [],
          },
        ],
      } as unknown as App.Entities.Institution,
    ],
    assignableTenants: [
      { id: 1, shortname: 'TF', title: 'Teisės fakultetas' } as unknown as App.Entities.Tenant,
    ],
    institutionTypes: [{ id: 1, title: 'Taryba' } as unknown as App.Entities.InstitutionType],
  };

  it('renders the wizard page header and initial step', () => {
    const wrapper = mount(DutyUserUpdateWizard, {
      props: defaultProps,
      global: {
        stubs: {
          Teleport: true,
          Head: true,
          Link: true,
        },
      },
    });

    expect(wrapper.find('[data-slot="duty-wizard-page"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Pareigybių atnaujinimas');
    expect(wrapper.text()).toContain('Institucija');
    expect(wrapper.text()).toContain('Fakulteto taryba');
  });

  it('renders both mobile and desktop steppers', () => {
    const wrapper = mount(DutyUserUpdateWizard, {
      props: defaultProps,
      global: {
        stubs: {
          Teleport: true,
          Head: true,
          Link: true,
        },
      },
    });

    // Mobile stepper navigation
    const mobileNav = wrapper.find('nav[aria-label="Žingsniai"]');
    expect(mobileNav.exists()).toBe(true);
    expect(mobileNav.classes()).toContain('lg:hidden');

    // Desktop sidebar
    const desktopSidebar = wrapper.find('aside');
    expect(desktopSidebar.exists()).toBe(true);
    expect(desktopSidebar.classes()).toContain('hidden');
    expect(desktopSidebar.classes()).toContain('lg:block');
  });

  it("offers only the study programmes of the chosen duty's padalinys", () => {
    let context: DutyWizardContext | undefined;
    let wizard: { setInstitution: (institution: App.Entities.Institution) => void } | undefined;

    mount(DutyUserUpdateWizard, {
      props: {
        ...defaultProps,
        studyPrograms: [
          { id: 'own', name: 'Teisė', tenant_id: 1 },
          { id: 'other', name: 'Fizika', tenant_id: 2 },
        ] as never,
      },
      global: {
        stubs: {
          Teleport: true,
          Head: true,
          Link: true,
          Step1InstitutionSelect: {
            setup() {
              context = inject(DUTY_WIZARD_CONTEXT);
              wizard = inject('dutyUserWizard');
              return () => null;
            },
          },
        },
      },
    });
    wizard!.setInstitution(defaultProps.institutions[0]!);

    expect(context!.programs.value.map((program) => program.id)).toEqual(['own']);
  });
});
