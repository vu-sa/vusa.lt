import { router, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { toast } from 'vue-sonner';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

import MeetingDocumentsPanel from '../MeetingDocumentsPanel.vue';

vi.mock('vue-sonner', () => ({ toast: { error: vi.fn() } }));
vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

vi.stubGlobal('route', (name?: string) =>
  name === undefined ? { current: () => false } : `/mocked/${name}`,
);

const dialogStub = {
  name: 'CollectionSelectDialog',
  props: [
    'open',
    'collection',
    'multiple',
    'baseFilterBy',
    'disabledIds',
    'title',
    'description',
    'confirmLabel',
    'searchPlaceholder',
    'emptyMessage',
  ],
  template: '<div />',
};

const stubs = {
  CollectionSelectDialog: dialogStub,
  FilePicker: { name: 'FilePicker', template: '<div />', emits: ['pick'] },
  MeetingPendingDocumentsDialog: {
    name: 'MeetingPendingDocumentsDialog',
    props: ['meetingId', 'suggestions'],
    emits: ['confirm'],
    template: '<div />',
  },
};

const factory = (props: Record<string, unknown> = {}) =>
  mount(MeetingDocumentsPanel, {
    props: {
      meetingId: 'm1',
      documents: [],
      canLink: true,
      canPick: true,
      canUnlink: true,
      ...props,
    },
    global: { stubs },
  });

const dialog = (wrapper: ReturnType<typeof mount>) =>
  wrapper.findComponent({ name: 'CollectionSelectDialog' });

describe('MeetingDocumentsPanel', () => {
  it('scopes the picker to the meeting institutions only', () => {
    const wrapper = factory({ institutionIds: ['inst-1', 'inst-2'] });

    expect(dialog(wrapper).props('baseFilterBy')).toBe('institution_id:=[`inst-1`,`inst-2`]');
  });

  it('also accepts documents of the same tenants, not just the meeting institutions', () => {
    // Parlamentas meetings: paperwork is filed under the central VU SA institution of the
    // same tenant, so the institution-only filter matched nothing.
    const wrapper = factory({ institutionIds: ['parlamentas'], tenantShortnames: ['VU SA'] });

    expect(dialog(wrapper).props('baseFilterBy')).toBe(
      '(institution_id:=[`parlamentas`] || tenant_shortname:=[`VU SA`])',
    );
  });

  it('filters by tenants alone when the meeting has no institutions', () => {
    const wrapper = factory({ tenantShortnames: ['VU SA'] });

    expect(dialog(wrapper).props('baseFilterBy')).toBe('tenant_shortname:=[`VU SA`]');
  });

  it('leaves the picker unscoped when neither is given', () => {
    expect(dialog(factory()).props('baseFilterBy')).toBeUndefined();
  });

  describe('language labelling', () => {
    const doc = (overrides: Record<string, unknown> = {}) => ({
      id: 1,
      title: 'VU SA Tarybos protokolas',
      name: null,
      content_type: 'Protokolas',
      document_date: '2026-07-23',
      anonymous_url: null,
      language_code: 'lt',
      ...overrides,
    });

    it('labels a document with its language', () => {
      const wrapper = factory({ documents: [doc()] });

      expect(wrapper.text()).toContain('LT');
    });

    it('labels an English document as EN', () => {
      const wrapper = factory({ documents: [doc({ language_code: 'en' })] });

      expect(wrapper.text()).toContain('EN');
    });

    it('claims no language for a document SharePoint never labelled', () => {
      const wrapper = factory({ documents: [doc({ language_code: 'unknown' })] });

      expect(wrapper.text()).not.toContain('UNKNOWN');
      // The chip is absent entirely rather than rendered empty.
      expect(wrapper.findAll('span').some((s) => s.text() === 'LT' || s.text() === 'EN')).toBe(
        false,
      );
    });

    it('renders the document date as a plain day', () => {
      const wrapper = factory({ documents: [doc()] });

      expect(wrapper.text()).toContain('2026-07-23');
      expect(wrapper.text()).not.toContain('00:00:00');
      expect(wrapper.text()).not.toContain('T00:00');
    });
  });

  describe('pending SharePoint files', () => {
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

    const pendingDialog = (wrapper: ReturnType<typeof mount>) =>
      wrapper.findComponent({ name: 'MeetingPendingDocumentsDialog' });

    it('keeps them behind a button instead of listing them beside the linked documents', () => {
      const wrapper = factory({ pendingDocuments: [pending] });

      expect(pendingDialog(wrapper).props('suggestions')).toEqual([pending]);
      expect(wrapper.text()).not.toContain('Tarybos protokolas');
    });

    it('publishes and links the chosen files one after another', () => {
      vi.mocked(router.post).mockClear();
      const wrapper = factory({ pendingDocuments: [pending] });

      pendingDialog(wrapper).vm.$emit('confirm', [42, 43]);

      expect(router.post).toHaveBeenCalledTimes(1);
      expect(router.post).toHaveBeenCalledWith(
        '/mocked/meetings.documents.store',
        { document_id: 42 },
        expect.objectContaining({ preserveScroll: true }),
      );

      vi.mocked(router.post).mock.calls[0][2]?.onFinish?.({} as never);

      expect(router.post).toHaveBeenLastCalledWith(
        '/mocked/meetings.documents.store',
        { document_id: 43 },
        expect.any(Object),
      );
    });

    it('hides the button from someone who cannot link documents', () => {
      expect(pendingDialog(factory({ pendingDocuments: [pending], canLink: false })).exists()).toBe(
        false,
      );
    });
  });

  it('offers only what the viewer may do with documents', () => {
    const own = {
      id: 1,
      title: 'Savas',
      name: null,
      content_type: null,
      document_date: null,
      anonymous_url: null,
      can_update: true,
    };
    const wrapper = factory({
      canLink: false,
      canPick: false,
      documents: [own, { ...own, id: 2, title: 'Kito', can_update: false }],
    });

    expect(dialog(wrapper).exists()).toBe(false);
    expect(wrapper.findComponent({ name: 'FilePicker' }).exists()).toBe(false);
    const rows = wrapper.findAllComponents(CollectionRow);
    expect(rows).toHaveLength(2);
    expect((rows[0]!.props('actions') as AdminRecordAction[]).map((action) => action.key)).toEqual([
      'unlink',
    ]);
    expect(rows[1]!.props('actions')).toEqual([]);
    expect(wrapper.find('[data-slot="collection-row-list"]').exists()).toBe(true);
  });

  describe('SharePoint file picker', () => {
    it('links the picked files by their SharePoint list item', () => {
      const wasSecure = window.isSecureContext;
      vi.stubGlobal('isSecureContext', true);
      vi.mocked(usePage).mockReturnValue(createMockPage({ app: { url: 'https://www.vusa.test' } }));
      vi.mocked(router.post).mockClear();
      const wrapper = factory();

      wrapper.findComponent({ name: 'FilePicker' }).vm.$emit('pick', [
        {
          name: 'Protokolas.pdf',
          sharepointIds: { siteId: 'site', listId: 'list', listItemUniqueId: 'unique' },
        },
      ]);

      expect(router.post).toHaveBeenCalledWith(
        '/mocked/meetings.documents.storeFromSharepoint',
        { documents: [{ site_id: 'site', list_id: 'list', list_item_unique_id: 'unique' }] },
        expect.any(Object),
      );

      vi.mocked(router.post).mock.lastCall?.[2]?.onError?.({
        document_id: 'Jau susietas',
      } as never);
      expect(toast.error).toHaveBeenCalledWith('Jau susietas');
      vi.stubGlobal('isSecureContext', wasSecure);
    });

    it('is not offered over plain http, where SharePoint sign-in cannot run', () => {
      vi.mocked(usePage).mockReturnValue(createMockPage({ app: { url: 'http://www.vusa.test' } }));

      expect(factory().findComponent({ name: 'FilePicker' }).exists()).toBe(false);
    });
  });
});
