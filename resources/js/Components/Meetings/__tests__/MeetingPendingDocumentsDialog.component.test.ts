import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { toast } from 'vue-sonner';

import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

import MeetingPendingDocumentsDialog from '../MeetingPendingDocumentsDialog.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('vue-sonner', () => ({
  toast: {
    success: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
  },
}));

const { stubGlobal, restoreGlobals } = scopedGlobals();

beforeEach(() => {
  vi.clearAllMocks();
});

afterEach(() => {
  restoreGlobals();
});

const searchSelectDialogStub = {
  name: 'SearchSelectDialog',
  props: ['open', 'multiple', 'title', 'description', 'confirmLabel'],
  emits: ['update:open', 'confirm'],
  template:
    '<div><slot name="trigger" /><slot :selected-ids="new Set()" :toggle="() => {}" /></div>',
};

const pending = {
  id: 42,
  title: 'Tarybos protokolas',
  name: 'protokolas.pdf',
  status: 'pending',
  content_type: null,
  language: null,
  document_date: '2026-09-14',
  institution: null,
  sharepoint_institution_label: null,
  sharepoint_path: 'VU SA/Protokolai',
  sharepoint_web_url: null,
  sharepoint_modified_at: null,
  removed_from_sharepoint_at: null,
  problems: [],
  sync_status: 'success',
  sync_error_message: null,
  public_url: null,
  can: { update: true },
};

const factory = () =>
  mount(MeetingPendingDocumentsDialog, {
    props: { meetingId: 'm1', suggestions: [pending] },
    global: { stubs: { SearchSelectDialog: searchSelectDialogStub } },
  });

describe('MeetingPendingDocumentsDialog', () => {
  it('lists the suggested files with their SharePoint folder and date', () => {
    const text = factory().get('[data-slot="meeting-pending-documents"]').text();

    expect(text).toContain('Tarybos protokolas');
    expect(text).toContain('VU SA/Protokolai · 2026-09-14');
  });

  it('confirms with the chosen document ids', () => {
    const wrapper = factory();

    wrapper
      .findComponent({ name: 'SearchSelectDialog' })
      .vm.$emit('confirm', [{ id: 'documents-42', recordId: '42' }]);

    expect(wrapper.emitted('confirm')).toEqual([[[42]]]);
  });

  it('does not refetch or toast when closing the dialog resets the query', async () => {
    vi.useFakeTimers();
    const mockFetch = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        status: 200,
        headers: new Headers({ 'content-type': 'application/json' }),
        json: () => Promise.resolve({ success: true, data: [] }),
        text: () => Promise.resolve(JSON.stringify({ success: true, data: [] })),
        clone() {
          return this;
        },
      })
      .mockRejectedValueOnce(new TypeError('Failed to fetch'));
    stubGlobal('fetch', mockFetch);

    const wrapper = factory();
    try {
      const dialog = wrapper.findComponent({ name: 'SearchSelectDialog' });

      dialog.vm.$emit('update:open', true);
      await wrapper.vm.$nextTick();

      await wrapper.get('[data-slot="meeting-pending-search"]').setValue('protokolas');
      await vi.advanceTimersByTimeAsync(300);
      await flushPromises();

      expect(mockFetch).toHaveBeenCalledTimes(1);
      expect(String(mockFetch.mock.calls[0]?.[0])).toContain('search=protokolas');

      dialog.vm.$emit('update:open', false);
      await wrapper.vm.$nextTick();
      await vi.advanceTimersByTimeAsync(300);
      await flushPromises();

      expect(mockFetch).toHaveBeenCalledTimes(1);
      expect(toast.error).not.toHaveBeenCalled();
    } finally {
      wrapper.unmount();
      vi.useRealTimers();
    }
  });
});
