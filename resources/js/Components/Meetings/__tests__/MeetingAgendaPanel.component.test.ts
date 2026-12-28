import { router } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import MeetingAgendaPanel from '@/Components/Meetings/MeetingAgendaPanel.vue';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import { commonStubs } from '@/tests/stubs';
import { AgendaItemType, MeetingKind, MeetingType } from '@/Types/enums';
import type { MeetingRecord } from '@/Types/MeetingPage';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({
  useApi: () => ({
    data: ref({
      id: 'a1',
      order: 1,
      title: { lt: 'Biudžetas', en: '' },
      type: AgendaItemType.Informational,
      is_private: false,
      brought_by_students: false,
      start_time: null,
      end_time: null,
      description: { lt: '', en: '' },
      student_perspective: { lt: '', en: '' },
      decision: { lt: '', en: '' },
      votes: [],
    }),
    isSuccess: ref(true),
    execute: vi.fn().mockResolvedValue(undefined),
    abort: vi.fn(),
  }),
}));

const meeting: MeetingRecord = {
  id: 'm1',
  title: 'Posėdis',
  meeting_kind: MeetingKind.Sitting,
  type: MeetingType.InPerson,
  type_label: 'Gyvas posėdis',
  start_time: '2026-03-04T10:00:00.000Z',
  end_time: null,
  created_at: '2026-03-01T09:00:00.000Z',
  updated_at: '2026-03-01T09:00:00.000Z',
  description: { lt: '', en: '' },
  title_noun: 'posėdis',
  inherited_meeting_kind: MeetingKind.Sitting,
  sharepointPath: null,
  sharepointFolderUrl: null,
  institutions: [],
  has_calendar_event: false,
  agenda_template_schemas: [],
  agenda_items: [
    {
      id: 'a1',
      order: 1,
      title: 'Biudžetas',
      type: AgendaItemType.Informational,
      is_private: false,
      brought_by_students: false,
      start_time: null,
      end_time: null,
      votes: [],
      comments_count: 0,
      has_notes: false,
      can: { update: true, delete: true },
    },
  ],
};

describe('MeetingAgendaPanel.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('ignores duplicate delete confirms while an agenda item delete is in flight', async () => {
    const wrapper = mount(MeetingAgendaPanel, {
      props: {
        meeting,
        canAdd: true,
        canReorder: false,
        requiresStudentPerspective: false,
        isPublic: false,
      },
      global: {
        stubs: {
          ...commonStubs,
          MeetingAgendaList: {
            name: 'MeetingAgendaList',
            emits: ['edit', 'add'],
            template: '<div />',
          },
          AgendaItemEditSheet: {
            name: 'AgendaItemEditSheet',
            emits: ['delete', 'update:open'],
            template: '<div />',
          },
        },
      },
    });

    wrapper.findComponent({ name: 'MeetingAgendaList' }).vm.$emit('edit', { id: 'a1' });
    await flushPromises();
    wrapper.findComponent({ name: 'AgendaItemEditSheet' }).vm.$emit('delete');
    await wrapper.vm.$nextTick();

    const dialog = wrapper.findComponent(ConfirmDialog);
    dialog.vm.$emit('confirm');
    dialog.vm.$emit('confirm');
    expect(router.delete).toHaveBeenCalledTimes(1);

    const options = vi.mocked(router.delete).mock.calls[0]?.[1] as
      | { onFinish?: () => void }
      | undefined;
    options?.onFinish?.();

    // Re-opening delete after the previous request settles allows a new request.
    wrapper.findComponent({ name: 'AgendaItemEditSheet' }).vm.$emit('delete');
    await wrapper.vm.$nextTick();
    dialog.vm.$emit('confirm');
    expect(router.delete).toHaveBeenCalledTimes(2);
    wrapper.unmount();
  });
});
