import { router, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, nextTick, reactive } from 'vue';

import { useDutyUserWizard } from '@/Composables/useDutyUserWizard';
import { createMockPage } from '@/tests/helpers/createMockPage';

import { dropWizardDraft, useDutyWizardSteps, wizardDraft } from '../useDutyWizardSteps';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const BASE = '/mano/duties-update-users';
const institution = (id: string, tenant: number, duties: string[]) =>
  ({
    id,
    name: id,
    tenant_id: tenant,
    tenant: { id: tenant, shortname: `VU SA ${id}` },
    duties: duties.map((duty) => ({ id: duty, name: duty })),
  }) as unknown as App.Entities.Institution;

const IF = institution('IF', 1, ['if-kur', 'if-pirm']);
const MF = institution('MF', 2, ['mf-kur', 'mf-mentor']);

let page: { url: string };
let wrapper: ReturnType<typeof mount> | undefined;

/** Mounts the wizard at an address, as a first visit or as Inertia's remount on Back. */
const open = async (
  url: string,
  institutions = [IF, MF],
  curatorDutyIds = ['if-kur', 'mf-kur', 'mf-mentor'],
) => {
  wrapper?.unmount();
  page.url = url;
  let result!: {
    wizard: ReturnType<typeof useDutyUserWizard>;
    steps: ReturnType<typeof useDutyWizardSteps>;
  };
  wrapper = mount(
    defineComponent({
      setup() {
        const wizard = useDutyUserWizard({ draft: wizardDraft() });
        result = { wizard, steps: useDutyWizardSteps(wizard, { institutions, curatorDutyIds }) };
        return () => null;
      },
    }),
  );
  await nextTick();

  return result;
};

describe('useDutyWizardSteps', () => {
  beforeEach(() => {
    dropWizardDraft();
    page = reactive(createMockPage({}, { url: BASE }));
    vi.mocked(usePage).mockReturnValue(page as never);
    const go = (options: { url: string; onFinish?: () => void }) => {
      page.url = options.url;
      options.onFinish?.();
    };
    Object.assign(router, { push: vi.fn(go), replace: vi.fn(go) });
  });
  afterEach(() => {
    wrapper?.unmount();
    wrapper = undefined;
    vi.restoreAllMocks();
  });

  it('opens the only kuratorius duty straight away and hides the steps that do not apply', async () => {
    const { wizard, steps } = await open(`${BASE}?mode=curators`, [IF], ['if-kur']);

    expect(wizard.state.duty?.id).toBe('if-kur');
    expect(steps.visibleSteps.value).toEqual([3, 4]);
  });

  it('asks for the padalinys and, only where there are several, the duty', async () => {
    const { wizard, steps } = await open(`${BASE}?mode=curators`);
    expect(wizard.state.currentStep).toBe(1);

    steps.chooseTenant(steps.curatorGroups.value.find((group) => group.tenantId === '1')!);
    expect(wizard.state.duty?.id).toBe('if-kur');
    expect(steps.visibleSteps.value).toEqual([1, 3, 4]);

    steps.chooseTenant(steps.curatorGroups.value.find((group) => group.tenantId === '2')!);
    expect(wizard.state.currentStep).toBe(2);
    expect(steps.visibleSteps.value).toEqual([1, 2, 3, 4]);
  });

  it('makes every step a history entry and keeps the entered people on the way back', async () => {
    const first = await open(BASE);
    first.wizard.setInstitution(MF);
    first.wizard.nextStep();
    await nextTick();
    first.wizard.setDuty(MF.duties![0]!);
    first.wizard.nextStep();
    await nextTick();
    first.wizard.addUserToAdd({ id: 'new', name: 'Nauja' } as App.Entities.User);

    const urls = vi
      .mocked(router.push)
      .mock.calls.map(([options]) => (options as { url: string }).url);
    expect(urls).toEqual([
      `${BASE}?institution=MF`,
      `${BASE}?duty=mf-kur&institution=MF&step=people`,
    ]);

    const back = await open(urls[0]!);
    expect(back.wizard.state.currentStep).toBe(2);
    const forward = await open(urls[1]!);
    expect(forward.wizard.state.currentStep).toBe(3);
    expect(forward.wizard.state.userChanges.map((change) => change.userId)).toEqual(['new']);
  });

  it('goes back through history when the previous step is there, and by itself after a deep link', async () => {
    const back = vi.spyOn(window.history, 'back').mockImplementation(() => {});
    const { wizard, steps } = await open(`${BASE}?institution=MF&duty=mf-kur&step=people`);
    expect(wizard.state.currentStep).toBe(3);

    steps.goBack();
    expect(back).not.toHaveBeenCalled();
    expect(wizard.state.currentStep).toBe(2);
    await nextTick();

    wizard.nextStep();
    await nextTick();
    steps.goBack();
    expect(back).toHaveBeenCalledOnce();
  });

  it.each([
    ['?institution=nope&duty=nope&step=people', 1],
    ['?mode=curators&tenant=999', 1],
    ['?mode=curators&tenant=2&duty=if-pirm&step=people', 2],
  ])('opens the nearest valid step for %s', async (query, step) => {
    expect((await open(`${BASE}${query}`)).wizard.state.currentStep).toBe(step);
  });

  it('ignores the kuratorius mode for someone without such duties', async () => {
    expect((await open(`${BASE}?mode=curators`, [IF], [])).steps.isCuratorMode.value).toBe(false);
  });

  const enter = (wizard: ReturnType<typeof useDutyUserWizard>, id: string) =>
    wizard.addUserToAdd({ id, name: id, email: `${id}@example.test` } as never);

  it('finds what was entered for a duty again after Back opened another institution', async () => {
    const first = await open(`${BASE}?duty=mf-kur&institution=MF&step=people`);
    enter(first.wizard, 'new');
    await open(`${BASE}?institution=IF`);
    const { wizard } = await open(`${BASE}?duty=mf-kur&institution=MF&step=people`);

    expect(wizard.state.userChanges.map((change) => change.userId)).toEqual(['new']);
  });

  it('keeps one login’s draft from the next', async () => {
    const first = await open(`${BASE}?duty=mf-kur&institution=MF&step=people`);
    enter(first.wizard, 'new');
    (page as unknown as { props: { auth: { user: { id: string } } } }).props.auth.user.id =
      'someone-else';
    const { wizard } = await open(`${BASE}?duty=mf-kur&institution=MF&step=people`);

    expect(wizard.state.userChanges).toEqual([]);
  });

  it('leaves the wizard from the first step instead of returning to a later one', async () => {
    const { wizard, steps } = await open(BASE);
    const back = vi.spyOn(window.history, 'back').mockImplementation(() => {});
    wizard.setInstitution(MF);
    wizard.showStep(2);
    await nextTick();
    wizard.showStep(1);
    await nextTick();

    expect(steps.goBack()).toBe(false);
    expect(back).not.toHaveBeenCalled();
  });

  it('forgets the open duty when another padalinys is chosen, and remembers it for the same one', async () => {
    const first = await open(`${BASE}?duty=if-kur&mode=curators&step=people&tenant=1`);
    enter(first.wizard, 'new');
    const { wizard, steps } = await open(`${BASE}?mode=curators`);
    expect(steps.curatorGroup.value?.tenantId).toBe('1');
    expect(wizard.hasChanges.value).toBe(true);

    steps.chooseTenant(steps.curatorGroups.value.find((group) => group.tenantId === '2')!);
    expect(wizard.state.duty).toBeUndefined();
    wizard.goToStep(3);
    expect(wizard.state.currentStep).toBe(2);
  });
});
