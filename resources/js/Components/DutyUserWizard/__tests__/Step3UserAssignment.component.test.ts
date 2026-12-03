import { afterEach, describe, it, expect, beforeEach, vi } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { reactive, nextTick, computed, ref } from 'vue';

import Step3UserAssignment from '@/Components/DutyUserWizard/Step3UserAssignment.vue';
import { commonStubs } from '@/tests/stubs';

afterEach(() => vi.useRealTimers());

/**
 * This component previously had no test at all, which let two setup-time crashes
 * through a passing build and full suite: a temporal-dead-zone reference (a watch
 * registered above the ref it watched) and a computed still reading a prop that had
 * been removed. Both are invisible to esbuild and to the type checker, and neither
 * is reachable without actually mounting the component — so mount it.
 */

const apiMock = {
  data: { value: [] as unknown[] },
  isFetching: { value: false },
  execute: vi.fn(),
  /** The url ref useApi was handed, so the query string can be asserted. */
  lastUrl: '',
};

vi.mock('@/Composables/useApi', () => ({
  apiRequest: vi.fn(() => Promise.resolve({ data: [] })),
  useApi: vi.fn((url: { value: string }) => ({
    data: apiMock.data,
    isFetching: apiMock.isFetching,
    execute: vi.fn((...args: unknown[]) => {
      apiMock.lastUrl = url?.value ?? '';
      return apiMock.execute(...args);
    }),
    error: { value: null },
    isFinished: { value: false },
    isSuccess: { value: false },
    response: { value: null },
    abort: vi.fn(),
  })),
  useApiMutation: vi.fn(() => ({
    execute: vi.fn(),
    isFetching: { value: false },
    isSuccess: { value: false },
    error: { value: null },
    isFinished: { value: false },
    data: { value: null },
    response: { value: null },
    abort: vi.fn(),
  })),
}));

const makeWizard = (overrides: Record<string, unknown> = {}) => {
  const state = reactive({
    currentStep: 3,
    maxCompletedStep: 2,
    institution: { id: 'inst-1', name: 'MIF' },
    duty: {
      id: 'duty-1',
      name: 'Studentų atstovas',
      current_or_upcoming_users: [],
      places_to_occupy: 3,
    },
    userChanges: [],
    newUsersToCreate: [],
    loading: { submission: false, institutions: false, duties: false, stepData: false },
    errors: {},
    validation: { institution: true, duty: true, users: true, canProceed: true },
    ...overrides,
  });

  return {
    state,
    hasChanges: ref(false),
    projectedUserCount: ref(0),
    currentUsers: computed(() => state.duty.current_or_upcoming_users),
    holderFacts: ref(new Map<string, { startDate: string | null; exOfficioOnly: boolean }>()),
    quota: ref<{ limit: number | null }>(),
    quotaReached: ref(false),
    quotaExceeded: ref(false),
    setCadences: vi.fn(),
    addUserToAdd: vi.fn(),
    addUserToRemove: vi.fn(),
    removeUserChange: vi.fn(),
    updateUserChange: vi.fn(),
    addNewUserToCreate: vi.fn(),
    removeNewUserToCreate: vi.fn(),
  };
};

const mountStep = async (wizard = makeWizard()) => {
  const wrapper = mount(Step3UserAssignment, {
    global: {
      provide: { dutyUserWizard: wizard },
      stubs: { ...commonStubs },
    },
  });
  await flushPromises();
  return wrapper;
};

describe('Step3UserAssignment.vue', () => {
  it('says when an upcoming holder starts, and offers no removal for an ex officio seat', async () => {
    const wizard = makeWizard({
      duty: {
        id: 'duty-1',
        name: 'Duty',
        places_to_occupy: 3,
        current_or_upcoming_users: [{ id: 'next', name: 'Būsimas Narys' }, { id: 'auto', name: 'Ex Officio Narys' }],
      },
    });
    wizard.holderFacts.value = new Map([
      ['next', { startDate: '2999-09-01', exOfficioOnly: false }],
      ['auto', { startDate: '2020-09-01', exOfficioOnly: true }],
    ]);
    const wrapper = await mountStep(wizard);
    const rows = wrapper.findAll('[data-slot="holder-upcoming"], [data-slot="holder-ex-officio"]');

    expect(rows.map(row => row.attributes('data-slot'))).toEqual(['holder-upcoming', 'holder-ex-officio']);
    expect(wrapper.findAll('button[title="Pašalinti narį"]')).toHaveLength(1);
  });

  it.each([null, undefined])('hides the seat count for an unset reference of %s', async (places) => {
    const wrapper = await mountStep(makeWizard({ duty: { id: 'duty-1', name: 'Duty', places_to_occupy: places, current_or_upcoming_users: [] } }));
    expect(wrapper.text()).not.toContain('Vietų skaičius');
    expect(wrapper.find('[data-testid="wizard-seat-count"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('Dabartiniai nariai');
  });

  it('shows the configured seat count independently of members and reacts to duty changes', async () => {
    const wizard = makeWizard();
    const wrapper = await mountStep(wizard);
    expect(wrapper.get('[data-testid="wizard-seat-count"]').text()).toBe('3');
    wizard.state.duty = { ...wizard.state.duty, places_to_occupy: null };
    await nextTick();
    expect(wrapper.text()).not.toContain('Vietų skaičius');
  });

  it('keeps an external tenant quota visible without an informational count', async () => {
    const wizard = makeWizard({
      duty: { id: 'duty-1', name: 'Duty', places_to_occupy: null, current_or_upcoming_users: [] },
    });
    wizard.quota.value = { limit: 2 };
    const wrapper = await mountStep(wizard);

    expect(wrapper.text()).not.toContain('Vietų skaičius');
    expect(wrapper.text()).toContain('forms.fields.tenant_quota');
    expect(wrapper.text()).toContain('2');
  });

  it('hides add controls at quota and keeps pending members editable', async () => {
    const wizard = makeWizard({
      userChanges: [{ userId: 'draft', userName: 'Tomas', action: 'add', startDate: '2026-09-01', endDate: '2027-08-31' }],
    });
    wizard.quota.value = { limit: 1 };
    wizard.quotaReached.value = true;
    const wrapper = await mountStep(wizard);

    expect(wrapper.text()).toContain('Pasiekta padalinio kvota');
    expect(wrapper.text()).not.toContain('Pridėti narius');
    expect(wrapper.text()).not.toContain('Datos nustatymai');
    expect(wrapper.find('input[placeholder*="el. pašt"]').exists()).toBe(false);
    expect(wrapper.get('#add-end-draft').element).toHaveProperty('value', '2027-08-31');

    wizard.quotaReached.value = false;
    await nextTick();
    expect(wrapper.text()).toContain('Pridėti narius');
    expect(wrapper.find('input[placeholder*="el. pašt"]').exists()).toBe(true);
  });

  beforeEach(() => {
    vi.clearAllMocks();
    apiMock.data.value = [];
    apiMock.isFetching.value = false;
    apiMock.lastUrl = '';
  });

  it('renders the assignment UI once step data has loaded', async () => {
    const wrapper = await mountStep();

    expect(wrapper.find('input[placeholder]').exists()).toBe(true);
    expect(wrapper.text()).not.toContain('Kraunami duomenys...');
  });

  it('shows the loading state while lazy step data is in flight', async () => {
    const wrapper = await mountStep(makeWizard({
      loading: { submission: false, institutions: false, duties: false, stepData: true },
    }));

    expect(wrapper.text()).toContain('Kraunami duomenys...');
  });

  it('does not query the server until the term is long enough', async () => {
    vi.useFakeTimers();
    const wrapper = await mountStep();

    const input = wrapper.findAll('input').find(i => i.attributes('placeholder')?.includes('el. pašt'));
    await input!.setValue('a');
    vi.advanceTimersByTime(500);
    await flushPromises();

    expect(apiMock.execute).not.toHaveBeenCalled();
  });

  it('searches every tenant, not just the admin own', async () => {
    // Assigning somebody from another unit is how a person joins a new one. Scoping
    // this picker to the admin's own tenant is what drives them to create a second
    // account for a person who already exists elsewhere.
    vi.useFakeTimers();
    const wrapper = await mountStep();

    const input = wrapper.findAll('input').find(i => i.attributes('placeholder')?.includes('el. pašt'));
    await input!.setValue('Jonas');
    vi.advanceTimersByTime(500);
    await flushPromises();

    expect(apiMock.execute).toHaveBeenCalled();
    expect(apiMock.lastUrl).toContain('purpose=duty-member');
  });

  it('labels each result with its unit so identical names can be told apart', async () => {
    apiMock.data.value = [
      { id: 'user-3', name: 'Jonas Jonaitis', email: 'j***@stud.vu.lt', duties_count: 2, tenants: ['VU SA MIF'] },
    ];

    const wrapper = await mountStep();
    const input = wrapper.findAll('input').find(i => i.attributes('placeholder')?.includes('el. pašt'));
    await input!.trigger('focus');
    await input!.setValue('Jonas');
    await nextTick();

    expect(wrapper.text()).toContain('VU SA MIF');
  });

  it('excludes members already on the duty from the results', async () => {
    apiMock.data.value = [
      { id: 'user-1', name: 'Jau Narys', email: 'jau@stud.vu.lt', duties_count: 1 },
      { id: 'user-2', name: 'Naujas Zmogus', email: 'naujas@stud.vu.lt', duties_count: 0 },
    ];

    const wizard = makeWizard({
      duty: {
        id: 'duty-1',
        name: 'Studentų atstovas',
        current_or_upcoming_users: [{ id: 'user-1', name: 'Jau Narys' }],
        places_to_occupy: 3,
      },
    });
    const wrapper = await mountStep(wizard);

    const input = wrapper.findAll('input').find(i => i.attributes('placeholder')?.includes('el. pašt'));
    // The dropdown only opens on focus, and only once the term is long enough.
    await input!.trigger('focus');
    await input!.setValue('as');
    await nextTick();

    const dropdown = wrapper.findAll('button').filter(b => b.text().includes('@stud.vu.lt'));

    expect(dropdown.map(b => b.text()).join(' ')).toContain('Naujas Zmogus');
    expect(dropdown.map(b => b.text()).join(' ')).not.toContain('Jau Narys');
  });
});
