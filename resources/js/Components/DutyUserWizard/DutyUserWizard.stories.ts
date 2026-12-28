import { computed, provide, ref } from 'vue';

import preview from '#storybook/preview';
import { useDutyUserWizard } from '@/Composables/useDutyUserWizard';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { withPageProps } from '@/mocks/withPageProps';

import Step1InstitutionSelect from './Step1InstitutionSelect.vue';
import Step4Review from './Step4Review.vue';
import { DUTY_WIZARD_CONTEXT } from './wizardContext';

const holder = (id: string, name: string) => ({
  id,
  name,
  email: null,
  profile_photo_path: null,
  pivot: { id: `term-${id}`, start_date: '2025-09-01', end_date: null },
});

const duty = {
  id: 'duty-1',
  name: 'Studentų atstovas (-ė)',
  places_to_occupy: 3,
  current_or_upcoming_users: [holder('ona', 'Ona Onaitė'), holder('jonas', 'Jonas Jonaitis')],
} as unknown as App.Entities.Duty;

const institutions = [
  {
    id: 'mif',
    name: 'MIF taryba',
    short_name: 'MIF taryba',
    is_active: true,
    tenant: { id: 2, shortname: 'VU SA MIF' },
    duties: [duty],
  },
  {
    id: 'spk',
    name: 'Informatikos studijų programos komitetas',
    short_name: null,
    is_active: true,
    tenant: { id: 2, shortname: 'VU SA MIF' },
    duties: [],
  },
  {
    id: 'old',
    name: 'Bibliotekos taryba',
    short_name: null,
    is_active: false,
    tenant: { id: 1, shortname: 'VU SA' },
    duties: [],
  },
] as unknown as App.Entities.Institution[];

function setupWizard() {
  const wizard = useDutyUserWizard({
    preSelectedInstitution: institutions[0],
    preSelectedDuty: duty,
  });
  provide('dutyUserWizard', wizard);
  provide('assignableTenants', [{ id: 2, shortname: 'VU SA MIF' }]);
  provide('institutionTypes', []);
  provide('addInstitution', () => {});
  provide(DUTY_WIZARD_CONTEXT, {
    isCuratorDuty: ref(false),
    programs: ref([]),
    canChangeDuty: computed(() => true),
    goBack: () => {},
    confirmDiscard: (proceed: () => void) => proceed(),
  } as never);

  return wizard;
}

/** The first and the last step of updating a duty's holders. */
const meta = preview.meta({
  title: 'Admin/People/Duty holders',
  globals: { surface: 'admin' },
  decorators: [
    withPageProps(defaultPageProps()),
    () => ({
      template: '<div class="max-w-3xl p-6"><section class="u-panel p-5"><story /></section></div>',
    }),
  ],
});

export default meta;

export const ChooseInstitution = meta.story({
  render: () => ({
    components: { Step1InstitutionSelect },
    setup() {
      setupWizard();

      return { institutions };
    },
    template: '<Step1InstitutionSelect :institutions="institutions" />',
  }),
});

/** One person takes over, one joins and one leaves. */
export const Review = meta.story({
  render: () => ({
    components: { Step4Review },
    setup() {
      const wizard = setupWizard();
      const person = (id: string, name: string) =>
        ({ id, name, email: null, profile_photo_path: null }) as unknown as App.Entities.User;

      wizard.addUserToAdd(person('ruta', 'Rūta Rutkauskaitė'), {
        startDate: '2027-01-01',
        endDate: '2027-12-31',
        replacesUserIds: ['ona'],
      });
      wizard.addUserToAdd(person('lukas', 'Lukas Lukošius'), {
        startDate: '2027-01-01',
        isNewUser: true,
      });
      wizard.addUserToRemove(person('jonas', 'Jonas Jonaitis'), '2026-12-31');
    },
    template: '<Step4Review />',
  }),
});
