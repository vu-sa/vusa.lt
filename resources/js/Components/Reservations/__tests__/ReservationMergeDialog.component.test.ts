import { router } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import ReservationMergeDialog from '@/Components/Reservations/ReservationMergeDialog.vue';
import { apiRequest } from '@/Composables/apiRequest';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/apiRequest', () => ({ apiRequest: vi.fn() }));

const target = { id: 'target', label: 'Keep this reservation' };
const source = { id: 'source', label: 'Merge this reservation' };
const records = [target, source];
const preview = {
  description: 'Original instructions',
  preview_token: 'preview-token',
  participants: [
    { id: 'k', name: 'Keep Participant', profile_photo_path: null, deleted: false },
    { id: 's', name: 'Source Participant', profile_photo_path: null, deleted: false },
    { id: 'f', name: 'Former Participant', profile_photo_path: null, deleted: true },
  ],
  records: [{ id: 'target', name: target.label, gains: ['Source Participant'] }],
};

const openDialog = () =>
  mount(ReservationMergeDialog, {
    props: { records, keepableIds: ['target', 'source'] },
    global: { stubs: commonStubs },
  });

describe('ReservationMergeDialog', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    vi.mocked(apiRequest).mockResolvedValue({
      data: preview,
      body: preview,
      message: null,
      status: 200,
      ok: true,
      headers: null,
      errors: null,
      meta: null,
    });
  });

  it('previews access and submits the edited description with the selected records', async () => {
    const wrapper = openDialog();
    await wrapper.get('[data-merge-target="target"]').trigger('click');
    await flushPromises();

    const participants = wrapper.get('[data-slot="merge-participants"]').text();
    for (const name of [
      'Keep Participant',
      'Source Participant',
      'reservations.merge.deleted_participant',
    ]) {
      expect(participants).toContain(name);
    }
    expect(wrapper.text()).toContain('reservations.merge.access');
    await wrapper.get('textarea').setValue('Updated instructions');
    await wrapper.get('[data-slot="merge-submit"]').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      expect.any(String),
      {
        description: 'Updated instructions',
        preview_token: 'preview-token',
        target_reservation_id: 'target',
        source_reservation_ids: ['source'],
      },
      expect.any(Object),
    );
  });

  it('requires a new preview after the server reports a stale selection', async () => {
    const wrapper = openDialog();
    await wrapper.get('[data-merge-target="target"]').trigger('click');
    await flushPromises();
    await wrapper.get('[data-slot="merge-submit"]').trigger('click');

    await vi
      .mocked(router.post)
      .mock.calls[0]?.[2]?.onError?.({ preview_token: 'Selection changed' });
    await vi.mocked(router.post).mock.calls[0]?.[2]?.onFinish?.({} as never);
    await flushPromises();

    expect(wrapper.get('[role="alert"]').text()).toContain('Selection changed');
    expect(wrapper.get('[data-slot="merge-submit"]').attributes('disabled')).toBeDefined();
    await wrapper.get('[role="alert"] button').trigger('click');
    await flushPromises();
    expect(apiRequest).toHaveBeenCalledTimes(2);
    expect(wrapper.get('[data-slot="merge-submit"]').attributes('disabled')).toBeUndefined();
  });
});

it('searches for a kept reservation when only one source was selected', async () => {
  vi.mocked(apiRequest)
    .mockResolvedValueOnce({
      data: [target],
      body: [target],
      message: null,
      status: 200,
      ok: true,
      headers: null,
      errors: null,
      meta: null,
    })
    .mockResolvedValueOnce({
      data: preview,
      body: preview,
      message: null,
      status: 200,
      ok: true,
      headers: null,
      errors: null,
      meta: null,
    });
  const wrapper = mount(ReservationMergeDialog, {
    props: { records: [source], keepableIds: [] },
    global: { stubs: commonStubs },
  });

  await wrapper.get('input').setValue('Keep this');
  await vi.waitFor(() => expect(wrapper.text()).toContain(target.label));
  const result = wrapper.findAll('button').find((button) => button.text() === target.label);
  await result?.trigger('click');
  await flushPromises();

  expect(wrapper.get('textarea').element.value).toBe(preview.description);
  expect(apiRequest).toHaveBeenLastCalledWith(
    expect.stringContaining('reservations.mergePreview'),
    expect.objectContaining({
      body: { target_reservation_id: 'target', source_reservation_ids: ['source'] },
    }),
  );
});
