import { router } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import { commonStubs } from '@/tests/stubs';

import { ArchivedRecordAlert, ArchiveRecordDialog, type ArchiveSummary } from '..';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const api = vi.hoisted(() => ({ summary: null as unknown }));
vi.mock('@/Composables/useApi', () => ({
  useApi: () => ({
    data: ref({ archive: api.summary }),
    execute: vi.fn().mockResolvedValue(undefined),
  }),
}));

const ConfirmDialog = {
  name: 'ConfirmDialog',
  props: ['open', 'confirmDisabled'],
  emits: ['confirm', 'update:open'],
  template: '<div><slot /></div>',
};

const mountDialog = async (summary: Partial<ArchiveSummary> = {}) => {
  api.summary = { endingCount: 0, effectiveEndDate: '2026-12-26', blockers: [], ...summary };
  const wrapper = mount(ArchiveRecordDialog, {
    props: { open: true, entity: 'institutions', recordId: 'i1', name: 'MIF taryba' },
    global: { stubs: { ...commonStubs, ConfirmDialog } },
  });
  await flushPromises();
  return wrapper;
};
const confirm = (wrapper: Awaited<ReturnType<typeof mountDialog>>) =>
  wrapper.findComponent(ConfirmDialog);

describe('ArchiveRecordDialog', () => {
  beforeEach(() => vi.mocked(router.patch).mockReset());

  it('says where to record a successor only while there is none', async () => {
    expect(
      (await mountDialog({ hasSuccessor: false }))
        .find('[data-testid="archive-successor-hint"]')
        .exists(),
    ).toBe(true);
    expect(
      (await mountDialog({ hasSuccessor: true }))
        .find('[data-testid="archive-successor-hint"]')
        .exists(),
    ).toBe(false);
  });

  it('says how many terms end, and archives', async () => {
    const wrapper = await mountDialog({ endingCount: 3 });
    expect(wrapper.find('[data-testid="archive-ending-terms"]').exists()).toBe(true);

    confirm(wrapper).vm.$emit('confirm');
    expect(vi.mocked(router.patch).mock.calls[0]![0]).toBe(route('institutions.archive', 'i1'));
    (vi.mocked(router.patch).mock.calls[0]![2] as { onSuccess: () => void }).onSuccess();
    expect(wrapper.emitted('archived')).toHaveLength(1);
  });

  it('names what stands in the way and cannot be confirmed', async () => {
    const wrapper = await mountDialog({
      blockers: [
        { kind: 'term', duty: 'Sekretorius', startDate: '2027-02-01' },
        { kind: 'meeting', id: 'm1', title: 'Sausio posėdis', startDate: '2027-01-10' },
      ],
    });

    expect(wrapper.text()).toContain('Sekretorius');
    expect(wrapper.get('a').attributes('href')).toBe(route('meetings.show', 'm1'));
    expect(confirm(wrapper).props('confirmDisabled')).toBe(true);
  });

  it('opens again with the reason when the server refuses', async () => {
    const wrapper = await mountDialog();
    confirm(wrapper).vm.$emit('confirm');
    await wrapper.setProps({ open: false });
    (
      vi.mocked(router.patch).mock.calls[0]![2] as {
        onError: (errors: Record<string, string>) => void;
      }
    ).onError({ archived_at: 'Pareigybę dar kas nors eina.' });
    await flushPromises();

    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([true]);
    await wrapper.setProps({ open: true });
    expect(wrapper.text()).toContain('Pareigybę dar kas nors eina.');
  });
});

describe('ArchiveRecordDialog for a resource', () => {
  it('links a refusal to the reservations that cause it', async () => {
    const wrapper = mount(ArchiveRecordDialog, {
      props: { open: true, entity: 'resources', recordId: 'r1', name: 'Projektorius' },
      global: { stubs: { ...commonStubs, ConfirmDialog } },
    });
    wrapper.findComponent(ConfirmDialog).vm.$emit('confirm');
    (
      vi.mocked(router.patch).mock.calls.at(-1)![2] as {
        onError: (errors: Record<string, string>) => void;
      }
    ).onError({ archived_at: 'Rezervuotas.' });
    await flushPromises();

    expect(wrapper.get('a').attributes('href')).toBe(route('resources.show', 'r1'));
  });
});

describe('ArchivedRecordAlert', () => {
  it('brings the record back', async () => {
    const wrapper = mount(ArchivedRecordAlert, {
      props: { entity: 'duties', recordId: 'd1' },
      global: { stubs: commonStubs },
    });
    await wrapper.get('button').trigger('click');
    expect(vi.mocked(router.patch).mock.calls.at(-1)![0]).toBe(route('duties.unarchive', 'd1'));
  });
});

describe('unarchiving a record whose work was taken over', () => {
  beforeEach(() => vi.mocked(router.patch).mockReset());

  it('asks first, then repeats the request acknowledged', async () => {
    const wrapper = mount(ArchivedRecordAlert, {
      props: { entity: 'duties', recordId: 'd1' },
      global: {
        stubs: {
          ...commonStubs,
          ConfirmDialog: { ...ConfirmDialog, props: ['open', 'description'] },
        },
      },
    });
    const dialog = () => wrapper.findComponent({ name: 'ConfirmDialog' });

    await wrapper.get('button').trigger('click');
    expect(dialog().props('open')).toBe(false);
    (vi.mocked(router.patch).mock.calls[0]![2] as { onError: (errors: object) => void }).onError({
      successor: 'Perėmė „Atstovas“.',
    });
    await flushPromises();
    expect(dialog().props()).toMatchObject({ open: true, description: 'Perėmė „Atstovas“.' });

    dialog().vm.$emit('confirm');
    expect(vi.mocked(router.patch).mock.calls[1]!.slice(0, 2)).toEqual([
      route('duties.unarchive', 'd1'),
      { acknowledge_successor: true },
    ]);
  });
});
