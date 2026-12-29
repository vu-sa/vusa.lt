import { router } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, nextTick, ref } from 'vue';

import Step3UserAssignment from '@/Components/DutyUserWizard/Step3UserAssignment.vue';
import { DUTY_WIZARD_CONTEXT } from '@/Components/DutyUserWizard/wizardContext';
import { apiRequest } from '@/Composables/useApi';
import { useDutyUserWizard, type DutyAssignmentQuota } from '@/Composables/useDutyUserWizard';
import { commonStubs } from '@/tests/stubs';

vi.mock('@/Composables/usePersonPhotos', async () => {
  const { ref } = await import('vue');
  return {
    usePersonPhotos: () => ({ photos: ref([]), refresh: vi.fn() }),
    photoUseLabels: () => [],
  };
});

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({
  apiRequest: vi.fn(() => Promise.resolve({ data: [] })),
}));

const PersonPicker = {
  name: 'PersonPicker',
  props: ['label', 'takenIds'],
  emits: ['pick'],
  template: '<div data-testid="person-picker" />',
};

const holder = (id: string, name: string, pivot: Record<string, unknown> = {}) => ({
  id,
  name,
  email: null,
  profile_photo_path: null,
  pivot: { id: `term-${id}`, start_date: '2020-09-01', end_date: null, ...pivot },
});
const makeDuty = (holders: unknown[] = [], overrides: Record<string, unknown> = {}) =>
  ({
    id: 'duty-1',
    name: 'Kuratorius',
    places_to_occupy: 3,
    current_or_upcoming_users: holders,
    ...overrides,
  }) as unknown as App.Entities.Duty;

const mountStep = async (
  duty = makeDuty(),
  options: { curator?: boolean; programs?: unknown[]; quotas?: DutyAssignmentQuota[] } = {},
) => {
  const wizard = useDutyUserWizard({ preSelectedDuty: duty, assignmentQuotas: options.quotas });
  const wrapper = mount(Step3UserAssignment, {
    global: {
      provide: {
        dutyUserWizard: wizard,
        [DUTY_WIZARD_CONTEXT as symbol]: {
          isCuratorDuty: ref(options.curator ?? false),
          programs: ref(options.programs ?? []),
          canChangeDuty: computed(() => true),
          goBack: vi.fn(),
          confirmDiscard: (proceed: () => void) => proceed(),
        },
      },
      stubs: { ...commonStubs, PersonPicker, ImageUpload: true, StudyScopeSelect: true },
    },
  });
  await flushPromises();

  return { wizard, wrapper };
};

const button = (wrapper: Awaited<ReturnType<typeof mountStep>>['wrapper'], text: string) =>
  wrapper.findAll('button').find((candidate) => candidate.text().includes(text));

describe('Step3UserAssignment.vue', () => {
  beforeEach(() => vi.clearAllMocks());

  it('says when an upcoming holder starts, and leaves an ex officio seat read-only', async () => {
    const { wrapper } = await mountStep(
      makeDuty([
        holder('next', 'Būsimas Narys', { start_date: '2999-09-01' }),
        holder('auto', 'Ex Officio Narys', { via_dutiable_id: 'root' }),
      ]),
    );

    expect(wrapper.get('[data-user="next"]').find('[data-slot="holder-upcoming"]').exists()).toBe(
      true,
    );
    expect(wrapper.get('[data-user="auto"]').find('[data-slot="holder-ex-officio"]').exists()).toBe(
      true,
    );
    expect(wrapper.get('[data-user="next"]').findAll('button')).not.toHaveLength(0);
    expect(wrapper.get('[data-user="auto"]').findAll('button')).toHaveLength(0);
  });

  it.each([null, undefined])(
    'hides the seat count for an unset reference of %s',
    async (places) => {
      const { wrapper } = await mountStep(makeDuty([], { places_to_occupy: places }));

      expect(wrapper.find('[data-testid="wizard-seat-count"]').exists()).toBe(false);
    },
  );

  it('shows what a kuratorius covers, marks a missing programme and ignores blank texts', async () => {
    const { wrapper } = await mountStep(
      makeDuty([
        holder('full', 'Pilnas', {
          study_programs: [{ id: 'sp1', name: 'Fizika' }],
          study_program_note: { lt: '1 kursas', en: null },
          description: { lt: '<p>Rašyk man</p>', en: null },
        }),
        holder('bare', 'Tuščias', { study_program_note: { en: null }, description: { en: null } }),
      ]),
      { curator: true },
    );

    const full = wrapper.get('[data-user="full"]');
    expect(full.text()).toContain('Fizika');
    expect(full.text()).toContain('1 kursas');
    expect(full.get('[data-testid="holder-description"]').text()).toBe('Rašyk man');

    const bare = wrapper.get('[data-user="bare"]');
    expect(bare.find('[data-testid="holder-no-programme"]').exists()).toBe(true);
    expect(bare.find('[data-testid="holder-description"]').exists()).toBe(false);
  });

  it('hands a term over to the picked person', async () => {
    const { wizard, wrapper } = await mountStep(makeDuty([holder('old', 'Senas')]));
    await button(wrapper, 'Perduoti')!.trigger('click');
    wrapper
      .get('[data-testid="holder-handover"]')
      .findComponent(PersonPicker)
      .vm.$emit('pick', { user: { id: 'new', name: 'Naujas' } });
    await nextTick();

    expect(wizard.state.userChanges.map((change) => [change.userId, change.action])).toEqual([
      ['new', 'add'],
      ['old', 'remove'],
    ]);
    const successor = wrapper.get('[data-user="old"]').get('[data-testid="holder-successor"]');
    expect(successor.find('[data-testid="added-replaces"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-user="new"]')).toHaveLength(1);

    expect(successor.find('[data-testid="added-details"]').exists()).toBe(false);
    await button(wrapper, 'Patikslinti')!.trigger('click');
    expect(successor.find('[data-testid="added-details"]').exists()).toBe(true);
  });

  it('asks for a mentoring language only when the programmes leave it open', async () => {
    const programs = [
      { id: 'lt', name: 'Istorija', languages: ['lt'] },
      { id: 'both', name: 'Fizika', languages: ['lt', 'en'] },
    ];
    const { wizard, wrapper } = await mountStep(makeDuty([]), { curator: true, programs });
    wrapper.findComponent(PersonPicker).vm.$emit('pick', { user: { id: 'new', name: 'Naujas' } });
    await nextTick();
    const language = () => wrapper.find('[data-testid="mentoring-language"]');
    const choose = async (ids: string[]) => {
      wrapper.findComponent({ name: 'StudyScopeSelect' }).vm.$emit('update:programIds', ids);
      await nextTick();
    };

    expect(language().exists()).toBe(false);
    await choose(['both']);
    await language().get('[data-language="en"]').trigger('click');
    expect(wizard.state.userChanges[0]?.details?.languages).toEqual(['en']);

    await choose(['lt']);
    expect(language().exists()).toBe(false);
    expect(wizard.state.userChanges[0]?.details?.languages).toBeNull();
  });

  it('ends several people on one date', async () => {
    const { wizard, wrapper } = await mountStep(
      makeDuty([
        holder('a', 'A'),
        holder('b', 'B'),
        holder('auto', 'C', { via_dutiable_id: 'root' }),
      ]),
    );
    await button(wrapper, 'Pažymėti kelis')!.trigger('click');
    await button(wrapper, 'Pažymėti visus')!.trigger('click');
    await button(wrapper, 'Užbaigti pažymėtus')!.trigger('click');

    expect(wizard.state.userChanges.map((change) => [change.userId, change.action])).toEqual([
      ['a', 'remove'],
      ['b', 'remove'],
    ]);
  });

  it('books a finite holder into the next cadence and counts them once', async () => {
    const { wizard, wrapper } = await mountStep(
      makeDuty([
        holder('returning', 'Grįžta', { end_date: '2099-06-30' }),
        holder('open', 'Lieka'),
      ]),
    );
    wizard.setSharedDates({ startDate: '2099-06-01', endDate: '2099-06-30' });
    wizard.setCadences([{ start_date: '2099-07-01', end_date: '2100-06-30' }]);

    await button(wrapper, 'entity_actions.add:user')!.trigger('click');
    const picker = wrapper.findComponent(PersonPicker);
    expect(picker.props('takenIds')).toEqual(['open']);
    picker.vm.$emit('pick', { user: { id: 'returning', name: 'Grįžta' } });
    await nextTick();

    expect(wizard.state.userChanges).toMatchObject([
      { userId: 'returning', action: 'add', startDate: '2099-07-01', endDate: '2100-06-30' },
    ]);
    expect(wizard.projectedUserCount.value).toBe(2);
    expect(wizard.canContinue('returning')).toBe(false);
    expect(wrapper.find('[data-testid="holder-successor"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="holder-takes-over"]').exists()).toBe(false);

    wizard.submitChanges();
    const payload = vi.mocked(router.post).mock.calls.at(-1)?.[1];
    expect(payload).toMatchObject({
      user_changes: [
        { user_id: 'returning', action: 'add', start_date: '2099-07-01', end_date: '2100-06-30' },
      ],
      expected_terms: [],
    });
    expect(payload).not.toHaveProperty('user_changes.0.term_id');
  });

  it('stops ordinary additions at the quota but still allows a handover', async () => {
    const duty = makeDuty([holder('old', 'Senas', { tenant_id: 1 })]);
    const { wrapper } = await mountStep(duty, {
      quotas: [
        {
          duty_id: 'duty-1',
          tenant_id: 1,
          limit: 1,
          seats: [{ user_id: 'old', start_date: '2020-09-01', end_date: null, ex_officio: false }],
        },
      ],
    });

    expect(wrapper.text()).toContain('Pasirinktomis datomis padalinio kvota užimta.');
    expect(wrapper.find('[data-testid="wizard-use-free-date"]').exists()).toBe(false);
    expect(button(wrapper, 'entity_actions.add:user')).toBeUndefined();
    await button(wrapper, 'Perduoti')!.trigger('click');
    expect(wrapper.findComponent(PersonPicker).exists()).toBe(true);
  });

  it('offers the first day a seat frees up and books from it', async () => {
    const duty = makeDuty([
      holder('old', 'Senas', { tenant_id: 1, end_date: '2099-06-30' }),
      holder('later', 'Vėlesnis', { tenant_id: 1, end_date: '2099-12-31' }),
    ]);
    const seat = (user_id: string, end_date: string) => ({
      user_id,
      start_date: '2020-09-01',
      end_date,
      ex_officio: false,
    });
    const { wrapper, wizard } = await mountStep(duty, {
      quotas: [
        {
          duty_id: 'duty-1',
          tenant_id: 1,
          limit: 2,
          seats: [seat('later', '2099-12-31'), seat('old', '2099-06-30')],
        },
      ],
    });

    expect(wizard.seatFreeFrom.value).toBe('2099-07-01');
    await wrapper.find('[data-testid="wizard-use-free-date"]').trigger('click');

    expect(wizard.state.sharedDates.startDate).toBe('2099-07-01');
    expect(wizard.quotaReached.value).toBe(false);
    expect(wrapper.findComponent(PersonPicker).exists()).toBe(true);
  });

  it('suggests the day of the conference the duty begins with and names it', async () => {
    vi.mocked(apiRequest).mockResolvedValueOnce({
      data: [
        {
          id: 'c-1',
          label: '2020–2099',
          start_date: '2020-04-18',
          end_date: '2099-04-17',
          is_current: true,
          projected: false,
          begins_together: true,
          start_meeting: { id: 'm-1', title: 'VU SA konferencija', institution: null },
        },
      ],
    } as unknown as Awaited<ReturnType<typeof apiRequest>>);
    const { wizard, wrapper } = await mountStep(makeDuty([]));

    expect(wizard.state.sharedDates).toMatchObject({
      startDate: '2020-04-18',
      endDate: '2099-04-17',
    });
    expect(wrapper.get('[data-testid="start-meeting"]').text()).toContain('cadences.begins_with');
  });
});
