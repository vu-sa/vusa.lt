import { router } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import MergeRecordsDialog from '@/Components/Merge/MergeRecordsDialog.vue';
import UserMergeDetails from '@/Components/Merge/UserMergeDetails.vue';
import { apiRequest } from '@/Composables/apiRequest';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/apiRequest', () => ({ apiRequest: vi.fn() }));

const records = [
  {
    id: 'kept',
    label: 'Jonas Jonaitis',
    context: 'jonas@stud.vu.lt',
    email: 'jonas@stud.vu.lt',
    can_update_identity: true,
  },
  {
    id: 'other',
    label: 'Jonas Jonaitis',
    context: 'jonas@gmail.com',
    email: 'jonas@gmail.com',
    can_update_identity: true,
  },
];

const mountDialog = (props: Record<string, unknown> = {}) =>
  mount(
    {
      components: { MergeRecordsDialog, UserMergeDetails },
      data: () => ({ loginEmail: null as string | null, records, props }),
      template: `
    <MergeRecordsDialog
      open
      type="users"
      :records="records"
      submit-url="/merge"
      target-field="kept_user_id"
      source-field="source_user_ids"
      :extra-payload="{ login_email: loginEmail }"
      v-bind="props"
    >
      <template #details="{ targetId }">
        <UserMergeDetails v-model="loginEmail" :records="records" :target-id="targetId" />
      </template>
    </MergeRecordsDialog>`,
    },
    { global: { stubs: { ...commonStubs, UserMergeDutyEmails: true } } },
  );

const recordButton = (wrapper: ReturnType<typeof mount>, label: string) =>
  wrapper.findAll('button').find((button) => button.text().includes(label))!;

describe('MergeRecordsDialog.vue', () => {
  beforeEach(() => vi.mocked(router.post).mockClear());

  it('sends the extra payload along with the chosen target and sources', async () => {
    const wrapper = mountDialog();

    await recordButton(wrapper, 'jonas@gmail.com').trigger('click');
    await recordButton(wrapper, 'common.merge').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      '/merge',
      { login_email: 'jonas@gmail.com', kept_user_id: 'other', source_user_ids: ['kept'] },
      expect.any(Object),
    );
  });

  it('preselects the kept record passed in, so a "merge into this one" link opens ready to confirm', async () => {
    const wrapper = mountDialog({ initialTargetId: 'other' });
    await flushPromises();
    await recordButton(wrapper, 'common.merge').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      '/merge',
      expect.objectContaining({ kept_user_id: 'other', source_user_ids: ['kept'] }),
      expect.anything(),
    );
  });

  it('waits for a target from the search when only one record is given', async () => {
    const targetChange = vi.fn();
    mountDialog({ records: [records[0]], keepableIds: ['kept'], onTargetChange: targetChange });
    await flushPromises();

    expect(targetChange.mock.calls).toEqual([[null]]);
  });

  it('prevents submitting while merge details are loading', async () => {
    const wrapper = mountDialog({ submitDisabled: true });
    await recordButton(wrapper, 'jonas@gmail.com').trigger('click');

    expect(recordButton(wrapper, 'common.merge').attributes('disabled')).toBeDefined();
    await recordButton(wrapper, 'common.merge').trigger('click');
    expect(router.post).not.toHaveBeenCalled();
  });

  it('only lets a keepable record be the target, and preselects it when it is the only one', async () => {
    const wrapper = mountDialog({ keepableIds: ['kept'] });
    await flushPromises();

    expect(recordButton(wrapper, 'jonas@gmail.com').attributes('disabled')).toBeDefined();

    await recordButton(wrapper, 'common.merge').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      '/merge',
      expect.objectContaining({
        kept_user_id: 'kept',
        source_user_ids: ['other'],
        login_email: 'jonas@stud.vu.lt',
      }),
      expect.any(Object),
    );
  });

  it('warns what changes for institutions merged into the chosen one', async () => {
    vi.mocked(apiRequest).mockResolvedValue({
      ok: true,
      data: [{ id: 'other', label: 'Taryba', warnings: ['meetings_become_public'] }],
    } as Awaited<ReturnType<typeof apiRequest>>);
    const wrapper = mountDialog({ type: 'institutions' });
    expect(wrapper.find('[data-slot="merge-warnings"]').exists()).toBe(false);

    await recordButton(wrapper, 'jonas@gmail.com').trigger('click');
    await flushPromises();

    expect(vi.mocked(apiRequest).mock.calls.at(-1)![0]).toContain('mergeCandidates.index');
    expect(wrapper.get('[data-slot="merge-warnings"]').text()).toBe(
      'institutions.merge.meetings_become_public',
    );
  });

  it('cannot merge institutions until the check of this choice succeeds', async () => {
    type Response = Awaited<ReturnType<typeof apiRequest>>;
    let answer: (response: Response) => void = () => {};
    vi.mocked(apiRequest).mockReturnValueOnce(new Promise((resolve) => (answer = resolve)));
    const wrapper = mountDialog({ type: 'institutions' });
    const submit = () => wrapper.get('[data-slot="merge-submit"]').attributes('disabled');

    await recordButton(wrapper, 'jonas@gmail.com').trigger('click');
    expect(submit()).toBeDefined();

    answer({ ok: false, data: null } as Response);
    await flushPromises();
    expect(submit()).toBeDefined();

    vi.mocked(apiRequest).mockResolvedValue({ ok: true, data: [{ warnings: [] }] } as Response);
    await wrapper.get('[data-slot="merge-check-failed"] button').trigger('click');
    await flushPromises();
    expect(submit()).toBeUndefined();
    expect(wrapper.find('[data-slot="merge-check-failed"]').exists()).toBe(false);
  });
});
